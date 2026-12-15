<?php
/**
 * Ninja Forms trigger.
 *
 * @package WPIntegrations\PipedriveConnector
 */

namespace WPIntegrations\PipedriveConnector\Integrations\Triggers\NinjaForms;

use WPIntegrations\PipedriveConnector\Integrations\FlowRunner;
use WPIntegrations\PipedriveConnector\Integrations\Trigger;

defined( 'ABSPATH' ) || exit;

final class NinjaFormsTrigger extends Trigger {

	/** @var NinjaFormsFormScanner */
	private $scanner;

	public function __construct( FlowRunner $runner, NinjaFormsFormScanner $scanner ) {
		parent::__construct( $runner );
		$this->scanner = $scanner;
	}

	public function key(): string {
		return 'ninjaforms';
	}

	public function label(): string {
		return __( 'Ninja Forms', 'wpintegrations-connector-for-pipedrive' );
	}

	public function available(): bool {
		return function_exists( 'Ninja_Forms' );
	}

	public function sources( bool $refresh = false ): array {
		return $this->scanner->forms( $refresh );
	}

	public function register(): void {
		// Fires after validation and the form's own actions; a submission
		// that failed or was halted never gets here.
		add_action( 'ninja_forms_after_submission', array( $this, 'on_submit' ), 20 );

		// Forms changed, so rediscover them on the next request.
		add_action( 'ninja_forms_save_form', array( NinjaFormsFormScanner::class, 'forget' ) );
		add_action( 'ninja_forms_after_form_delete', array( NinjaFormsFormScanner::class, 'forget' ) );
	}

	/**
	 * @param array $data Submission: form_id, settings, fields keyed by field id.
	 */
	public function on_submit( $data ): void {
		if ( ! is_array( $data ) || empty( $data['form_id'] ) || ! is_array( $data['fields'] ?? null ) ) {
			return;
		}
		// Builder previews are tests, not leads.
		if ( ! empty( $data['settings']['is_preview'] ) ) {
			return;
		}

		$fields = array();
		foreach ( $data['fields'] as $field ) {
			if ( ! is_array( $field ) || ! isset( $field['id'] ) ) {
				continue;
			}
			$type = (string) ( $field['type'] ?? '' );
			if ( in_array( $type, NinjaFormsFormScanner::SKIPPED_TYPES, true ) ) {
				continue;
			}
			$value = $field['value'] ?? '';
			// A single checkbox submits 1 or 0. Unticked must read as empty, so
			// a consent mapping sees no consent; ticked sends the field's own
			// "checked" wording.
			if ( 'checkbox' === $type ) {
				$checked = (string) ( $field['checked_value'] ?? '' );
				$value   = '1' === (string) $value || 'on' === (string) $value ? ( '' !== $checked ? $checked : '1' ) : '';
			}
			$fields[ (string) (int) $field['id'] ] = $this->clean( $value );
		}

		if ( ! $fields ) {
			return;
		}

		$source = (string) (int) $data['form_id'];
		$this->remember_shape( $source, array_keys( $fields ), (string) ( $data['settings']['title'] ?? '' ) );
		$this->dispatch( $source, $fields );
	}
}
