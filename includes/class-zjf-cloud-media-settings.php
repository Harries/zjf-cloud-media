<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ZJF_Cloud_Media_Settings {
	public static function defaults() {
		return array(
			'api_url'             => 'https://zjf.ai',
			'api_token'           => '',
			'album_id'            => '',
			'domain_id'           => '',
			'auto_upload'         => 1,
			'upload_sizes'        => 1,
			'compress'            => 0,
			'output_webp'         => 0,
			'quality'             => 80,
			'watermark'           => 0,
			'delete_local'        => 0,
			'delete_remote'       => 0,
		);
	}

	public static function get() {
		return wp_parse_args( (array) get_option( 'zjf_cloud_media_settings', array() ), self::defaults() );
	}

	public function init() {
		add_action( 'admin_init', array( $this, 'register' ) );
	}

	public function register() {
		register_setting( 'zjf_cloud_media', 'zjf_cloud_media_settings', array( $this, 'sanitize' ) );
	}

	public function sanitize( $input ) {
		$old = self::get();
		$out = self::defaults();

		$out['api_url']   = isset( $input['api_url'] ) ? esc_url_raw( untrailingslashit( $input['api_url'] ) ) : $out['api_url'];
		$out['api_token'] = ! empty( $input['api_token'] ) ? sanitize_text_field( $input['api_token'] ) : $old['api_token'];
		$out['album_id']  = isset( $input['album_id'] ) ? sanitize_text_field( $input['album_id'] ) : '';
		$out['domain_id'] = isset( $input['domain_id'] ) ? sanitize_text_field( $input['domain_id'] ) : '';
		$out['quality']   = isset( $input['quality'] ) ? max( 1, min( 100, absint( $input['quality'] ) ) ) : 80;

		foreach ( array( 'auto_upload', 'upload_sizes', 'compress', 'output_webp', 'watermark', 'delete_local', 'delete_remote' ) as $key ) {
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		if ( 0 !== strpos( $out['api_url'], 'https://' ) && 0 !== strpos( $out['api_url'], 'http://' ) ) {
			add_settings_error( 'zjf_cloud_media_settings', 'invalid_url', 'ZJF 服务地址必须是有效的 HTTP 或 HTTPS 地址。' );
			$out['api_url'] = $old['api_url'];
		}

		return $out;
	}
}

