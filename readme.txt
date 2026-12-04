=== NextPress Local Avatars ===
Contributors: nexthubwp
Tags: avatar, gravatar, user photos, users, profile
Requires at least: 6.6
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPL-2.0-or-later
License URI: https://spdx.org/licenses/GPL-2.0-or-later.html

Upload and manage local user profile avatars through the WordPress Media Library.

== Description ==

NextPress Local Avatars adds a profile avatar upload field to WordPress user profiles. Uploaded images are stored in the Media Library and used by WordPress wherever `get_avatar()` is called.

Features:
* Upload JPG, PNG, GIF, and WebP profile images.
* Store avatar images in the WordPress Media Library.
* Replace Gravatar with a user's local avatar automatically.
* Remove a local avatar from the user profile.
* Optional local-only mode to avoid using Gravatar for users without a local avatar.
* Dedicated settings screen under Settings → Local Avatars.
* Profile photo preview before saving.
* Retain the existing Simple Local Avatars user-meta key so previously saved avatar attachment IDs remain available.

== REST API ==

Namespace: `nextpress-local-avatars/v1`

Current user's avatar:
* `GET /wp-json/nextpress-local-avatars/v1/avatar/me` — get the authenticated user's avatar.
* `POST /wp-json/nextpress-local-avatars/v1/avatar/me` — upload an avatar. Send `multipart/form-data` with the image in the `file` field (or `avatar` field). Optional `alt_text` field.
* `DELETE /wp-json/nextpress-local-avatars/v1/avatar/me` — remove the authenticated user's local avatar.

User avatar:
* `GET /wp-json/nextpress-local-avatars/v1/users/{user_id}/avatar` — get a user's avatar information.
* `POST /wp-json/nextpress-local-avatars/v1/users/{user_id}/avatar` — upload or replace a user's avatar. Requires permission to edit that user and upload files.
* `DELETE /wp-json/nextpress-local-avatars/v1/users/{user_id}/avatar` — remove a user's local avatar. Requires permission to edit that user and upload files.

The `me` endpoints require WordPress authentication. For cookie authentication, send a valid WordPress REST nonce in the `X-WP-Nonce` header. Application Passwords can also be used over HTTPS. The user-specific GET endpoint is public because WordPress avatar URLs are normally public. Deleting an avatar removes its user association but leaves the Media Library attachment intact.

Successful responses include `user_id`, `has_avatar`, `avatar_url`, `attachment_id`, and `source`.

== Installation ==

1. Upload the `nextpress-local-avatars` folder to `/wp-content/plugins/`.
2. Activate NextPress Local Avatars in the WordPress Plugins screen.
3. Edit a user profile and upload an image in the NextPress Local Avatar section.
4. Avatar output is handled automatically by WordPress `get_avatar()`.

== Support ==

For plugin support, use the support channel provided by the NextPress publisher.

== Privacy ==

Avatar images are stored in the site's WordPress Media Library. This plugin does not send uploaded images or profile data to NextPress. When a user has no local avatar and local-only mode is disabled, WordPress may use the site's configured remote avatar provider (commonly Gravatar). Enable **Disable Gravatar requests** in Settings → Local Avatars to use a local WordPress placeholder instead.
== Changelog ==

= 1.1.1 =
* Corrected the plugin ZIP directory to match the plugin slug and text domain.
* Improved profile upload validation and upload-size checks.
* Improved REST upload validation and corrected the REST route definition.
* Corrected the local-only fallback to use a bundled WordPress core image.

= 1.1.0 =
* Added REST API endpoints to retrieve, upload, replace, and remove avatars.
* Added permission checks for user-specific avatar management routes.
* Added multipart image validation and optional avatar alt text support.

= 1.0.2 =
* Fixed profile form multipart encoding so avatar file uploads are received by WordPress.
* Improved upload error validation.

= 1.0.0 =
* Added the standalone NextPress avatar management interface.
* Added local avatar integration through the WordPress `get_avatar_data` filter.
* Preserved the existing avatar attachment metadata key for migration compatibility.
* Added an optional local-only avatar setting.
