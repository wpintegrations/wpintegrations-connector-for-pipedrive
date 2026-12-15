<?php
/**
 * Application configuration.
 *
 * @package WPIntegrations\PipedriveConnector
 */

defined( 'ABSPATH' ) || exit;

return array(
	'providers' => array(
		WPIntegrations\PipedriveConnector\Providers\AppServiceProvider::class,
		WPIntegrations\PipedriveConnector\Providers\DatabaseServiceProvider::class,
		WPIntegrations\PipedriveConnector\Providers\IntegrationServiceProvider::class,
		WPIntegrations\PipedriveConnector\Providers\RetentionServiceProvider::class,
		WPIntegrations\PipedriveConnector\Providers\RestServiceProvider::class,
		WPIntegrations\PipedriveConnector\Providers\AdminServiceProvider::class,
	),
);
