<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ZJF_Cloud_Media_API {
	const MAX_FILE_SIZE = 5242880;

	public function upload( $path, $filename, array $fields = array() ) {
		if ( ! is_readable( $path ) ) {
			return new WP_Error( 'zjf_file_missing', '本地文件不存在或不可读。' );
		}

		$size = filesize( $path );
		if ( false === $size || $size > self::MAX_FILE_SIZE ) {
			return new WP_Error( 'zjf_file_too_large', '文件超过 ZJF 当前 5MB 限制。' );
		}

		$mime = wp_check_filetype( $filename );
		$mime = isset( $mime['type'] ) ? $mime['type'] : '';
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
			return new WP_Error( 'zjf_unsupported_type', 'ZJF 暂不支持这种图片格式。' );
		}

		$bytes = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $bytes ) {
			return new WP_Error( 'zjf_file_read_failed', '读取本地文件失败。' );
		}

		$boundary = '--------------------------' . wp_generate_password( 24, false, false );
		$body     = '';
		foreach ( $fields as $name => $value ) {
			if ( null === $value || '' === $value ) {
				continue;
			}
			$body .= '--' . $boundary . "\r\n";
			$body .= 'Content-Disposition: form-data; name="' . $this->header_value( $name ) . '"' . "\r\n\r\n";
			$body .= ( is_bool( $value ) ? ( $value ? 'true' : 'false' ) : (string) $value ) . "\r\n";
		}

		$body .= '--' . $boundary . "\r\n";
		$body .= 'Content-Disposition: form-data; name="file"; filename="' . $this->header_value( $filename ) . '"' . "\r\n";
		$body .= 'Content-Type: ' . $mime . "\r\n\r\n";
		$body .= $bytes . "\r\n";
		$body .= '--' . $boundary . "--\r\n";

		return $this->request(
			'POST',
			'/api/upload',
			array(
				'headers' => array( 'Content-Type' => 'multipart/form-data; boundary=' . $boundary ),
				'body'    => $body,
				'timeout' => 90,
			)
		);
	}

	public function test_connection() {
		return $this->request( 'GET', '/api/uploads?page=1&pageSize=1' );
	}

	public function delete( $upload_id ) {
		return $this->request( 'DELETE', '/api/uploads/' . rawurlencode( $upload_id ) );
	}

	public function get_domain( $domain_id ) {
		$result = $this->request( 'GET', '/api/domains' );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		foreach ( $result['items'] ?? array() as $domain ) {
			if ( $domain_id === ( $domain['id'] ?? '' ) && 'active' === ( $domain['status'] ?? '' ) ) {
				return $domain;
			}
		}
		return new WP_Error( 'zjf_domain_not_found', '找不到已启用的自定义域名，请先在 ZJF 完成域名验证。' );
	}

	private function request( $method, $path, array $args = array() ) {
		$settings = ZJF_Cloud_Media_Settings::get();
		$base_url = untrailingslashit( $settings['api_url'] );
		$token    = trim( $settings['api_token'] );

		if ( ! $token ) {
			return new WP_Error( 'zjf_missing_token', '请先填写 ZJF API Token。' );
		}

		$headers                  = isset( $args['headers'] ) ? $args['headers'] : array();
		$headers['Authorization'] = 'Bearer ' . $token;
		$headers['Accept']        = 'application/json';
		$args['headers']          = $headers;
		$args['method']           = $method;
		$args['timeout']          = isset( $args['timeout'] ) ? $args['timeout'] : 30;
		$args['redirection']      = 2;
		$args['user-agent']       = 'ZJF-Cloud-Media/' . ZJF_CLOUD_MEDIA_VERSION . '; ' . home_url( '/' );

		$response = wp_remote_request( $base_url . $path, $args );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'zjf_http_error', '无法连接 ZJF：' . $response->get_error_message() );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status < 200 || $status >= 300 || ! is_array( $data ) || empty( $data['success'] ) ) {
			$message = is_array( $data ) && ! empty( $data['error'] ) ? $data['error'] : 'ZJF 返回了无效响应。';
			return new WP_Error( 'zjf_api_error', sprintf( 'ZJF 请求失败（HTTP %d）：%s', $status, $message ), array( 'status' => $status ) );
		}

		return $data;
	}

	private function header_value( $value ) {
		return str_replace( array( "\r", "\n", '"' ), array( '', '', "'" ), (string) $value );
	}
}

