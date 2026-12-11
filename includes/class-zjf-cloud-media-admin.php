<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ZJF_Cloud_Media_Admin {
	private $settings;
	private $api;
	private $manager;

	public function __construct( ZJF_Cloud_Media_Settings $settings, ZJF_Cloud_Media_API $api, ZJF_Cloud_Media_Manager $manager ) {
		$this->settings = $settings;
		$this->api      = $api;
		$this->manager  = $manager;
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_zjf_cloud_test', array( $this, 'ajax_test' ) );
		add_action( 'wp_ajax_zjf_cloud_migrate_batch', array( $this, 'ajax_migrate_batch' ) );
		add_action( 'wp_ajax_zjf_cloud_replace_urls', array( $this, 'ajax_replace_urls' ) );
		add_action( 'wp_ajax_zjf_cloud_upload_one', array( $this, 'ajax_upload_one' ) );
		add_filter( 'manage_media_columns', array( $this, 'media_columns' ) );
		add_action( 'manage_media_custom_column', array( $this, 'media_column' ), 10, 2 );
		add_filter( 'media_row_actions', array( $this, 'media_actions' ), 10, 2 );
	}

	public function menu() {
		add_options_page( 'ZJF 云端图片', 'ZJF 云端图片', 'manage_options', 'zjf-cloud-media', array( $this, 'page' ) );
	}

	public function assets( $hook ) {
		if ( 'settings_page_zjf-cloud-media' !== $hook && 'upload.php' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'zjf-cloud-media-admin', ZJF_CLOUD_MEDIA_URL . 'assets/admin.css', array(), ZJF_CLOUD_MEDIA_VERSION );
		wp_enqueue_script( 'zjf-cloud-media-admin', ZJF_CLOUD_MEDIA_URL . 'assets/admin.js', array(), ZJF_CLOUD_MEDIA_VERSION, true );
		wp_localize_script(
			'zjf-cloud-media-admin',
			'ZJFCloudMedia',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'zjf_cloud_media' ),
				'i18n'    => array(
					'working'  => '处理中…',
					'complete' => '迁移完成',
					'failed'   => '操作失败',
				),
			)
		);
	}

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = ZJF_Cloud_Media_Settings::get();
		?>
		<div class="wrap zjf-cloud-wrap">
			<h1>ZJF 云端图片</h1>
			<p class="description">将 WordPress 媒体库图片上传到 ZJF，并自动在前台使用云端地址。</p>
			<?php settings_errors(); ?>

			<div class="zjf-cloud-card">
				<h2>连接与上传设置</h2>
				<form action="options.php" method="post">
					<?php settings_fields( 'zjf_cloud_media' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="zjf-api-url">ZJF 服务地址</label></th>
							<td><input id="zjf-api-url" class="regular-text" type="url" name="zjf_cloud_media_settings[api_url]" value="<?php echo esc_attr( $options['api_url'] ); ?>" required></td>
						</tr>
						<tr>
							<th scope="row"><label for="zjf-api-token">API Token</label></th>
							<td>
								<input id="zjf-api-token" class="regular-text" type="password" name="zjf_cloud_media_settings[api_token]" value="" autocomplete="new-password" placeholder="<?php echo $options['api_token'] ? esc_attr( '已保存，留空表示不修改' ) : esc_attr( 'zjf_xxx' ); ?>">
								<p class="description">建议 Token 包含 upload、read、delete 权限。Token 只保存在 WordPress 数据库中，不会在页面回显。</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="zjf-album-id">相册 ID</label></th>
							<td><input id="zjf-album-id" class="regular-text" type="text" name="zjf_cloud_media_settings[album_id]" value="<?php echo esc_attr( $options['album_id'] ); ?>" placeholder="留空使用默认相册"></td>
						</tr>
						<tr>
							<th scope="row"><label for="zjf-domain-id">自定义域名 ID</label></th>
							<td>
								<div class="zjf-domain-control">
									<input id="zjf-domain-id" class="regular-text" type="text" name="zjf_cloud_media_settings[domain_id]" value="<?php echo esc_attr( $options['domain_id'] ); ?>" placeholder="可选">
									<button type="button" class="button" id="zjf-replace-urls">批量替换图片 URL</button>
								</div>
								<p class="description">将已迁移图片切换到这个域名，并同步替换文章正文中的旧图片 URL。执行前请确认域名已验证并启用。</p>
								<span id="zjf-replace-status" class="zjf-inline-status zjf-block-status" aria-live="polite"></span>
							</td>
						</tr>
						<tr>
							<th scope="row">自动处理</th>
							<td>
								<?php $this->checkbox( 'auto_upload', '新上传图片自动同步到 ZJF', $options ); ?>
								<?php $this->checkbox( 'upload_sizes', '同时上传 thumbnail、medium、large 等 WordPress 尺寸', $options ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">ZJF 图片处理</th>
							<td>
								<?php $this->checkbox( 'compress', '启用 ZJF 压缩', $options ); ?>
								<?php $this->checkbox( 'output_webp', '压缩时统一输出 WebP', $options ); ?>
								<?php $this->checkbox( 'watermark', '使用账号水印设置', $options ); ?>
								<label>质量 <input class="small-text" type="number" min="1" max="100" name="zjf_cloud_media_settings[quality]" value="<?php echo esc_attr( $options['quality'] ); ?>"></label>
							</td>
						</tr>
						<tr>
							<th scope="row">删除策略</th>
							<td>
								<?php $this->checkbox( 'delete_local', '全部尺寸上传成功后删除本地文件（谨慎开启）', $options ); ?>
								<?php $this->checkbox( 'delete_remote', '从媒体库永久删除附件时同步删除 ZJF 文件', $options ); ?>
							</td>
						</tr>
					</table>
					<?php submit_button( '保存设置' ); ?>
					<button type="button" class="button" id="zjf-test-connection">测试已保存的连接</button>
					<span id="zjf-test-result" class="zjf-inline-status" aria-live="polite"></span>
				</form>
			</div>

			<div class="zjf-cloud-card">
				<h2>历史图片迁移</h2>
				<p>插件会分批上传未完成迁移的图片，关闭页面不会损坏已完成的数据，稍后可以继续。</p>
				<div class="zjf-progress" hidden><span></span></div>
				<p id="zjf-migration-status" aria-live="polite">点击开始后扫描媒体库。</p>
				<button type="button" class="button button-primary" id="zjf-start-migration">开始/继续迁移</button>
				<button type="button" class="button" id="zjf-pause-migration" disabled>暂停</button>
				<div id="zjf-migration-errors"></div>
			</div>
		</div>
		<?php
	}

	public function ajax_test() {
		$this->authorize_ajax();
		$result = $this->api->test_connection();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => '连接成功，Token 有效。' ) );
	}

	public function ajax_migrate_batch() {
		$this->authorize_ajax();
		$query = new WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'posts_per_page'         => 3,
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					'relation' => 'OR',
					array( 'key' => '_zjf_cloud_media_status', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_zjf_cloud_media_status', 'value' => 'uploaded', 'compare' => '!=' ),
				),
			)
		);

		$before = (int) $query->found_posts;
		$errors = array();
		$done   = 0;
		foreach ( $query->posts as $attachment_id ) {
			$result = $this->manager->upload_attachment( $attachment_id, true );
			if ( is_wp_error( $result ) ) {
				$errors[] = sprintf( '#%d %s：%s', $attachment_id, get_the_title( $attachment_id ), $result->get_error_message() );
			} elseif ( 'uploaded' === ( $result['status'] ?? '' ) ) {
				++$done;
			} else {
				$errors[] = sprintf( '#%d %s：部分尺寸上传失败', $attachment_id, get_the_title( $attachment_id ) );
			}
		}

		$remaining = max( 0, $before - $done );
		wp_send_json_success(
			array(
				'processed' => count( $query->posts ),
				'succeeded' => $done,
				'remaining' => $remaining,
				'total'     => $before,
				'errors'    => $errors,
			)
		);
	}

	public function ajax_replace_urls() {
		$this->authorize_ajax();
		$domain_id = isset( $_POST['domainId'] ) ? sanitize_text_field( wp_unslash( $_POST['domainId'] ) ) : '';
		$offset    = isset( $_POST['offset'] ) ? max( 0, absint( $_POST['offset'] ) ) : 0;
		if ( ! $domain_id ) {
			wp_send_json_error( array( 'message' => '请先填写新的自定义域名 ID。' ), 400 );
		}

		$domain = $this->api->get_domain( $domain_id );
		if ( is_wp_error( $domain ) ) {
			wp_send_json_error( array( 'message' => $domain->get_error_message() ), 400 );
		}

		if ( 0 === $offset ) {
			$options              = ZJF_Cloud_Media_Settings::get();
			$options['domain_id'] = $domain_id;
			update_option( 'zjf_cloud_media_settings', $options );
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'post_mime_type'         => 'image',
				'posts_per_page'         => 3,
				'offset'                 => $offset,
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array( 'key' => '_zjf_cloud_media', 'compare' => 'EXISTS' ),
				),
			)
		);

		$errors       = array();
		$replacements = array();
		$updated      = 0;
		foreach ( $query->posts as $attachment_id ) {
			$record = get_post_meta( $attachment_id, '_zjf_cloud_media', true );
			if ( ! is_array( $record ) || empty( $record['items'] ) ) {
				continue;
			}
			foreach ( $record['items'] as $variant => &$item ) {
				if ( empty( $item['url'] ) ) {
					continue;
				}
				$old_url = $item['url'];
				$new_url = $this->replace_url_domain( $old_url, $domain['domain'] ?? '' );
				if ( $new_url && $old_url !== $new_url ) {
					$replacements[ $old_url ] = $new_url;
					$item['url']              = $new_url;
					++$updated;
				}
			}
			unset( $item );
			$record['domain_id'] = $domain_id;
			update_post_meta( $attachment_id, '_zjf_cloud_media', $record );
		}

		$updated_posts = $this->replace_post_urls( $replacements );
		$processed     = count( $query->posts );
		$next_offset   = $offset + $processed;
		wp_send_json_success(
			array(
				'processed'      => $processed,
				'nextOffset'     => $next_offset,
				'total'          => (int) $query->found_posts,
				'updatedUploads' => $updated,
				'updatedPosts'   => $updated_posts,
				'replacedUrls'   => count( $replacements ),
				'domain'         => $domain['domain'] ?? '',
				'errors'         => $errors,
			)
		);
	}

	public function ajax_upload_one() {
		$this->authorize_ajax();
		$attachment_id = isset( $_POST['attachmentId'] ) ? absint( $_POST['attachmentId'] ) : 0;
		if ( ! $attachment_id || ! current_user_can( 'edit_post', $attachment_id ) ) {
			wp_send_json_error( array( 'message' => '无权操作这个附件。' ), 403 );
		}
		$result = $this->manager->upload_attachment( $attachment_id, true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => 'uploaded' === $result['status'] ? '已上传到 ZJF。' : '部分尺寸上传失败，请查看插件迁移页。' ) );
	}

	public function media_columns( $columns ) {
		$columns['zjf_cloud_status'] = 'ZJF 云端状态';
		return $columns;
	}

	public function media_column( $column, $attachment_id ) {
		if ( 'zjf_cloud_status' !== $column ) {
			return;
		}
		$status = get_post_meta( $attachment_id, '_zjf_cloud_media_status', true );
		$labels = array(
			'uploaded'  => '已上传',
			'partial'   => '部分成功',
			'failed'    => '失败',
			'uploading' => '上传中',
		);
		echo '<span class="zjf-status zjf-status-' . esc_attr( $status ?: 'local' ) . '">' . esc_html( $labels[ $status ] ?? '仅本地' ) . '</span>';
	}

	public function media_actions( $actions, $post ) {
		if ( wp_attachment_is_image( $post->ID ) && current_user_can( 'manage_options' ) ) {
			$status = get_post_meta( $post->ID, '_zjf_cloud_media_status', true );
			$label  = 'uploaded' === $status ? '重新上传到 ZJF' : '上传到 ZJF';
			$actions['zjf_cloud_upload'] = '<a href="#" class="zjf-upload-one" data-attachment-id="' . esc_attr( $post->ID ) . '">' . esc_html( $label ) . '</a>';
		}
		return $actions;
	}

	private function checkbox( $key, $label, $options ) {
		printf(
			'<label class="zjf-checkbox"><input type="checkbox" name="zjf_cloud_media_settings[%1$s]" value="1" %2$s> %3$s</label>',
			esc_attr( $key ),
			checked( ! empty( $options[ $key ] ), true, false ),
			esc_html( $label )
		);
	}

	private function replace_post_urls( array $replacements ) {
		if ( empty( $replacements ) ) {
			return 0;
		}
		global $wpdb;
		$conditions = array();
		$args       = array();
		foreach ( array_keys( $replacements ) as $old_url ) {
			$like         = '%' . $wpdb->esc_like( $old_url ) . '%';
			$conditions[] = '(post_content LIKE %s OR post_excerpt LIKE %s)';
			$args[]       = $like;
			$args[]       = $like;
		}
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision', 'attachment', 'nav_menu_item') AND (" . implode( ' OR ', $conditions ) . ')';
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, ...$args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$updated = 0;
		foreach ( $ids as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				continue;
			}
			$content = str_replace( array_keys( $replacements ), array_values( $replacements ), $post->post_content );
			$excerpt = str_replace( array_keys( $replacements ), array_values( $replacements ), $post->post_excerpt );
			if ( $content === $post->post_content && $excerpt === $post->post_excerpt ) {
				continue;
			}
			$result = wp_update_post(
				wp_slash(
					array(
						'ID'           => (int) $post_id,
						'post_content' => $content,
						'post_excerpt' => $excerpt,
					)
				),
				true
			);
			if ( ! is_wp_error( $result ) ) {
				++$updated;
			}
		}
		return $updated;
	}

	private function replace_url_domain( $url, $domain ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! $domain || empty( $parts['path'] ) ) {
			return '';
		}
		$new_url = 'https://' . $domain . $parts['path'];
		if ( isset( $parts['query'] ) && '' !== $parts['query'] ) {
			$new_url .= '?' . $parts['query'];
		}
		if ( isset( $parts['fragment'] ) && '' !== $parts['fragment'] ) {
			$new_url .= '#' . $parts['fragment'];
		}
		return esc_url_raw( $new_url );
	}

	private function authorize_ajax() {
		check_ajax_referer( 'zjf_cloud_media', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => '权限不足。' ), 403 );
		}
	}
}

