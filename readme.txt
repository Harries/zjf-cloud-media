=== ZJF Cloud Media ===
Contributors: jxausea
Tags: image, media, cloud, cdn, zjf
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later

Automatically upload and migrate WordPress media images to ZJF and serve them from cloud URLs.

== Description ==

ZJF Cloud Media connects a WordPress site to the ZJF hosted image service. Site administrators can automatically upload new media images, migrate existing images in batches, and serve attachment URLs and responsive image sources from ZJF.

Features include:

* Automatic upload of newly added media images.
* Upload of the original image and WordPress-generated image sizes.
* Batch migration of existing media with progress reporting and retry support.
* Automatic replacement of attachment URLs, image size URLs, and `srcset` sources.
* Optional ZJF compression, WebP output, watermarking, albums, and custom domains.
* Batch switching of migrated image URLs and post content to a verified custom domain.
* Optional removal of local files after every image size uploads successfully.
* Optional deletion of corresponding ZJF files when an attachment is permanently deleted.

== External service ==

This plugin depends on the ZJF hosted image service to store and deliver images. It sends media files selected or uploaded by the site administrator, their filenames and image metadata, and the administrator-provided API token to `https://zjf.ai`. No data is sent until an administrator configures a ZJF API token and enables or starts an upload.

The service is operated by ZJF and is subject to its published policies:

* Service website and documentation: https://zjf.ai/docs
* Terms of service: https://zjf.ai/terms
* Privacy policy: https://zjf.ai/privacy

== Installation ==

1. Upload the `zjf-cloud-media` directory to `/wp-content/plugins/`, or install the ZIP through the WordPress Plugins screen.
2. Activate ZJF Cloud Media.
3. Go to **Settings > ZJF Cloud Media**.
4. Enter an API token created at https://zjf.ai and save the settings.
5. Select **Test saved connection**.

The token should include `upload`, `read`, and `delete` scopes for all plugin features. ZJF currently accepts JPEG, PNG, GIF, and WebP files up to 5 MB each.

== Frequently Asked Questions ==

= Does this plugin require a ZJF account? =

Yes. An administrator must provide a valid ZJF API token before images can be uploaded.

= Can I keep local copies of images? =

Yes. Local files are kept by default. Enable local deletion only after confirming that the cloud URLs work correctly on your site.

= Why does one attachment create multiple ZJF images? =

WordPress generates several image sizes for responsive delivery. When image-size uploads are enabled, the plugin uploads each generated file so WordPress can continue serving an appropriate size through `srcset`.

== Changelog ==

= 1.1.2 =
* Updated WordPress.org metadata, English documentation, and release archive exclusions.

= 1.1.1 =
* Corrected conflicting plugin and author URI metadata.

= 1.1.0 =
* Added batch replacement of migrated image URLs with a verified custom domain.

= 1.0.0 =
* Initial release.

