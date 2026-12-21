<?php
/**
 * Sends form submissions to Pipedrive: a person, found by email or created,
 * optionally linked to an organization, with an optional lead and note.
 *
 * One site-wide personal API token covers delivery and the connection test.
 * Pipedrive reads it from the x-api-token header; there is no OAuth.
 *
 * Persons and organizations use Pipedrive's API v2; leads and notes have no
 * v2 create endpoint yet, so they use v1.
 *
 * @package WPIntegrations\PipedriveConnector
 */

namespace WPIntegrations\PipedriveConnector\Integrations\Actions\Pipedrive;

use WPIntegrations\PipedriveConnector\Delivery\Result;
use WPIntegrations\PipedriveConnector\Integrations\Action;
use WPIntegrations\PipedriveConnector\Services\Http;

defined( 'ABSPATH' ) || exit;

final class PipedriveAction extends Action {

	const BASE_URL = 'https://api.pipedrive.com';

	/** Pipedrive's limit for a person or organization name. */
	const NAME_MAX = 255;

	/** Longest note kept; a form message rarely comes close. */
	const NOTE_MAX = 10000;

	/**
	 * Mapping target for a consent checkbox: a submission where it is empty
	 * is not sent at all.
	 */
	const CONSENT_TARGET = '_consent';

	/** @var Http */
	private $http;

	public function __construct( Http $http ) {
		$this->http = $http;
	}

	public function key(): string {
		return 'pipedrive';
	}

	public function label(): string {
		return __( 'Pipedrive', 'wpintegrations-connector-for-pipedrive' );
	}

	public function global_fields(): array {
		return array(
			array(
				'key'    => 'api_key',
				'label'  => __( 'Pipedrive API token', 'wpintegrations-connector-for-pipedrive' ),
				'secret' => true,
			),
		);
	}

	/**
	 * Everything execute() sends: the person, the organization, the lead
	 * title, the note and the consent gate.
	 */
	public function target_fields(): array {
		return array(
			array(
				'key'      => 'email',
				'label'    => __( 'Email', 'wpintegrations-connector-for-pipedrive' ),
				'required' => true,
			),
			array(
				'key'   => 'name',
				'label' => __( 'Full name', 'wpintegrations-connector-for-pipedrive' ),
			),
			array(
				'key'   => 'first_name',
				'label' => __( 'First name', 'wpintegrations-connector-for-pipedrive' ),
			),
			array(
				'key'   => 'last_name',
				'label' => __( 'Last name', 'wpintegrations-connector-for-pipedrive' ),
			),
			array(
				'key'   => 'phone',
				'label' => __( 'Phone', 'wpintegrations-connector-for-pipedrive' ),
			),
			array(
				'key'   => 'org_name',
				'label' => __( 'Organization name', 'wpintegrations-connector-for-pipedrive' ),
				'group' => 'organization',
			),
			array(
				'key'   => 'lead_title',
				'label' => __( 'Lead title', 'wpintegrations-connector-for-pipedrive' ),
				'group' => 'lead',
			),
			array(
				'key'   => 'note',
				'label' => __( 'Note (e.g. the message)', 'wpintegrations-connector-for-pipedrive' ),
				'group' => 'extra',
			),
			array(
				'key'   => self::CONSENT_TARGET,
				'label' => __( 'Consent — only send when this is ticked', 'wpintegrations-connector-for-pipedrive' ),
				'group' => 'extra',
			),
		);
	}

	/**
	 * The email identifies the person, so it must be mapped.
	 */
	public function validate_flow( array $field_map, array $settings ): ?string {
		foreach ( $field_map as $pair ) {
			if ( 'email' === strtolower( (string) $pair['target'] ) ) {
				return null;
			}
		}
		return __( 'Map a form field to Email — Pipedrive finds the person by it.', 'wpintegrations-connector-for-pipedrive' );
	}

	/**
	 * Per-integration settings. Nothing is declared that execute() does not send.
	 */
	public function flow_fields(): array {
		return array(
			array(
				'key'     => 'create_lead',
				'label'   => __( 'Create a lead', 'wpintegrations-connector-for-pipedrive' ),
				'help'    => __( 'On: each submission sent to Pipedrive also adds a lead to the Leads Inbox, linked to the person and organization. Off: no lead is created.', 'wpintegrations-connector-for-pipedrive' ),
				'type'    => 'boolean',
				'default' => '1',
				'below'   => true,
			),
			array(
				'key'     => 'update_existing',
				'label'   => __( 'Update people who already exist in Pipedrive', 'wpintegrations-connector-for-pipedrive' ),
				'help'    => __( 'On: a known person\'s name is replaced by the submitted one; a phone and organization are added only when they have none yet. Off: a known person is left as they are. Leads and notes are added either way, when this integration creates them.', 'wpintegrations-connector-for-pipedrive' ),
				'type'    => 'boolean',
				'default' => '1',
				'below'   => true,
			),
		);
	}

	/**
	 * Check the stored token by reading the token owner's own user, which
	 * writes nothing.
	 */
	public function test_connection( array $credentials ): Result {
		$key = $this->credential( 'api_key' );
		if ( '' === $key ) {
			return Result::failure( __( 'Save your Pipedrive API token first.', 'wpintegrations-connector-for-pipedrive' ) );
		}

		$response = $this->http->get( self::BASE_URL . '/v1/users/me', $this->headers( $key ) );
		if ( ! $response->ok ) {
			return $this->failure( $response, null, null );
		}

		$data    = is_array( $response->body ) ? (array) ( $response->body['data'] ?? array() ) : array();
		$company = sanitize_text_field( (string) ( $data['company_name'] ?? '' ) );
		return Result::success(
			'' !== $company
				/* translators: %s: Pipedrive company name. */
				? sprintf( __( 'Connected to Pipedrive (%s).', 'wpintegrations-connector-for-pipedrive' ), $company )
				: __( 'Connected to Pipedrive.', 'wpintegrations-connector-for-pipedrive' )
		);
	}

	public function execute( object $flow, array $payload ): Result {
		$key = $this->credential( 'api_key' );
		if ( '' === $key ) {
			return Result::failure( __( 'Pipedrive is not connected — add your API token under Settings.', 'wpintegrations-connector-for-pipedrive' ) );
		}

		$values  = array();
		$consent = null;
		foreach ( $this->map_fields( $flow, $payload ) as $target => $value ) {
			$target = strtolower( trim( (string) $target ) );
			if ( self::CONSENT_TARGET === $target ) {
				$consent = trim( (string) $value );
				continue;
			}
			$values[ $target ] = 'note' === $target ? trim( sanitize_textarea_field( (string) $value ) ) : trim( sanitize_text_field( (string) $value ) );
		}

		// A mapped consent box left empty means no sign-up. An unmapped one
		// is no gate at all.
		if ( $this->maps_consent( $flow ) && ( null === $consent || '' === $consent ) ) {
			return Result::success( __( 'Not sent: the visitor did not tick the consent box.', 'wpintegrations-connector-for-pipedrive' ) );
		}

		$email = (string) ( $values['email'] ?? '' );
		if ( '' === $email ) {
			return Result::failure( __( 'This submission has no email, so Pipedrive cannot find or create the person. Nothing was sent.', 'wpintegrations-connector-for-pipedrive' ) );
		}
		if ( ! is_email( $email ) ) {
			/* translators: %s: the submitted email address. */
			return Result::failure( sprintf( __( '“%s” is not a valid email address, so nothing was sent.', 'wpintegrations-connector-for-pipedrive' ), $email ) );
		}
		$email = sanitize_email( $email );

		$settings = (array) ( $flow->settings ?? array() );
		$name     = $this->person_name( $values, $email );
		$phone    = (string) ( $values['phone'] ?? '' );
		$org_name = mb_substr( (string) ( $values['org_name'] ?? '' ), 0, self::NAME_MAX );
		$note     = mb_substr( (string) ( $values['note'] ?? '' ), 0, self::NOTE_MAX );
		$calls    = array();
		$notes    = array();

		// 1. The person, found by exact email.
		$found = $this->find_person( $email, $key, $calls );
		if ( $found instanceof Result ) {
			return $found;
		}

		// 2. The organization, when one was submitted, the person does not
		// already belong to one, and something will be linked to it: found by
		// exact name, or created.
		$org_id   = $found && $found['org_id'] ? $found['org_id'] : 0;
		$org_used = null === $found || ! empty( $settings['update_existing'] ) || ! empty( $settings['create_lead'] );
		if ( '' !== $org_name && ! $org_id && $org_used ) {
			$org = $this->organization( $org_name, $key, $calls );
			if ( $org instanceof Result ) {
				return $org;
			}
			$org_id = $org;
		}

		// 3. The person, created or updated.
		if ( null === $found ) {
			$body = array(
				'name'   => $name,
				'emails' => array(
					array(
						'value'   => $email,
						'primary' => true,
						'label'   => 'work',
					),
				),
			);
			if ( '' !== $phone ) {
				$body['phones'] = array(
					array(
						'value'   => $phone,
						'primary' => true,
						'label'   => 'work',
					),
				);
			}
			if ( $org_id ) {
				$body['org_id'] = $org_id;
			}

			$response = $this->call( 'post', '/api/v2/persons', $body, $key, $calls );
			if ( ! $response->ok ) {
				return $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
			}
			$person_id = (int) ( $response->body['data']['id'] ?? 0 );
			$notes[]   = __( 'Person created in Pipedrive.', 'wpintegrations-connector-for-pipedrive' );
			if ( $person_id ) {
				$this->remember(
					'person',
					$email,
					$key,
					array(
						'id'        => $person_id,
						'has_phone' => '' !== $phone,
						'org_id'    => $org_id,
					)
				);
			}
		} else {
			$person_id = $found['id'];
			if ( ! empty( $settings['update_existing'] ) ) {
				// The name is replaced only by a submitted one, never by the
				// email fallback. The phone and organization are only filled
				// in when missing.
				$body      = array();
				$submitted = $this->submitted_name( $values );
				if ( '' !== $submitted ) {
					$body['name'] = $submitted;
				}
				if ( '' !== $phone && ! $found['has_phone'] ) {
					$body['phones'] = array(
						array(
							'value'   => $phone,
							'primary' => true,
							'label'   => 'work',
						),
					);
				}
				if ( $org_id && ! $found['org_id'] ) {
					$body['org_id'] = $org_id;
				}
				if ( $body ) {
					$response = $this->call( 'patch', '/api/v2/persons/' . $person_id, $body, $key, $calls );
					if ( ! $response->ok ) {
						return $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
					}
					$notes[] = __( 'Person updated in Pipedrive.', 'wpintegrations-connector-for-pipedrive' );
				} else {
					$notes[] = __( 'Person already in Pipedrive — nothing to update.', 'wpintegrations-connector-for-pipedrive' );
				}
			} else {
				$notes[] = __( 'Person already in Pipedrive — left unchanged.', 'wpintegrations-connector-for-pipedrive' );
			}
		}

		if ( ! $person_id ) {
			return Result::failure( __( 'Pipedrive saved the person but returned no id, so no lead or note was added.', 'wpintegrations-connector-for-pipedrive' ), $this->excerpt( $calls ), $this->logged( $calls ) );
		}

		// 4. The lead.
		$lead_id = '';
		if ( ! empty( $settings['create_lead'] ) ) {
			$title = mb_substr( (string) ( $values['lead_title'] ?? '' ), 0, self::NAME_MAX );
			if ( '' === $title ) {
				/* translators: 1: person name, 2: integration name. */
				$title = mb_substr( sprintf( __( '%1$s — %2$s', 'wpintegrations-connector-for-pipedrive' ), $name, (string) ( $flow->title ?? '' ) ), 0, self::NAME_MAX );
				$title = trim( $title, ' —' );
			}
			$body = array(
				'title'     => $title,
				'person_id' => $person_id,
			);
			if ( $org_id ) {
				$body['organization_id'] = $org_id;
			}
			$response = $this->call( 'post', '/v1/leads', $body, $key, $calls );
			if ( ! $response->ok ) {
				$failure = $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
				/* translators: %s: error message. */
				return Result::failure( implode( ' ', $notes ) . ' ' . sprintf( __( 'The lead was not created: %s', 'wpintegrations-connector-for-pipedrive' ), $failure->message ), $this->excerpt( $calls ), $this->logged( $calls ) );
			}
			$lead_id = sanitize_text_field( (string) ( $response->body['data']['id'] ?? '' ) );
			$notes[] = __( 'Lead created.', 'wpintegrations-connector-for-pipedrive' );
		}

		// 5. The note, on the lead when there is one, else on the person.
		if ( '' !== $note ) {
			$body = array( 'content' => nl2br( esc_html( $note ) ) );
			if ( '' !== $lead_id ) {
				$body['lead_id'] = $lead_id;
			} else {
				$body['person_id'] = $person_id;
			}
			$response = $this->call( 'post', '/v1/notes', $body, $key, $calls );
			if ( ! $response->ok ) {
				$failure = $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
				/* translators: %s: error message. */
				return Result::failure( implode( ' ', $notes ) . ' ' . sprintf( __( 'The note was not added: %s', 'wpintegrations-connector-for-pipedrive' ), $failure->message ), $this->excerpt( $calls ), $this->logged( $calls ) );
			}
			$notes[] = __( 'Note added.', 'wpintegrations-connector-for-pipedrive' );
		}

		return Result::success( implode( ' ', $notes ), $this->excerpt( $calls ), $this->logged( $calls ) );
	}

	/**
	 * The name the visitor submitted: the full name, else first and last
	 * name. Empty when the form sent none.
	 *
	 * @param array<string, string> $values Mapped values.
	 */
	private function submitted_name( array $values ): string {
		$name = (string) ( $values['name'] ?? '' );
		if ( '' === $name ) {
			$name = trim( ( $values['first_name'] ?? '' ) . ' ' . ( $values['last_name'] ?? '' ) );
		}
		return mb_substr( $name, 0, self::NAME_MAX );
	}

	/**
	 * The name for a new person: the submitted name, else the part of the
	 * email before the @, since Pipedrive requires a name.
	 *
	 * @param array<string, string> $values Mapped values.
	 */
	private function person_name( array $values, string $email ): string {
		$name = $this->submitted_name( $values );
		if ( '' === $name ) {
			$name = (string) strstr( $email, '@', true );
		}
		return mb_substr( $name, 0, self::NAME_MAX );
	}

	/**
	 * The person with exactly this email, or null when Pipedrive has none.
	 *
	 * @param array $calls Request log, appended to.
	 * @return array{id:int, has_phone:bool, org_id:int}|null|Result
	 */
	private function find_person( string $email, string $key, array &$calls ) {
		$recent = $this->recalled( 'person', $email, $key );
		if ( is_array( $recent ) ) {
			return $recent;
		}

		$response = $this->call(
			'get',
			'/api/v2/persons/search?' . http_build_query(
				array(
					'term'        => $email,
					'fields'      => 'email',
					'exact_match' => 'true',
					'limit'       => 1,
				)
			),
			null,
			$key,
			$calls
		);
		if ( ! $response->ok ) {
			return $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
		}

		$items = is_array( $response->body ) ? (array) ( $response->body['data']['items'] ?? array() ) : array();
		$item  = isset( $items[0]['item'] ) && is_array( $items[0]['item'] ) ? $items[0]['item'] : null;
		if ( ! $item || empty( $item['id'] ) ) {
			return null;
		}

		$org = $item['organization'] ?? null;
		return array(
			'id'        => (int) $item['id'],
			'has_phone' => ! empty( $item['phones'] ),
			'org_id'    => is_array( $org ) ? (int) ( $org['id'] ?? 0 ) : 0,
		);
	}

	/**
	 * The id of the organization with exactly this name, created when missing.
	 *
	 * @param array $calls Request log, appended to.
	 * @return int|Result
	 */
	private function organization( string $name, string $key, array &$calls ) {
		$recent = $this->recalled( 'org', $name, $key );
		if ( is_int( $recent ) && $recent > 0 ) {
			return $recent;
		}

		$response = $this->call(
			'get',
			'/api/v2/organizations/search?' . http_build_query(
				array(
					'term'        => $name,
					'fields'      => 'name',
					'exact_match' => 'true',
					'limit'       => 1,
				)
			),
			null,
			$key,
			$calls
		);
		if ( ! $response->ok ) {
			return $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
		}

		$items = is_array( $response->body ) ? (array) ( $response->body['data']['items'] ?? array() ) : array();
		if ( ! empty( $items[0]['item']['id'] ) ) {
			return (int) $items[0]['item']['id'];
		}

		$response = $this->call( 'post', '/api/v2/organizations', array( 'name' => $name ), $key, $calls );
		if ( ! $response->ok ) {
			return $this->failure( $response, $this->excerpt( $calls ), $this->logged( $calls ) );
		}
		$org_id = (int) ( $response->body['data']['id'] ?? 0 );
		if ( $org_id ) {
			$this->remember( 'org', $name, $key, $org_id );
		}
		return $org_id;
	}

	/**
	 * Remember a record just created. Pipedrive's search index takes a few
	 * seconds to see new records, so without this a form submitted twice in
	 * quick succession would create the person or organization twice.
	 *
	 * @param mixed $value What to return on the next lookup.
	 */
	private function remember( string $kind, string $term, string $key, $value ): void {
		set_transient( $this->recent_key( $kind, $term, $key ), $value, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * A record created in the last few minutes, or false.
	 *
	 * @return mixed
	 */
	private function recalled( string $kind, string $term, string $key ) {
		return get_transient( $this->recent_key( $kind, $term, $key ) );
	}

	/**
	 * Keyed by the token too, so switching accounts never reuses an id.
	 */
	private function recent_key( string $kind, string $term, string $key ): string {
		return 'wpi_pdrv_api_' . $kind . '_' . md5( $key . '|' . strtolower( $term ) );
	}

	/**
	 * One API call, recorded for the delivery log.
	 *
	 * @param array|null $body  JSON body, for post and patch.
	 * @param array      $calls Request log, appended to.
	 */
	private function call( string $method, string $path, $body, string $key, array &$calls ): object {
		$url = self::BASE_URL . $path;
		if ( 'get' === $method ) {
			$response = $this->http->get( $url, $this->headers( $key ) );
		} elseif ( 'patch' === $method ) {
			$response = $this->http->patch_json( $url, (array) $body, $this->headers( $key ) );
		} else {
			$response = $this->http->post_json( $url, (array) $body, $this->headers( $key ) );
		}

		$calls[] = array(
			'request'  => array_filter(
				array(
					'method'   => strtoupper( $method ),
					'endpoint' => $path,
					'payload'  => $body,
				),
				static function ( $v ) {
					return null !== $v;
				}
			),
			'response' => array(
				'code' => $response->code,
				'body' => $response->body,
			),
		);
		return $response;
	}

	/**
	 * The requests made, for the log.
	 *
	 * @param array $calls Request log.
	 */
	private function excerpt( array $calls ): array {
		return array( 'requests' => array_column( $calls, 'request' ) );
	}

	/**
	 * The last response in full, and the status of every call, for the log.
	 *
	 * @param array $calls Request log.
	 */
	private function logged( array $calls ): array {
		$last = end( $calls );
		return array(
			'code'  => $last ? $last['response']['code'] : 0,
			'body'  => $last ? $last['response']['body'] : null,
			'steps' => array_map(
				static function ( $call ) {
					return $call['request']['method'] . ' ' . strtok( $call['request']['endpoint'], '?' ) . ' → ' . $call['response']['code'];
				},
				$calls
			),
		);
	}

	/**
	 * Whether the integration maps a form field to the consent gate.
	 *
	 * @param object $flow Flow row.
	 */
	private function maps_consent( object $flow ): bool {
		foreach ( (array) $flow->field_map as $pair ) {
			if ( self::CONSENT_TARGET === (string) ( $pair['target'] ?? '' ) && '' !== (string) ( $pair['source'] ?? '' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A failed call as a Result, worded from Pipedrive's own reason.
	 *
	 * @param object     $response        Normalized response.
	 * @param array|null $request_excerpt Logged request.
	 * @param array|null $logged          Logged response.
	 */
	private function failure( object $response, $request_excerpt, $logged ): Result {
		if ( 0 === $response->code ) {
			/* translators: %s: transport error message. */
			$message = sprintf( __( 'Could not reach Pipedrive: %s', 'wpintegrations-connector-for-pipedrive' ), $response->error );
		} elseif ( 401 === $response->code ) {
			$message = __( 'Pipedrive rejected the API token. Check that you copied the whole token from Personal preferences → API, and that it has not been regenerated since.', 'wpintegrations-connector-for-pipedrive' );
		} elseif ( 429 === $response->code ) {
			$message = __( 'Pipedrive’s rate limit for your company was reached, so this submission was not sent.', 'wpintegrations-connector-for-pipedrive' );
		} else {
			$message = $this->error_message( $response );
		}

		return Result::failure( $message, $request_excerpt, $logged );
	}

	/**
	 * Pipedrive's own reason for a failed call.
	 *
	 * @param object $response Normalized response.
	 */
	private function error_message( object $response ): string {
		if ( is_array( $response->body ) ) {
			$detail = (string) ( $response->body['error'] ?? ( $response->body['message'] ?? '' ) );
			$info   = (string) ( $response->body['error_info'] ?? '' );
			if ( '' !== $info && false === strpos( $detail, $info ) ) {
				$detail .= ' ' . $info;
			}
			if ( '' === trim( $detail ) ) {
				$detail = (string) wp_json_encode( $response->body );
			}
		} else {
			$detail = (string) $response->body;
		}
		/* translators: 1: HTTP status code, 2: error detail from Pipedrive. */
		return sprintf( __( 'Pipedrive error (HTTP %1$d): %2$s', 'wpintegrations-connector-for-pipedrive' ), $response->code, mb_substr( sanitize_text_field( $detail ), 0, 300 ) );
	}

	/**
	 * @return array<string, string>
	 */
	private function headers( string $api_key ): array {
		return array(
			'x-api-token' => $api_key,
			'Accept'      => 'application/json',
		);
	}
}
