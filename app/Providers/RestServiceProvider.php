<?php
/**
 * Registers REST routes from routes/api.php.
 *
 * @package WPIntegrations\PipedriveConnector
 */

namespace WPIntegrations\PipedriveConnector\Providers;

use WPIntegrations\PipedriveConnector\Core\ServiceProvider;
use WPIntegrations\PipedriveConnector\Http\Router;

defined( 'ABSPATH' ) || exit;

final class RestServiceProvider extends ServiceProvider {

	public function boot(): void {
		add_action(
			'rest_api_init',
			function () {
				$routes = require WPI_PDRV_PATH . 'routes/api.php';
				$routes( new Router( $this->app ) );
			}
		);
	}
}
