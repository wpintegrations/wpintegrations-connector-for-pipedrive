<?php
/**
 * Registers built-in triggers/actions and boots available triggers.
 *
 * @package WPIntegrations\PipedriveConnector
 */

namespace WPIntegrations\PipedriveConnector\Providers;

use WPIntegrations\PipedriveConnector\Core\ServiceProvider;
use WPIntegrations\PipedriveConnector\Integrations\Actions\Pipedrive\PipedriveAction;
use WPIntegrations\PipedriveConnector\Integrations\Registry;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\ContactForm7\ContactForm7Trigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\Elementor\ElementorTrigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\FluentForms\FluentFormsTrigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\Formidable\FormidableTrigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\Forminator\ForminatorTrigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\GravityForms\GravityFormsTrigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\NinjaForms\NinjaFormsTrigger;
use WPIntegrations\PipedriveConnector\Integrations\Triggers\WPForms\WPFormsTrigger;

defined( 'ABSPATH' ) || exit;

final class IntegrationServiceProvider extends ServiceProvider {

	public function boot(): void {
		$registry = $this->app->make( Registry::class );

		// Every supported form plugin is registered; only the active ones hook
		// in, and the editor offers only those.
		$registry->add_trigger( $this->app->make( ContactForm7Trigger::class ) );
		$registry->add_trigger( $this->app->make( ElementorTrigger::class ) );
		$registry->add_trigger( $this->app->make( WPFormsTrigger::class ) );
		$registry->add_trigger( $this->app->make( FluentFormsTrigger::class ) );
		$registry->add_trigger( $this->app->make( GravityFormsTrigger::class ) );
		$registry->add_trigger( $this->app->make( ForminatorTrigger::class ) );
		$registry->add_trigger( $this->app->make( NinjaFormsTrigger::class ) );
		$registry->add_trigger( $this->app->make( FormidableTrigger::class ) );
		$registry->add_action( $this->app->make( PipedriveAction::class ) );

		/**
		 * Add-ons register additional triggers and actions here.
		 *
		 * @param Registry $registry The integration registry.
		 */
		do_action( 'wpi_pdrv_register_integrations', $registry );

		add_action(
			'init',
			static function () use ( $registry ) {
				foreach ( $registry->triggers() as $trigger ) {
					if ( $trigger->available() ) {
						$trigger->register();
					}
				}
			}
		);
	}
}
