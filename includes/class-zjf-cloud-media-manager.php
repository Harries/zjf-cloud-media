<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ZJF_Cloud_Media_Manager {
	private $api;
	private $uploading = false;

	public function __construct( ZJF_Cloud_Media_API $api ) {
		$this->api = $api;
	}

	public function init() {
		add_filter( 'wp_generate_attachment_metadata', array( $this, 'auto_upload' ), 20, 2 );
		add_filter( 'wp_get_attachment_url', array( $this, 'filter_attachment_url' ), 20, 2 );
		add_filter( 'image_downsize', array( $this, 'filter_image_downsize' ), 20, 3 );
		add_filter( 'wp_calculate_image_srcset', array( $this, 'filter_srcset' ), 20, 5 );
		add_action( 'delete_attachment', array( $this, 'delete_remote_files' ), 10, 1 );
	}

	public function auto_upload( $metadata, $attachment_id ) {
		$settings = ZJF_Cloud_Media_Settings::get();
		if ( ! empty( $settings['auto_upload'] ) && ! $this->uploading && wp_attachment_is_image( $attachment_id ) ) {
			$this->upload_attachment( $attachment_id, false, $metadata );
		}
		return $metadata;
	}

	public function upload_attachment( $attachment_id, $force = false, $metadata = null ) {
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			return new WP_Error( 'zjf_not_image', '该附件不是图片。' );
		}

		$settings = ZJF_Cloud_Media_Settings::get();
		if ( empty( $settings['api_token'] ) ) {
			return new WP_Error( 'zjf_missing_token', '请先配置 ZJF API Token。' );
		}

		$existing = get_post_meta( $attachment_id, '_zjf_cloud_media', true );
		if ( ! $force && is_array( $existing ) && 'uploaded' === ( $existing['status'] ?? '' ) ) {
			return $existing;
		}

		$metadata = is_array( $metadata ) ? $metadata : wp_get_attachment_metadata( $attachment_id );
		$files    = $this->attachment_files( $attachment_id, $metadata, ! empty( $settings['upload_sizes'] ) );
		if ( is_wp_error( $files ) ) {
			return $files;
		}

		$this->uploading = true;
		$record = array(
			'status'      => 'uploading',
			'attachment'  => (int) $attachment_id,
			'items'       => is_array( $existing ) && ! empty( $existing['items'] ) ? $existing['items'] : array(),
			'errors'      => array(),
			'uploaded_at' => '',
		);
		update_post_meta( $attachment_id, '_zjf_cloud_media_status', 'uploading' );

		foreach ( $files as $variant => $file ) {
			$result = $this->api->upload( $file['path'], $file['filename'], $this->upload_fields( $settings ) );
			if ( is_wp_error( $result ) ) {
				$record['errors'][ $variant ] = $result->get_error_message();
				continue;
			}
			$record['items'][ $variant ] = array(
				'id'         => sanitize_text_field( $result['id'] ),
				'url'        => esc_url_raw( $result['url'] ),
				'local_path' => $file['path'],
				'filename'   => $file['filename'],
				'width'      => isset( $file['width'] ) ? (int) $file['width'] : ( isset( $result['width'] ) ? (int) $result['width'] : 0 ),
				'height'     => isset( $file['height'] ) ? (int) $file['height'] : ( isset( $result['height'] ) ? (int) $result['height'] : 0 ),
				'type'       => isset( $result['type'] ) ? sanitize_text_field( $result['type'] ) : '',
			);
		}

		$record['uploaded_at'] = current_time( 'mysql', true );
		if ( empty( $record['errors'] ) && count( array_intersect_key( $record['items'], $files ) ) === count( $files ) ) {
			$record['status'] = 'uploaded';
		} elseif ( ! empty( $record['items'] ) ) {
			$record['status'] = 'partial';
		} else {
			$record['status'] = 'failed';
		}

		update_post_meta( $attachment_id, '_zjf_cloud_media', $record );
		update_post_meta( $attachment_id, '_zjf_cloud_media_status', $record['status'] );
		$this->uploading = false;

		if ( 'uploaded' === $record['status'] && ! empty( $settings['delete_local'] ) ) {
			$this->delete_local_files( $record['items'] );
		}

		if ( 'failed' === $record['status'] ) {
			return new WP_Error( 'zjf_upload_failed', implode( '；', array_unique( $record['errors'] ) ) );
		}

		return $record;
	}

	public function filter_attachment_url( $url, $attachment_id ) {
		$item = $this->remote_item( $attachment_id, 'original' );
		return $item && ! empty( $item['url'] ) ? $item['url'] : $url;
	}

	public function filter_image_downsize( $downsize, $attachment_id, $size ) {
		$data = get_post_meta( $attachment_id, '_zjf_cloud_media', true );
		if ( ! is_array( $data ) || empty( $data['items']['original']['url'] ) ) {
			return $downsize;
		}

		$variant = 'original';
		if ( is_string( $size ) && isset( $data['items'][ $size ] ) ) {
			$variant = $size;
		} elseif ( is_array( $size ) ) {
			foreach ( $data['items'] as $name => $item ) {
				if ( (int) ( $item['width'] ?? 0 ) === (int) $size[0] && (int) ( $item['height'] ?? 0 ) === (int) $size[1] ) {
					$variant = $name;
					break;
				}
			}
		}

		$item = $data['items'][ $variant ];
		$meta = wp_get_attachment_metadata( $attachment_id );
		return array(
			$item['url'],
			(int) ( $item['width'] ?? ( $meta['width'] ?? 0 ) ),
			(int) ( $item['height'] ?? ( $meta['height'] ?? 0 ) ),
			'original' !== $variant,
		);
	}

	public function filter_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
		$data = get_post_meta( $attachment_id, '_zjf_cloud_media', true );
		if ( ! is_array( $sources ) || ! is_array( $data ) || empty( $data['items'] ) ) {
			return $sources;
		}

		foreach ( $sources as $width => &$source ) {
			$best = null;
			foreach ( $data['items'] as $item ) {
				if ( (int) ( $item['width'] ?? 0 ) === (int) $width ) {
					$best = $item;
					break;
				}
			}
			if ( $best && ! empty( $best['url'] ) ) {
				$source['url'] = $best['url'];
			}
		}
		unset( $source );
		return $sources;
	}

	public function delete_remote_files( $attachment_id ) {
		$settings = ZJF_Cloud_Media_Settings::get();
		if ( empty( $settings['delete_remote'] ) ) {
			return;
		}
		$data = get_post_meta( $attachment_id, '_zjf_cloud_media', true );
		if ( ! is_array( $data ) || empty( $data['items'] ) ) {
			return;
		}
		foreach ( $data['items'] as $item ) {
			if ( ! empty( $item['id'] ) ) {
				$this->api->delete( $item['id'] );
			}
		}
	}

	private function attachment_files( $attachment_id, $metadata, $include_sizes ) {
		$original = get_attached_file( $attachment_id );
		if ( ! $original || ! is_readable( $original ) ) {
			return new WP_Error( 'zjf_original_missing', '找不到附件原图。' );
		}

		$files = array(
			'original' => array(
				'path'     => $original,
				'filename' => wp_basename( $original ),
				'width'    => (int) ( $metadata['width'] ?? 0 ),
				'height'   => (int) ( $metadata['height'] ?? 0 ),
			),
		);
		if ( ! $include_sizes || empty( $metadata['sizes'] ) || ! is_array( $metadata['sizes'] ) ) {
			return $files;
		}

		$directory = trailingslashit( dirname( $original ) );
		foreach ( $metadata['sizes'] as $name => $size ) {
			if ( empty( $size['file'] ) ) {
				continue;
			}
			$path = $directory . wp_basename( $size['file'] );
			if ( is_readable( $path ) ) {
				$files[ sanitize_key( $name ) ] = array(
					'path'     => $path,
					'filename' => wp_basename( $path ),
					'width'    => (int) ( $size['width'] ?? 0 ),
					'height'   => (int) ( $size['height'] ?? 0 ),
				);
			}
		}
		return $files;
	}

	private function upload_fields( $settings ) {
		return array(
			'visibility'   => 'public',
			'albumId'      => $settings['album_id'],
			'domainId'     => $settings['domain_id'],
			'compress'     => ! empty( $settings['compress'] ),
			'watermark'    => ! empty( $settings['watermark'] ),
			'quality'      => (int) $settings['quality'],
			'outputFormat' => ! empty( $settings['output_webp'] ) ? 'webp' : '',
		);
	}

	private function remote_item( $attachment_id, $variant ) {
		$data = get_post_meta( $attachment_id, '_zjf_cloud_media', true );
		return is_array( $data ) && ! empty( $data['items'][ $variant ] ) ? $data['items'][ $variant ] : null;
	}

	private function delete_local_files( array $items ) {
		foreach ( $items as $item ) {
			if ( ! empty( $item['local_path'] ) && is_file( $item['local_path'] ) ) {
				wp_delete_file( $item['local_path'] );
			}
		}
	}
}

