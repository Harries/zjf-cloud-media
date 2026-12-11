<?php
/**
 * Plugin Name: ZJF Cloud Media
 * Plugin URI: https://github.com/Harries/zjf-cloud-media
 * Description: Automatically upload and migrate WordPress media images to the ZJF hosted image service.
 * Version: 1.1.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: ZJF
 * Author URI: https://zjf.ai
 * License: GPL-2.0-or-later
 * Text Domain: zjf-cloud-media
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZJF_CLOUD_MEDIA_VERSION', '1.1.2' );
define( 'ZJF_CLOUD_MEDIA_FILE', __FILE__ );
define( 'ZJF_CLOUD_MEDIA_DIR', plugin_dir_path( __FILE__ ) );
define( 'ZJF_CLOUD_MEDIA_URL', plugin_dir_url( __FILE__ ) );

require_once ZJF_CLOUD_MEDIA_DIR . 'includes/class-zjf-cloud-media-api.php';
require_once ZJF_CLOUD_MEDIA_DIR . 'includes/class-zjf-cloud-media-settings.php';
require_once ZJF_CLOUD_MEDIA_DIR . 'includes/class-zjf-cloud-media-manager.php';
require_once ZJF_CLOUD_MEDIA_DIR . 'includes/class-zjf-cloud-media-admin.php';

final class ZJF_Cloud_Media {
	private static $instance;

	public static function instance() {
		if ( ! self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$settings = new ZJF_Cloud_Media_Settings();
		$api      = new ZJF_Cloud_Media_API();
		$manager  = new ZJF_Cloud_Media_Manager( $api );

		$settings->init();
		$manager->init();

		if ( is_admin() ) {
			$admin = new ZJF_Cloud_Media_Admin( $settings, $api, $manager );
			$admin->init();
		}
	}

	public static function activate() {
		if ( false === get_option( 'zjf_cloud_media_settings', false ) ) {
			add_option( 'zjf_cloud_media_settings', ZJF_Cloud_Media_Settings::defaults() );
		}
	}
}

register_activation_hook( __FILE__, array( 'ZJF_Cloud_Media', 'activate' ) );
add_action( 'plugins_loaded', array( 'ZJF_Cloud_Media', 'instance' ) );

