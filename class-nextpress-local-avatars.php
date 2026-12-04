<?php
/**
 * Core avatar functionality.
 *
 * @package NextPressLocalAvatars
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides local avatar uploads and WordPress avatar integration.
 */
final class NextPress_Local_Avatars {
	/**
	 * Legacy metadata key retained so existing installations keep their avatars.
	 *
	 * @var string
	 */
	private const AVATAR_META_KEY = 'simple_local_avatar';

	/**
	 * Singleton instance.
	 *
	 * @var NextPress_Local_Avatars|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return NextPress_Local_Avatars
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register WordPress hooks.
	 */
	private function __construct() {
		add_action( 'show_user_profile', array( $this, 'render_profile_field' ) );
		add_action( 'edit_user_profile', array( $this, 'render_profile_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_profile_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile_field' ) );
		add_action( 'user_profile_update_errors', array( $this, 'validate_profile_upload' ), 10, 3 );
		add_filter( 'get_avatar_data', array( $this, 'filter_avatar_data' ), 20, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( NPLA_FILE ), array( $this, 'plugin_action_links' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'admin_head', array( $this, 'admin_ui_styles' ) );
		add_action( 'admin_footer-user-edit.php', array( $this, 'profile_preview_script' ) );
		add_action( 'admin_footer-profile.php', array( $this, 'profile_preview_script' ) );
	}

	/**
	 * Add a settings shortcut.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=nextpress-local-avatars' ) ) . '">' . esc_html__( 'Settings', 'nextpress-local-avatars' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Register the plugin settings page and option.
	 */
	public function register_settings() {
		register_setting(
			'npla_settings',
			'npla_local_only',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => static function ( $value ) {
					return (bool) $value;
				},
				'default'           => false,
			)
		);
	}

	/**
	 * Add the settings screen under Settings.
	 */
	public function register_admin_page() {
		add_options_page(
			__( 'NextPress Local Avatars', 'nextpress-local-avatars' ),
			__( 'Local Avatars', 'nextpress-local-avatars' ),
			'manage_options',
			'nextpress-local-avatars',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Render the plugin settings dashboard.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$local_only = (bool) get_option( 'npla_local_only', false );
		?>
		<div class="wrap npla-wrap">
			<div class="npla-header">
				<div class="npla-brand">
					<div class="npla-mark"><span class="dashicons dashicons-format-image"></span></div>
					<div>
						<p class="npla-eyebrow"><?php esc_html_e( 'NEXTPRESS PLUGINS', 'nextpress-local-avatars' ); ?></p>
						<h1><?php esc_html_e( 'Local Avatars', 'nextpress-local-avatars' ); ?></h1>
						<p><?php esc_html_e( 'A simple, private way to manage profile photos on your WordPress site.', 'nextpress-local-avatars' ); ?></p>
					</div>
				</div>
				<span class="npla-version">v<?php echo esc_html( NPLA_VERSION ); ?></span>
			</div>

			<div class="npla-layout">
				<main class="npla-main">
					<section class="npla-card npla-intro-card">
						<div class="npla-card-icon"><span class="dashicons dashicons-admin-users"></span></div>
						<div>
							<h2><?php esc_html_e( 'Your avatars, hosted locally', 'nextpress-local-avatars' ); ?></h2>
							<p><?php esc_html_e( 'Upload a photo from any user profile. NextPress Local Avatars stores it in your Media Library and automatically uses it across your site wherever WordPress displays an avatar.', 'nextpress-local-avatars' ); ?></p>
						</div>
					</section>

					<form method="post" action="options.php">
						<?php settings_fields( 'npla_settings' ); ?>
						<section class="npla-card">
							<div class="npla-card-heading">
								<div>
									<h2><?php esc_html_e( 'Privacy & fallback', 'nextpress-local-avatars' ); ?></h2>
									<p><?php esc_html_e( 'Choose what happens when a user has not uploaded a local avatar.', 'nextpress-local-avatars' ); ?></p>
								</div>
								<span class="npla-status <?php echo $local_only ? 'is-on' : 'is-off'; ?>">
									<?php echo $local_only ? esc_html__( 'Local only', 'nextpress-local-avatars' ) : esc_html__( 'Gravatar allowed', 'nextpress-local-avatars' ); ?>
								</span>
							</div>
							<label class="npla-toggle-row" for="npla_local_only">
								<span class="npla-toggle-copy">
									<strong><?php esc_html_e( 'Disable Gravatar requests', 'nextpress-local-avatars' ); ?></strong>
									<span><?php esc_html_e( 'Use the WordPress default avatar when a user has no local photo. This prevents the avatar from being requested from Gravatar.', 'nextpress-local-avatars' ); ?></span>
								</span>
								<input type="checkbox" class="npla-switch" id="npla_local_only" name="npla_local_only" value="1" <?php checked( $local_only ); ?> />
							</label>
							<div class="npla-actions">
								<?php submit_button( __( 'Save settings', 'nextpress-local-avatars' ), 'primary', 'submit', false ); ?>
							</div>
						</section>
					</form>
				</main>

				<aside class="npla-sidebar">
					<section class="npla-card npla-help-card">
						<div class="npla-side-icon"><span class="dashicons dashicons-camera"></span></div>
						<h3><?php esc_html_e( 'Add a profile photo', 'nextpress-local-avatars' ); ?></h3>
						<p><?php esc_html_e( 'Open a user profile and find the NextPress Local Avatar section to upload or remove a photo.', 'nextpress-local-avatars' ); ?></p>
						<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'Manage users', 'nextpress-local-avatars' ); ?></a>
					</section>
					<section class="npla-card npla-info-card">
						<h3><?php esc_html_e( 'Supported image types', 'nextpress-local-avatars' ); ?></h3>
						<div class="npla-file-types"><span>JPG</span><span>PNG</span><span>GIF</span><span>WEBP</span></div>
						<p><?php esc_html_e( 'Images are stored in your WordPress Media Library. No account or external service is required.', 'nextpress-local-avatars' ); ?></p>
					</section>
				</aside>
			</div>
			<p class="npla-footer"><?php esc_html_e( 'NextPress Local Avatars', 'nextpress-local-avatars' ); ?> <span>·</span> <?php esc_html_e( 'Simple profile photo management.', 'nextpress-local-avatars' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Add scoped admin styles for the settings and profile screens.
	 */
	public function admin_ui_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( 'settings_page_nextpress-local-avatars' !== $screen->id && 'profile' !== $screen->id && 'user-edit' !== $screen->id ) ) {
			return;
		}
		?>
		<style>
			.npla-wrap{max-width:1120px;margin:24px 20px 40px 0;color:#18181b}
			.npla-header{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:18px 0 26px}
			.npla-brand{display:flex;align-items:center;gap:16px}
			.npla-mark{width:54px;height:54px;border-radius:15px;background:#18181b;color:#fff;display:grid;place-items:center}
			.npla-mark .dashicons{font-size:27px;width:27px;height:27px}
			.npla-eyebrow{font-size:10px;font-weight:700;letter-spacing:1.4px;color:#71717a;margin:0 0 5px}
			.npla-header h1{font-size:25px;line-height:1.2;font-weight:700;margin:0 0 5px;color:#18181b}
			.npla-header p:last-child{margin:0;color:#71717a;font-size:13px}
			.npla-version{font-size:12px;color:#71717a;border:1px solid #e4e4e7;border-radius:999px;padding:6px 11px;background:#fff}
			.npla-layout{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:18px;align-items:start}
			.npla-main,.npla-sidebar{display:grid;gap:16px}
			.npla-card{background:#fff;border:1px solid #e4e4e7;border-radius:13px;padding:22px;box-shadow:0 1px 2px rgba(0,0,0,.025)}
			.npla-intro-card{display:flex;gap:16px;align-items:flex-start;background:#fafafa}
			.npla-card-icon,.npla-side-icon{width:40px;height:40px;flex:0 0 40px;border-radius:11px;background:#f0f0f1;color:#27272a;display:grid;place-items:center}
			.npla-card-icon .dashicons,.npla-side-icon .dashicons{font-size:20px}
			.npla-card h2{font-size:16px;margin:1px 0 7px;color:#18181b}
			.npla-card h3{font-size:14px;margin:12px 0 7px;color:#18181b}
			.npla-card p{font-size:13px;line-height:1.65;color:#71717a;margin:0}
			.npla-card-heading{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;padding-bottom:18px;border-bottom:1px solid #f0f0f1}
			.npla-status{font-size:11px;font-weight:600;padding:5px 9px;border-radius:999px;white-space:nowrap}
			.npla-status.is-on{background:#f4f4f5;color:#27272a}
			.npla-status.is-off{background:#fafafa;color:#71717a;border:1px solid #e4e4e7}
			.npla-toggle-row{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:19px 0 5px;cursor:pointer}
			.npla-toggle-copy{display:grid;gap:5px}
			.npla-toggle-copy strong{font-size:13px;color:#27272a}
			.npla-toggle-copy span{font-size:12px;line-height:1.55;color:#71717a;max-width:570px}
			.npla-switch{appearance:none!important;width:42px!important;height:24px!important;min-width:42px;border:0!important;border-radius:99px!important;background:#d4d4d8!important;position:relative;cursor:pointer;transition:background .18s;margin:0!important}
			.npla-switch:before{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .18s;box-shadow:0 1px 3px #0002}
			.npla-switch:checked{background:#18181b!important}
			.npla-switch:checked:before{transform:translateX(18px)}
			.npla-actions{border-top:1px solid #f0f0f1;margin-top:18px;padding-top:17px}
			.npla-actions .button-primary{background:#18181b;border-color:#18181b;padding:3px 15px;min-height:34px}
			.npla-actions .button-primary:hover{background:#3f3f46;border-color:#3f3f46}
			.npla-help-card .button{margin-top:15px;border-radius:7px}
			.npla-info-card{background:#fafafa}
			.npla-file-types{display:flex;gap:6px;margin:13px 0}
			.npla-file-types span{font-size:10px;font-weight:700;letter-spacing:.3px;border:1px solid #e4e4e7;border-radius:5px;padding:5px 7px;color:#52525b;background:#fff}
			.npla-footer{font-size:11px;color:#a1a1aa;margin:18px 2px}
			.npla-footer span{padding:0 5px}
			.npla-profile-box{display:flex;align-items:center;gap:18px;max-width:640px;padding:17px;border:1px solid #e4e4e7;border-radius:12px;background:#fff}
			.npla-profile-preview{width:76px;height:76px;flex:0 0 76px;border-radius:50%;object-fit:cover;background:#f4f4f5;border:1px solid #e4e4e7}
			.npla-profile-controls{display:grid;gap:8px}
			.npla-profile-controls input[type=file]{max-width:100%}
			.npla-profile-controls .description{margin:0;color:#71717a}
			.npla-remove-avatar{font-size:12px;color:#52525b}
			@media(max-width:850px){.npla-layout{grid-template-columns:1fr}.npla-sidebar{grid-template-columns:repeat(2,minmax(0,1fr))}}
			@media(max-width:600px){.npla-wrap{margin-right:10px}.npla-header{align-items:flex-start}.npla-layout{display:block}.npla-sidebar{display:grid;grid-template-columns:1fr;margin-top:16px}.npla-card{padding:17px}.npla-profile-box{align-items:flex-start;flex-direction:column}}
		</style>
		<?php
	}

	/**
	 * Preview the selected avatar before saving the profile.
	 */
	public function profile_preview_script() {
		?>
		<script>
		document.addEventListener('DOMContentLoaded',function(){
			var input=document.getElementById('npla_avatar');
			var preview=document.getElementById('npla-avatar-preview');
			var profileForm=document.getElementById('your-profile');
			if(profileForm){profileForm.setAttribute('enctype','multipart/form-data');profileForm.setAttribute('encoding','multipart/form-data');}
			if(!input||!preview){return;}
			input.addEventListener('change',function(){
				if(!input.files||!input.files[0]){return;}
				var file=input.files[0];
				if(!/^image\/(jpeg|png|gif|webp)$/.test(file.type)){return;}
				var reader=new FileReader();
				reader.onload=function(event){preview.src=event.target.result;};
				reader.readAsDataURL(file);
			});
		});
		</script>
		<?php
	}

	/**
	 * Render avatar controls on user profile screens.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function render_profile_field( $user ) {
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}

		$avatar_meta = get_user_meta( $user->ID, self::AVATAR_META_KEY, true );
		$avatar_id   = is_array( $avatar_meta ) && ! empty( $avatar_meta['media_id'] ) ? (int) $avatar_meta['media_id'] : ( is_numeric( $avatar_meta ) ? (int) $avatar_meta : 0 );
		$avatar_url  = $avatar_id ? wp_get_attachment_image_url( $avatar_id, 'thumbnail' ) : ( is_array( $avatar_meta ) && ! empty( $avatar_meta['full'] ) ? $avatar_meta['full'] : '' );
		?>
		<h2><?php esc_html_e( 'NextPress Local Avatar', 'nextpress-local-avatars' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="npla_avatar"><?php esc_html_e( 'Profile photo', 'nextpress-local-avatars' ); ?></label></th>
				<td>
					<div class="npla-profile-box">
						<img
							id="npla-avatar-preview"
							class="npla-profile-preview"
							src="<?php echo esc_url( $avatar_url ? $avatar_url : get_avatar_url( $user->ID, array( 'size' => 160 ) ) ); ?>"
							alt=""
						/>
						<div class="npla-profile-controls">
							<strong><?php esc_html_e( 'Choose a profile image', 'nextpress-local-avatars' ); ?></strong>
							<?php if ( current_user_can( 'upload_files' ) ) : ?>
								<input type="file" name="npla_avatar" id="npla_avatar" accept="image/jpeg,image/png,image/gif,image/webp" />
								<p class="description"><?php esc_html_e( 'JPG, PNG, GIF or WebP. The image is saved in your Media Library.', 'nextpress-local-avatars' ); ?></p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'You do not have permission to upload files.', 'nextpress-local-avatars' ); ?></p>
							<?php endif; ?>
							<?php if ( $avatar_id ) : ?>
								<label class="npla-remove-avatar"><input type="checkbox" name="npla_remove_avatar" value="1" /> <?php esc_html_e( 'Remove local avatar', 'nextpress-local-avatars' ); ?></label>
							<?php endif; ?>
						</div>
					</div>
					<?php wp_nonce_field( 'npla_save_avatar_' . $user->ID, 'npla_avatar_nonce' ); ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Validate an avatar upload before WordPress saves the profile.
	 *
	 * @param WP_Error $errors Profile update errors.
	 * @param bool     $update Whether this is an update.
	 * @param WP_User  $user   User being edited.
	 */
	public function validate_profile_upload( $errors, $update, $user ) {
		unset( $update );

		if ( empty( $_FILES['npla_avatar']['name'] ) ) {
			return;
		}

		if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_user', $user->ID ) ) {
			$errors->add(
				'npla_upload_forbidden',
				esc_html__( 'You are not allowed to upload an avatar for this user.', 'nextpress-local-avatars' )
			);
			return;
		}

		$file = $_FILES['npla_avatar'];

		if (
			! isset( $file['error'], $file['tmp_name'], $file['name'] ) ||
			UPLOAD_ERR_OK !== (int) $file['error'] ||
			empty( $file['tmp_name'] ) ||
			! is_uploaded_file( $file['tmp_name'] )
		) {
			$errors->add(
				'npla_upload_error',
				esc_html__( 'The avatar upload did not complete. Please try again.', 'nextpress-local-avatars' )
			);
			return;
		}

		$max_upload_size = wp_max_upload_size();
		$file_size       = isset( $file['size'] ) ? (int) $file['size'] : 0;

		if ( $max_upload_size > 0 && $file_size > $max_upload_size ) {
			$errors->add(
				'npla_upload_too_large',
				esc_html__( 'The avatar image is larger than your site upload limit.', 'nextpress-local-avatars' )
			);
			return;
		}

		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		$allowed = array( 'jpg', 'jpeg', 'png', 'gif', 'webp' );

		if ( empty( $checked['type'] ) || empty( $checked['ext'] ) || ! in_array( strtolower( $checked['ext'] ), $allowed, true ) ) {
			$errors->add(
				'npla_invalid_avatar',
				esc_html__( 'Use a valid JPG, PNG, GIF, or WebP image.', 'nextpress-local-avatars' )
			);
		}
	}

	/**
	 * Save the uploaded or removed avatar.
	 *
	 * @param int $user_id User ID.
	 */
	public function save_profile_field( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if (
			! isset( $_POST['npla_avatar_nonce'] ) ||
			! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['npla_avatar_nonce'] ) ),
				'npla_save_avatar_' . $user_id
			)
		) {
			return;
		}

		if ( ! empty( $_POST['npla_remove_avatar'] ) ) {
			delete_user_meta( $user_id, self::AVATAR_META_KEY );
			return;
		}

		if ( empty( $_FILES['npla_avatar']['name'] ) ) {
			return;
		}

		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$file    = $_FILES['npla_avatar'];
		$allowed = array( 'jpg', 'jpeg', 'png', 'gif', 'webp' );

		if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return;
		}

		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );

		if ( empty( $check['type'] ) || empty( $check['ext'] ) || ! in_array( strtolower( (string) $check['ext'] ), $allowed, true ) ) {
			return;
		}

		$attachment_id = media_handle_upload( 'npla_avatar', 0 );
		if ( is_wp_error( $attachment_id ) ) {
			return;
		}

		$full_url = wp_get_attachment_url( $attachment_id );
		update_user_meta(
			$user_id,
			self::AVATAR_META_KEY,
			array(
				'full'     => esc_url_raw( $full_url ),
				'media_id' => (int) $attachment_id,
			)
		);
	}

	/**
	 * Replace Gravatar URL with the user's local avatar when available.
	 *
	 * @param array  $args        Avatar arguments.
	 * @param mixed  $id_or_email User ID, email, or WordPress object.
	 * @return array
	 */
	public function filter_avatar_data( $args, $id_or_email ) {
		if ( ! empty( $args['force_default'] ) ) {
			return $args;
		}

		$user_id = $this->resolve_user_id( $id_or_email );
		if ( $user_id ) {
			$avatar_meta   = get_user_meta( $user_id, self::AVATAR_META_KEY, true );
			$attachment_id = is_array( $avatar_meta ) && ! empty( $avatar_meta['media_id'] ) ? (int) $avatar_meta['media_id'] : ( is_numeric( $avatar_meta ) ? (int) $avatar_meta : 0 );
			if ( $attachment_id ) {
				$image = wp_get_attachment_image_src( $attachment_id, array( (int) $args['size'], (int) $args['size'] ) );
				if ( $image && ! empty( $image[0] ) ) {
					$args['url']          = esc_url_raw( $image[0] );
					$args['found_avatar'] = true;
					$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
					if ( empty( $args['alt'] ) ) {
						$args['alt'] = $alt ? $alt : __( 'Profile avatar', 'nextpress-local-avatars' );
					}
					return $args;
				}
			}
			if ( is_array( $avatar_meta ) && ! empty( $avatar_meta['full'] ) ) {
				$args['url']          = esc_url_raw( $avatar_meta['full'] );
				$args['found_avatar'] = true;
				return $args;
			}
		}

		if ( get_option( 'npla_local_only', false ) ) {
			$args['url']          = includes_url( 'images/blank.gif' );
			$args['found_avatar'] = true;
		}

		return $args;
	}


	/**
	 * Register the NextPress Local Avatars REST API.
	 */
	public function register_rest_routes() {
		register_rest_route(
			'nextpress-local-avatars/v1',
			'/avatar/me',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_current_avatar' ),
					'permission_callback' => array( $this, 'rest_require_login' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_upload_current_avatar' ),
					'permission_callback' => array( $this, 'rest_can_upload_current_avatar' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'rest_delete_current_avatar' ),
					'permission_callback' => array( $this, 'rest_can_delete_current_avatar' ),
				),
			)
		);

		register_rest_route(
			'nextpress-local-avatars/v1',
			'/users/(?P<user_id>\d+)/avatar',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'rest_get_user_avatar' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'user_id' => array(
							'validate_callback' => static function ( $value ) {
								return is_numeric( $value ) && (int) $value > 0;
							},
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'rest_upload_user_avatar' ),
					'permission_callback' => array( $this, 'rest_can_edit_target_avatar' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'rest_delete_user_avatar' ),
					'permission_callback' => array( $this, 'rest_can_delete_target_avatar' ),
				),
			)
		);
	}

	/**
	 * Describe the current-user avatar endpoint.
	 *
	 * @return array
	 */
	public function rest_avatar_schema() {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'nextpress-local-avatar',
			'type'       => 'object',
			'properties' => array(
				'user_id'       => array( 'type' => 'integer', 'readonly' => true ),
				'has_avatar'    => array( 'type' => 'boolean', 'readonly' => true ),
				'avatar_url'    => array( 'type' => 'string', 'format' => 'uri', 'readonly' => true ),
				'attachment_id' => array( 'type' => 'integer', 'readonly' => true ),
				'source'        => array( 'type' => 'string', 'readonly' => true ),
			),
		);
	}

	/**
	 * Require an authenticated WordPress user.
	 *
	 * @return true|WP_Error
	 */
	public function rest_require_login() {
		if ( is_user_logged_in() ) {
			return true;
		}
		return new WP_Error( 'npla_rest_unauthorized', __( 'You must be logged in to manage your avatar.', 'nextpress-local-avatars' ), array( 'status' => 401 ) );
	}

	/**
	 * Check permission to upload or remove the current user's avatar.
	 *
	 * @return true|WP_Error
	 */
	public function rest_can_upload_current_avatar() {
		$login = $this->rest_require_login();
		if ( is_wp_error( $login ) ) {
			return $login;
		}
		if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_user', get_current_user_id() ) ) {
			return new WP_Error( 'npla_rest_forbidden', __( 'You are not allowed to change this avatar.', 'nextpress-local-avatars' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Check permission to remove the current user's avatar.
	 *
	 * @return true|WP_Error
	 */
	public function rest_can_delete_current_avatar() {
		$login = $this->rest_require_login();
		if ( is_wp_error( $login ) ) {
			return $login;
		}
		if ( ! current_user_can( 'edit_user', get_current_user_id() ) ) {
			return new WP_Error( 'npla_rest_forbidden', __( 'You are not allowed to remove this avatar.', 'nextpress-local-avatars' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Check permission to remove the requested user's avatar.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function rest_can_delete_target_avatar( $request ) {
		$user_id = absint( $request['user_id'] );
		if ( ! $user_id || ! get_user_by( 'id', $user_id ) ) {
			return new WP_Error( 'npla_user_not_found', __( 'User not found.', 'nextpress-local-avatars' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return new WP_Error( 'npla_rest_forbidden', __( 'You are not allowed to remove this avatar.', 'nextpress-local-avatars' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Check permission to edit the requested user's avatar.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function rest_can_edit_target_avatar( $request ) {
		$user_id = absint( $request['user_id'] );
		if ( ! $user_id || ! get_user_by( 'id', $user_id ) ) {
			return new WP_Error( 'npla_user_not_found', __( 'User not found.', 'nextpress-local-avatars' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return new WP_Error( 'npla_rest_forbidden', __( 'You are not allowed to change this avatar.', 'nextpress-local-avatars' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Get the current user's avatar.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_current_avatar() {
		return rest_ensure_response( $this->rest_avatar_data( get_current_user_id() ) );
	}

	/**
	 * Get a user's avatar. Avatar URLs are public, as they are in normal WordPress output.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_get_user_avatar( $request ) {
		$user_id = absint( $request['user_id'] );
		if ( ! $user_id || ! get_user_by( 'id', $user_id ) ) {
			return new WP_Error( 'npla_user_not_found', __( 'User not found.', 'nextpress-local-avatars' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $this->rest_avatar_data( $user_id ) );
	}

	/**
	 * Return normalized avatar information.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	private function rest_avatar_data( $user_id ) {
		$meta          = get_user_meta( $user_id, self::AVATAR_META_KEY, true );
		$attachment_id = is_array( $meta ) && ! empty( $meta['media_id'] ) ? absint( $meta['media_id'] ) : ( is_numeric( $meta ) ? absint( $meta ) : 0 );
		$local_url     = '';

		if ( $attachment_id ) {
			$local_url = wp_get_attachment_image_url( $attachment_id, 'full' );
		}
		if ( ! $local_url && is_array( $meta ) && ! empty( $meta['full'] ) ) {
			$local_url = esc_url_raw( $meta['full'] );
		}

		return array(
			'user_id'       => (int) $user_id,
			'has_avatar'    => (bool) $local_url,
			'avatar_url'    => $local_url ? esc_url_raw( $local_url ) : esc_url_raw( get_avatar_url( $user_id ) ),
			'attachment_id' => $attachment_id,
			'source'        => $local_url ? 'local' : 'wordpress',
		);
	}

	/**
	 * Upload an avatar for the current user.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_upload_current_avatar( $request ) {
		return $this->rest_upload_avatar_for_user( get_current_user_id(), $request );
	}

	/**
	 * Upload an avatar for a target user (requires edit_user capability).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_upload_user_avatar( $request ) {
		return $this->rest_upload_avatar_for_user( absint( $request['user_id'] ), $request );
	}

	/**
	 * Handle a REST multipart avatar upload.
	 *
	 * @param int             $user_id User ID.
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function rest_upload_avatar_for_user( $user_id, $request ) {
		$files = $request->get_file_params();
		$file  = isset( $files['file'] ) ? $files['file'] : ( isset( $files['avatar'] ) ? $files['avatar'] : null );

		if (
			! is_array( $file ) ||
			empty( $file['tmp_name'] ) ||
			! isset( $file['error'], $file['name'] ) ||
			UPLOAD_ERR_OK !== (int) $file['error'] ||
			! is_uploaded_file( $file['tmp_name'] )
		) {
			return new WP_Error( 'npla_missing_upload', __( 'Attach an image using the "file" or "avatar" field.', 'nextpress-local-avatars' ), array( 'status' => 400 ) );
		}

		$max_upload_size = wp_max_upload_size();
		$file_size       = isset( $file['size'] ) ? (int) $file['size'] : (int) filesize( $file['tmp_name'] );
		if ( $max_upload_size > 0 && $file_size > $max_upload_size ) {
			return new WP_Error( 'npla_upload_too_large', __( 'The avatar image is larger than your site upload limit.', 'nextpress-local-avatars' ), array( 'status' => 413 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
		$allowed = array( 'jpg', 'jpeg', 'png', 'gif', 'webp' );
		if ( empty( $checked['type'] ) || empty( $checked['ext'] ) || ! in_array( strtolower( $checked['ext'] ), $allowed, true ) ) {
			return new WP_Error( 'npla_invalid_file_type', __( 'Upload a JPG, PNG, GIF, or WebP image.', 'nextpress-local-avatars' ), array( 'status' => 415 ) );
		}

		$attachment_id = media_handle_sideload( $file, 0, sprintf( 'Local avatar for user %d', $user_id ) );
		if ( is_wp_error( $attachment_id ) ) {
			return new WP_Error( 'npla_upload_failed', $attachment_id->get_error_message(), array( 'status' => 500 ) );
		}

		$full_url = wp_get_attachment_url( $attachment_id );
		update_user_meta(
			$user_id,
			self::AVATAR_META_KEY,
			array(
				'full'     => esc_url_raw( $full_url ),
				'media_id' => (int) $attachment_id,
			)
		);

		$alt_text = $request->get_param( 'alt_text' );
		if ( is_string( $alt_text ) && '' !== $alt_text ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( wp_unslash( $alt_text ) ) );
		}

		return new WP_REST_Response( $this->rest_avatar_data( $user_id ), 201 );
	}

	/**
	 * Delete the current user's local avatar.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_delete_current_avatar() {
		return $this->rest_delete_avatar_for_user( get_current_user_id() );
	}

	/**
	 * Delete a target user's local avatar.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function rest_delete_user_avatar( $request ) {
		return $this->rest_delete_avatar_for_user( absint( $request['user_id'] ) );
	}

	/**
	 * Remove avatar metadata without deleting the Media Library attachment.
	 *
	 * @param int $user_id User ID.
	 * @return WP_REST_Response
	 */
	private function rest_delete_avatar_for_user( $user_id ) {
		delete_user_meta( $user_id, self::AVATAR_META_KEY );
		return rest_ensure_response(
			array(
				'user_id'    => (int) $user_id,
				'has_avatar' => false,
				'message'    => __( 'Local avatar removed.', 'nextpress-local-avatars' ),
			)
		);
	}

	/**
	 * Resolve a WordPress user ID from get_avatar() input.
	 *
	 * @param mixed $value Avatar identity.
	 * @return int
	 */
	private function resolve_user_id( $value ) {
		if ( $value instanceof WP_User ) {
			return (int) $value->ID;
		}
		if ( $value instanceof WP_Post ) {
			return (int) $value->post_author;
		}
		if ( is_object( $value ) && ! empty( $value->user_id ) ) {
			return (int) $value->user_id;
		}
		if ( is_numeric( $value ) ) {
			return (int) $value;
		}
		if ( is_string( $value ) && is_email( $value ) ) {
			$user = get_user_by( 'email', $value );
			return $user ? (int) $user->ID : 0;
		}
		return 0;
	}
}
