<?php
/**
 * REST routes. Capability-gated (manage_options) on top of core's nonce check.
 *
 * @package WPIntegrations\PipedriveConnector
 */

use WPIntegrations\PipedriveConnector\Http\Controllers\ConnectionController;
use WPIntegrations\PipedriveConnector\Http\Controllers\FlowController;
use WPIntegrations\PipedriveConnector\Http\Controllers\LogController;
use WPIntegrations\PipedriveConnector\Http\Controllers\MetaController;
use WPIntegrations\PipedriveConnector\Http\Controllers\ReviewController;
use WPIntegrations\PipedriveConnector\Http\Controllers\SettingsController;

defined( 'ABSPATH' ) || exit;

return static function ( WPIntegrations\PipedriveConnector\Http\Router $router ): void {
	$router->get( '/meta', array( MetaController::class, 'show' ) );
	$router->get( '/sources', array( MetaController::class, 'sources' ) );

	$router->post( '/connection/test', array( ConnectionController::class, 'test' ) );
	$router->post( '/connection/fields', array( ConnectionController::class, 'fields' ) );
	$router->post( '/connection/options', array( ConnectionController::class, 'options' ) );

	$router->get( '/flows', array( FlowController::class, 'index' ) );
	$router->post( '/flows', array( FlowController::class, 'store' ) );
	$router->put( '/flows/(?P<id>\d+)', array( FlowController::class, 'update' ) );
	$router->post( '/flows/(?P<id>\d+)/toggle', array( FlowController::class, 'toggle' ) );
	$router->delete( '/flows/(?P<id>\d+)', array( FlowController::class, 'destroy' ) );

	$router->get( '/logs', array( LogController::class, 'index' ) );
	$router->post( '/logs/delete', array( LogController::class, 'destroy' ) );
	$router->post( '/logs/clear', array( LogController::class, 'clear' ) );

	$router->post( '/review/dismiss', array( ReviewController::class, 'dismiss' ) );

	$router->get( '/settings', array( SettingsController::class, 'show' ) );
	$router->post( '/settings', array( SettingsController::class, 'update' ) );
};
