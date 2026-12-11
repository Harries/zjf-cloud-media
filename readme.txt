=== ZJF Cloud Media ===
Contributors: zjf
Tags: image, media, cloud, cdn, zjf
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later

将 WordPress 媒体库图片自动或批量上传到 ZJF，并在前台使用云端图片地址。

== 功能 ==

* 新上传图片自动同步到 ZJF。
* 上传原图及 WordPress 生成的所有图片尺寸。
* 历史媒体库分批迁移、失败重试。
* 自动改写附件 URL、图片尺寸 URL 和 srcset。
* 可选 ZJF 压缩、WebP、水印、自定义域名和相册。
* 一键将已迁移图片及文章正文中的旧图片 URL 批量替换为新的自定义域名。
* 可选上传完成后删除本地文件。
* 可选删除附件时同步删除 ZJF 文件。

== 安装 ==

1. 将 zjf-cloud-media 目录上传到 /wp-content/plugins/。
2. 在 WordPress 插件页面启用 ZJF Cloud Media。
3. 前往“设置 > ZJF 云端图片”。
4. 填写从 https://zjf.ai 获取的 API Token 并保存。
5. 点击“测试已保存的连接”。

建议 Token 包含 upload、read、delete 权限。当前 ZJF 单文件限制为 5MB，支持 JPEG、PNG、GIF 和 WebP。

== 注意事项 ==

ZJF 当前 API 会将原图和 WordPress 各尺寸分别记录为图片。建议先关闭“删除本地文件”，验证站点图片显示正常后再开启。

== Changelog ==

= 1.1.1 =
* 修正 WordPress.org 插件与作者主页元数据冲突。

= 1.1.0 =
* 新增自定义域名图片 URL 批量替换功能。

= 1.0.0 =
* 初始版本。

