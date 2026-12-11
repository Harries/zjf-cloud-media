<?php
// 默认保留配置和附件迁移元数据，避免误删云端文件或导致已有图片失去映射。
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

