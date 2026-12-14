<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Qora_AC_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_qora_ac_export_logs', array( $this, 'export_logs_csv' ) );
		add_action( 'admin_post_qora_ac_clear_logs', array( $this, 'clear_logs' ) );
		add_action( 'admin_post_qora_ac_create_statement', array( $this, 'create_statement_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_deactivation_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_footer', array( $this, 'render_deactivation_modal' ) );
		add_action( 'wp_ajax_qora_ac_deactivation_cleanup', array( $this, 'ajax_deactivation_cleanup' ) );
		add_filter( 'plugin_action_links_' . QORA_AC_BASENAME, array( $this, 'add_plugin_action_links' ) );
		add_action( 'admin_notices', array( $this, 'render_promo_notice' ) );
		add_action( 'admin_post_qora_ac_dismiss_promo', array( $this, 'dismiss_promo_notice' ) );
	}

	public function add_plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=qora-compliance' ) ) . '">' . esc_html__( 'Settings', 'qora-accessibility-cookie' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	public function render_promo_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( defined( 'QORACRM_VERSION' ) || get_transient( 'qora_ac_promo_dismissed' ) ) {
			return;
		}
		$dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=qora_ac_dismiss_promo' ), 'qora_ac_dismiss_promo' );
		?>
		<div class="notice notice-info" style="border-left-color:#d4af37;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:10px 14px;">
			<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
				<span style="background:#212121;color:#d4af37;font-weight:800;padding:2px 8px;border-radius:4px;font-size:12px;">QoraCRM</span>
				<span><?php esc_html_e( 'Need a WordPress Form Builder, Kanban CRM & Visual Automations? Try QoraCRM — built by the same team.', 'qora-accessibility-cookie' ); ?></span>
			</div>
			<div style="display:flex;align-items:center;gap:8px;">
				<a href="https://qoracrm.com" target="_blank" rel="noopener" class="button" style="background:#d4af37;border-color:#b89528;color:#ffffff;font-weight:700;">
					<?php esc_html_e( 'Explore QoraCRM ↗', 'qora-accessibility-cookie' ); ?>
				</a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="button button-link">
					<?php esc_html_e( 'Hide for 30 days', 'qora-accessibility-cookie' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	public function dismiss_promo_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'qora-accessibility-cookie' ) );
		}
		check_admin_referer( 'qora_ac_dismiss_promo' );
		set_transient( 'qora_ac_promo_dismissed', 1, 30 * DAY_IN_SECONDS );
		$redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=qora-compliance' );
		wp_safe_redirect( $redirect );
		exit;
	}

	public function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_qora-compliance' !== $hook ) {
			return;
		}
		wp_enqueue_script(
			'qora-ac-admin',
			QORA_AC_URL . 'assets/js/qora-admin.js',
			array(),
			QORA_AC_VERSION,
			true
		);
		wp_localize_script(
			'qora-ac-admin',
			'qoraAcAdmin',
			array(
				'copiedText' => __( 'Copied!', 'qora-accessibility-cookie' ),
			)
		);
	}

	public function enqueue_deactivation_assets( $hook ) {
		if ( 'plugins.php' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'qora-ac-deactivation',
			QORA_AC_URL . 'assets/css/qora-deactivation.css',
			array(),
			QORA_AC_VERSION
		);
		wp_enqueue_script(
			'qora-ac-deactivation',
			QORA_AC_URL . 'assets/js/qora-deactivation.js',
			array(),
			QORA_AC_VERSION,
			true
		);
		wp_localize_script(
			'qora-ac-deactivation',
			'qoraAcDeact',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'qora_ac_deactivation_nonce' ),
				'processing' => __( 'Processing...', 'qora-accessibility-cookie' ),
			)
		);
	}

	public function render_deactivation_modal() {
		global $pagenow;
		if ( 'plugins.php' !== $pagenow ) {
			return;
		}
		$reasons = array(
			'temporary'       => __( 'This is a temporary deactivation for testing.', 'qora-accessibility-cookie' ),
			'not_working'     => __( 'The plugin is not working properly.', 'qora-accessibility-cookie' ),
			'found_better'    => __( 'I found a better alternative plugin.', 'qora-accessibility-cookie' ),
			'missing_feature' => __( 'It is missing a specific feature.', 'qora-accessibility-cookie' ),
			'other'           => __( 'Other', 'qora-accessibility-cookie' ),
		);
		?>
		<div class="qora-ac-deact-backdrop" id="qora-ac-deact-backdrop"></div>
		<div class="qora-ac-deact-modal" id="qora-ac-deact-modal" role="dialog" aria-modal="true" aria-labelledby="qora-ac-deact-title">
			<div class="qora-ac-deact-head">
				<div class="qora-ac-deact-title">
					<span class="qora-ac-deact-logo">Q</span>
					<h3 id="qora-ac-deact-title"><?php esc_html_e( 'Quick Feedback', 'qora-accessibility-cookie' ); ?></h3>
				</div>
				<button type="button" class="qora-ac-deact-close" aria-label="<?php esc_attr_e( 'Close', 'qora-accessibility-cookie' ); ?>">&times;</button>
			</div>
			<div class="qora-ac-deact-body">
				<p class="qora-ac-deact-desc"><?php esc_html_e( 'If you have a moment, please share why you are deactivating Qora Accessibility & Cookie:', 'qora-accessibility-cookie' ); ?></p>
				<div>
					<?php foreach ( $reasons as $val => $label ) : ?>
						<div class="qora-ac-reason-item">
							<label>
								<input type="radio" name="qora_ac_deact_reason" value="<?php echo esc_attr( $val ); ?>" />
								<?php echo esc_html( $label ); ?>
							</label>
							<?php if ( 'temporary' !== $val ) : ?>
								<div class="qora-ac-reason-details">
									<textarea placeholder="<?php esc_attr_e( 'Please share a few details...', 'qora-accessibility-cookie' ); ?>"></textarea>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="qora-ac-delete-wrap">
					<label class="qora-ac-delete-label">
						<input type="checkbox" id="qora-ac-delete-data" value="1" />
						<span>
							<?php esc_html_e( 'Delete all Qora Accessibility & Cookie data (settings and consent logs) permanently', 'qora-accessibility-cookie' ); ?><br />
							<span class="qora-ac-delete-warn"><?php esc_html_e( 'Warning: This action cannot be undone!', 'qora-accessibility-cookie' ); ?></span>
						</span>
					</label>
				</div>
			</div>
			<div class="qora-ac-deact-foot">
				<button type="button" class="button" id="qora-ac-deact-skip"><?php esc_html_e( 'Skip & Deactivate', 'qora-accessibility-cookie' ); ?></button>
				<button type="button" class="button" id="qora-ac-deact-submit" style="background:#d4af37;border-color:#b89528;color:#ffffff;font-weight:700;"><?php esc_html_e( 'Submit & Deactivate', 'qora-accessibility-cookie' ); ?></button>
			</div>
			<p class="qora-ac-deact-note">
				<?php esc_html_e( 'If you select a reason and click "Submit & Deactivate", your selected reason, optional comments, site URL, and plugin version will be sent to QoraCRM (services.qoracrm.com).', 'qora-accessibility-cookie' ); ?>
			</p>
		</div>
		<?php
	}

	public function ajax_deactivation_cleanup() {
		check_ajax_referer( 'qora_ac_deactivation_nonce', 'nonce' );
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error();
		}

		$reason      = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$details     = isset( $_POST['details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['details'] ) ) : '';
		$delete_data = isset( $_POST['delete_data'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['delete_data'] ) );

		if ( $reason ) {
			$api_url = defined( 'QORACRM_API_URL' ) ? QORACRM_API_URL : 'https://services.qoracrm.com/api/v1';
			$payload = array(
				'plugin'  => 'qora-accessibility-cookie',
				'reason'  => $reason,
				'details' => $details,
				'domain'  => home_url(),
				'version' => QORA_AC_VERSION,
			);
			/**
			 * Filters the deactivation feedback payload before sending.
			 */
			$payload = apply_filters( 'qora_ac_deactivation_payload', $payload );

			wp_remote_post(
				$api_url . '/deactivate',
				array(
					'blocking' => false,
					'headers'  => array(
						'Content-Type' => 'application/json',
					),
					'body'     => wp_json_encode( $payload ),
				)
			);
		}

		if ( $delete_data ) {
			delete_option( QORA_AC_OPTION );
			delete_option( 'qora_ac_last_deactivation_feedback' );
			global $wpdb;
			$table = $wpdb->prefix . 'qora_consent_logs';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- User requested full data deletion on deactivation.
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
		}

		wp_send_json_success();
	}

	public function register_menu() {
		add_menu_page(
			__( 'Qora Accessibility & Cookie', 'qora-accessibility-cookie' ),
			__( 'Qora Compliance', 'qora-accessibility-cookie' ),
			'manage_options',
			'qora-compliance',
			array( $this, 'render_page' ),
			'dashicons-universal-access',
			65
		);
	}

	public function register_settings() {
		register_setting(
			'qora_ac_settings_group',
			QORA_AC_OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	public function sanitize_settings( $input ) {
		$defaults = qora_ac_default_settings();
		$output   = array();

		$output['a11y_enabled']       = ! empty( $input['a11y_enabled'] ) ? 1 : 0;
		$output['cookie_enabled']     = ! empty( $input['cookie_enabled'] ) ? 1 : 0;
		$output['a11y_show_desktop']  = ! empty( $input['a11y_show_desktop'] ) ? 1 : 0;
		$output['a11y_show_mobile']   = ! empty( $input['a11y_show_mobile'] ) ? 1 : 0;
		$output['a11y_skip_link']     = ! empty( $input['a11y_skip_link'] ) ? 1 : 0;
		$output['a11y_focus_outline'] = ! empty( $input['a11y_focus_outline'] ) ? 1 : 0;
		$output['a11y_unlock_zoom']   = ! empty( $input['a11y_unlock_zoom'] ) ? 1 : 0;
		$output['a11y_tts_enabled']   = ! empty( $input['a11y_tts_enabled'] ) ? 1 : 0;
		$output['cookie_gcm_v2']      = ! empty( $input['cookie_gcm_v2'] ) ? 1 : 0;
		$output['cookie_block_embeds']= ! empty( $input['cookie_block_embeds'] ) ? 1 : 0;
		$output['cookie_log_enabled'] = ! empty( $input['cookie_log_enabled'] ) ? 1 : 0;

		$lang = isset( $input['widget_language'] ) ? sanitize_key( $input['widget_language'] ) : 'auto';
		$allowed_langs = array( 'auto', 'en', 'de', 'fr', 'es', 'it', 'nl', 'pl', 'pt', 'ro', 'cs', 'sv', 'uk', 'ru', 'he' );
		$output['widget_language'] = in_array( $lang, $allowed_langs, true ) ? $lang : 'auto';

		$accent = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '';
		$output['accent_color'] = $accent ? $accent : $defaults['accent_color'];

		$dark = isset( $input['dark_color'] ) ? sanitize_hex_color( $input['dark_color'] ) : '';
		$output['dark_color'] = $dark ? $dark : $defaults['dark_color'];

		$theme = isset( $input['theme_mode'] ) ? sanitize_key( $input['theme_mode'] ) : 'auto';
		$output['theme_mode'] = in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ? $theme : 'auto';

		$pos = isset( $input['a11y_position'] ) ? sanitize_key( $input['a11y_position'] ) : 'bottom-right';
		$output['a11y_position'] = in_array( $pos, array( 'bottom-right', 'bottom-left' ), true ) ? $pos : 'bottom-right';

		$layout = isset( $input['cookie_layout'] ) ? sanitize_key( $input['cookie_layout'] ) : 'bar';
		$output['cookie_layout'] = in_array( $layout, array( 'bar', 'box-left', 'box-right' ), true ) ? $layout : 'bar';

		$text_fields = array(
			'a11y_button_label',
			'cookie_title',
			'cookie_accept_text',
			'cookie_reject_text',
			'cookie_customize_text',
			'cookie_save_text',
			'cookie_version',
		);
		foreach ( $text_fields as $field ) {
			$output[ $field ] = isset( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : $defaults[ $field ];
		}

		$output['cookie_description'] = isset( $input['cookie_description'] )
			? sanitize_textarea_field( $input['cookie_description'] )
			: $defaults['cookie_description'];

		$output['cookie_blocked_patterns'] = isset( $input['cookie_blocked_patterns'] )
			? sanitize_textarea_field( $input['cookie_blocked_patterns'] )
			: $defaults['cookie_blocked_patterns'];

		$output['a11y_statement_url'] = isset( $input['a11y_statement_url'] )
			? esc_url_raw( $input['a11y_statement_url'] )
			: '';

		$output['cookie_policy_url'] = isset( $input['cookie_policy_url'] )
			? esc_url_raw( $input['cookie_policy_url'] )
			: '';

		return $output;
	}

	public function export_logs_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'qora-accessibility-cookie' ) );
		}
		check_admin_referer( 'qora_ac_export_logs' );

		global $wpdb;
		$table = $wpdb->prefix . 'qora_consent_logs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Export custom plugin consent logs table.
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, consent_id, ip_hash, categories, consent_version, page_url, created_at FROM %i ORDER BY id DESC',
				$table
			),
			ARRAY_A
		);

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=qora-consent-logs-' . gmdate( 'Y-m-d' ) . '.csv' );

		$format_csv = static function ( $fields ) {
			$escaped = array();
			foreach ( $fields as $val ) {
				$str = (string) $val;
				if ( '' !== $str && preg_match( '/^\s*[=+\-@\t\r]/', $str ) ) {
					$str = "'" . $str;
				}
				$escaped[] = '"' . str_replace( '"', '""', $str ) . '"';
			}
			return implode( ',', $escaped ) . "\r\n";
		};

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text/csv download stream.
		echo $format_csv( array( 'ID', 'Consent ID', 'IP Hash (SHA-256)', 'Categories', 'Version', 'Page URL', 'Created At (UTC)' ) );
		foreach ( $rows as $row ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text/csv download stream.
			echo $format_csv( $row );
		}
		exit;
	}

	public function clear_logs() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'qora-accessibility-cookie' ) );
		}
		check_admin_referer( 'qora_ac_clear_logs' );

		global $wpdb;
		$table = $wpdb->prefix . 'qora_consent_logs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Clear custom plugin consent logs table.
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) );

		wp_safe_redirect( admin_url( 'admin.php?page=qora-compliance&tab=logs&cleared=1' ) );
		exit;
	}

	public function create_statement_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'qora-accessibility-cookie' ) );
		}
		check_admin_referer( 'qora_ac_create_statement' );

		$site_name   = get_bloginfo( 'name' );
		$admin_email = get_option( 'admin_email' );
		$content     = sprintf(
			"<h2>Accessibility Statement for %s</h2>\n" .
			"<p>We are committed to ensuring digital accessibility for people with disabilities. We continually improve the user experience for everyone and apply relevant accessibility standards (WCAG 2.1 AA / European Accessibility Act).</p>\n" .
			"<h3>Measures to Support Accessibility</h3>\n" .
			"<ul>\n<li>Include accessibility throughout our internal policies and website updates.</li>\n<li>Provide an on-site Accessibility Widget for text sizing, contrast, dyslexia-friendly typography, keyboard navigation, and screen-reader helpers.</li>\n</ul>\n" .
			"<h3>Feedback</h3>\n" .
			"<p>If you encounter accessibility barriers on %s, please contact us at <a href=\"mailto:%s\">%s</a>.</p>",
			esc_html( $site_name ),
			esc_html( $site_name ),
			esc_attr( $admin_email ),
			esc_html( $admin_email )
		);

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Accessibility Statement', 'qora-accessibility-cookie' ),
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$settings                       = qora_ac_get_settings();
			$settings['a11y_statement_url'] = get_permalink( $page_id );
			update_option( QORA_AC_OPTION, $settings );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=qora-compliance&tab=settings&statement_created=1' ) );
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings   = qora_ac_get_settings();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab navigation parameter.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline" style="display:inline-flex;align-items:center;flex-wrap:wrap;gap:8px;">
				<span class="dashicons dashicons-universal-access" style="font-size:26px;width:26px;height:26px;color:#d4af37;"></span>
				<span><?php esc_html_e( 'Qora Accessibility & Cookie', 'qora-accessibility-cookie' ); ?></span>
				<span style="font-size:12px;background:#212121;color:#d4af37;border:1px solid #d4af37;padding:3px 10px;border-radius:999px;font-weight:600;line-height:1.4;"><?php esc_html_e( 'All Pro Features Free · Zero SaaS', 'qora-accessibility-cookie' ); ?></span>
			</h1>
			<a href="<?php echo esc_url( QORA_AC_DONATE_URL ); ?>" target="_blank" rel="noopener" class="button" style="float:right;margin-top:8px;background:#d4af37;border-color:#b89528;color:#ffffff;font-weight:700;">
				☕ <?php esc_html_e( 'Donate / Support Qora', 'qora-accessibility-cookie' ); ?>
			</a>
			<hr class="wp-header-end" style="clear:both;" />
			<p class="description"><?php esc_html_e( 'Lightweight WCAG/EAA Accessibility Widget & GDPR Cookie Consent. Runs locally on your site with no traffic limits or PageSpeed bloat.', 'qora-accessibility-cookie' ); ?></p>

			<nav class="nav-tab-wrapper" style="margin-bottom:18px;">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=qora-compliance&tab=settings' ) ); ?>" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'qora-accessibility-cookie' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=qora-compliance&tab=scanner' ) ); ?>" class="nav-tab <?php echo 'scanner' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Site Scanner', 'qora-accessibility-cookie' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=qora-compliance&tab=logs' ) ); ?>" class="nav-tab <?php echo 'logs' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Consent Logs & Analytics', 'qora-accessibility-cookie' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=qora-compliance&tab=guide' ) ); ?>" class="nav-tab <?php echo 'guide' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Script Blocker & Shortcodes', 'qora-accessibility-cookie' ); ?>
				</a>
			</nav>

			<?php if ( 'logs' === $active_tab ) : ?>
				<?php $this->render_logs_tab(); ?>
			<?php elseif ( 'scanner' === $active_tab ) : ?>
				<?php $this->render_scanner_tab(); ?>
			<?php elseif ( 'guide' === $active_tab ) : ?>
				<?php $this->render_guide_tab(); ?>
			<?php else : ?>
				<?php $this->render_settings_tab( $settings ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_settings_tab( $s ) {
		?>
		<div style="display:flex;align-items:flex-start;gap:20px;flex-wrap:wrap;">
		<form method="post" action="options.php" style="flex:1 1 600px;max-width:860px;min-width:0;">
			<?php settings_fields( 'qora_ac_settings_group' ); ?>

			<div class="card" style="max-width:100%;padding:16px 20px;margin-bottom:16px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'General & Brand', 'qora-accessibility-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Modules', 'qora-accessibility-cookie' ); ?></th>
						<td>
							<label style="display:block;margin-bottom:8px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_enabled]" value="1" <?php checked( 1, $s['a11y_enabled'] ); ?> />
								<strong><?php esc_html_e( 'Enable Accessibility Widget', 'qora-accessibility-cookie' ); ?></strong> (WCAG / EAA / ADA)
							</label>
							<label style="display:block;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_enabled]" value="1" <?php checked( 1, $s['cookie_enabled'] ); ?> />
								<strong><?php esc_html_e( 'Enable Cookie Consent Banner', 'qora-accessibility-cookie' ); ?></strong> (GDPR / ePrivacy)
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_accent"><?php esc_html_e( 'Accent Color', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="color" id="qora_accent" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[accent_color]" value="<?php echo esc_attr( $s['accent_color'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_dark_col"><?php esc_html_e( 'Dark Color', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="color" id="qora_dark_col" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[dark_color]" value="<?php echo esc_attr( $s['dark_color'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_theme"><?php esc_html_e( 'Widget Theme', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<select id="qora_theme" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[theme_mode]">
								<option value="auto" <?php selected( 'auto', $s['theme_mode'] ); ?>><?php esc_html_e( 'Auto (System)', 'qora-accessibility-cookie' ); ?></option>
								<option value="light" <?php selected( 'light', $s['theme_mode'] ); ?>><?php esc_html_e( 'Light', 'qora-accessibility-cookie' ); ?></option>
								<option value="dark" <?php selected( 'dark', $s['theme_mode'] ); ?>><?php esc_html_e( 'Dark', 'qora-accessibility-cookie' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_lang"><?php esc_html_e( 'Widget Language', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<select id="qora_lang" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[widget_language]">
								<option value="auto" <?php selected( 'auto', $s['widget_language'] ); ?>>Auto (Browser / Site Language)</option>
								<option value="en" <?php selected( 'en', $s['widget_language'] ); ?>>English</option>
								<option value="de" <?php selected( 'de', $s['widget_language'] ); ?>>Deutsch</option>
								<option value="fr" <?php selected( 'fr', $s['widget_language'] ); ?>>Français</option>
								<option value="es" <?php selected( 'es', $s['widget_language'] ); ?>>Español</option>
								<option value="it" <?php selected( 'it', $s['widget_language'] ); ?>>Italiano</option>
								<option value="nl" <?php selected( 'nl', $s['widget_language'] ); ?>>Nederlands</option>
								<option value="pl" <?php selected( 'pl', $s['widget_language'] ); ?>>Polski</option>
								<option value="pt" <?php selected( 'pt', $s['widget_language'] ); ?>>Português</option>
								<option value="ro" <?php selected( 'ro', $s['widget_language'] ); ?>>Română</option>
								<option value="cs" <?php selected( 'cs', $s['widget_language'] ); ?>>Čeština</option>
								<option value="sv" <?php selected( 'sv', $s['widget_language'] ); ?>>Svenska</option>
								<option value="uk" <?php selected( 'uk', $s['widget_language'] ); ?>>Українська</option>
								<option value="ru" <?php selected( 'ru', $s['widget_language'] ); ?>>Русский</option>
								<option value="he" <?php selected( 'he', $s['widget_language'] ); ?>>עברית (RTL)</option>
							</select>
						</td>
					</tr>
				</table>
			</div>

			<div class="card" style="max-width:100%;padding:16px 20px;margin-bottom:16px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Accessibility Widget', 'qora-accessibility-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="qora_a11y_pos"><?php esc_html_e( 'Button Position', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<select id="qora_a11y_pos" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_position]">
								<option value="bottom-right" <?php selected( 'bottom-right', $s['a11y_position'] ); ?>><?php esc_html_e( 'Bottom Right', 'qora-accessibility-cookie' ); ?></option>
								<option value="bottom-left" <?php selected( 'bottom-left', $s['a11y_position'] ); ?>><?php esc_html_e( 'Bottom Left', 'qora-accessibility-cookie' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_a11y_label"><?php esc_html_e( 'Trigger Label (ARIA)', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="qora_a11y_label" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_button_label]" value="<?php echo esc_attr( $s['a11y_button_label'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_a11y_stmt"><?php esc_html_e( 'Accessibility Statement URL', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="qora_a11y_stmt" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_statement_url]" value="<?php echo esc_attr( $s['a11y_statement_url'] ); ?>" placeholder="https://example.com/accessibility-statement" />
							<a class="button" style="margin-left:6px;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qora_ac_create_statement' ), 'qora_ac_create_statement' ) ); ?>">
								✨ <?php esc_html_e( 'Generate Statement Page', 'qora-accessibility-cookie' ); ?>
							</a>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Device Visibility', 'qora-accessibility-cookie' ); ?></th>
						<td>
							<label style="margin-right:16px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_show_desktop]" value="1" <?php checked( 1, $s['a11y_show_desktop'] ); ?> />
								<?php esc_html_e( 'Show on Desktop', 'qora-accessibility-cookie' ); ?>
							</label>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_show_mobile]" value="1" <?php checked( 1, $s['a11y_show_mobile'] ); ?> />
								<?php esc_html_e( 'Show on Mobile', 'qora-accessibility-cookie' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Theme WCAG Fixes', 'qora-accessibility-cookie' ); ?></th>
						<td>
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_skip_link]" value="1" <?php checked( 1, $s['a11y_skip_link'] ); ?> />
								<?php esc_html_e( 'Add Skip to Content keyboard navigation link automatically', 'qora-accessibility-cookie' ); ?>
							</label>
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_focus_outline]" value="1" <?php checked( 1, $s['a11y_focus_outline'] ); ?> />
								<?php esc_html_e( 'Enforce visible :focus-visible keyboard outline', 'qora-accessibility-cookie' ); ?>
							</label>
							<label style="display:block;margin-bottom:6px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_unlock_zoom]" value="1" <?php checked( 1, $s['a11y_unlock_zoom'] ); ?> />
								<?php esc_html_e( 'Remove user-scalable=no / zoom locks on mobile viewports', 'qora-accessibility-cookie' ); ?>
							</label>
							<label style="display:block;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[a11y_tts_enabled]" value="1" <?php checked( 1, $s['a11y_tts_enabled'] ); ?> />
								<?php esc_html_e( 'Enable Text-to-Speech Reader (local browser speech synthesis)', 'qora-accessibility-cookie' ); ?>
							</label>
						</td>
					</tr>
				</table>
			</div>

			<div class="card" style="max-width:100%;padding:16px 20px;margin-bottom:16px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Cookie Consent (GDPR)', 'qora-accessibility-cookie' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="qora_cookie_layout"><?php esc_html_e( 'Banner Layout', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<select id="qora_cookie_layout" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_layout]">
								<option value="bar" <?php selected( 'bar', $s['cookie_layout'] ); ?>><?php esc_html_e( 'Bottom Bar (Full Width)', 'qora-accessibility-cookie' ); ?></option>
								<option value="box-left" <?php selected( 'box-left', $s['cookie_layout'] ); ?>><?php esc_html_e( 'Floating Box (Bottom Left)', 'qora-accessibility-cookie' ); ?></option>
								<option value="box-right" <?php selected( 'box-right', $s['cookie_layout'] ); ?>><?php esc_html_e( 'Floating Box (Bottom Right)', 'qora-accessibility-cookie' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_cookie_title"><?php esc_html_e( 'Banner Title', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="qora_cookie_title" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_title]" value="<?php echo esc_attr( $s['cookie_title'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_cookie_desc"><?php esc_html_e( 'Banner Description', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="3" id="qora_cookie_desc" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_description]"><?php echo esc_textarea( $s['cookie_description'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Button Labels', 'qora-accessibility-cookie' ); ?></th>
						<td>
							<p><input type="text" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_accept_text]" value="<?php echo esc_attr( $s['cookie_accept_text'] ); ?>" /> <span class="description"><?php esc_html_e( 'Accept All', 'qora-accessibility-cookie' ); ?></span></p>
							<p><input type="text" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_reject_text]" value="<?php echo esc_attr( $s['cookie_reject_text'] ); ?>" /> <span class="description"><?php esc_html_e( 'Reject All', 'qora-accessibility-cookie' ); ?></span></p>
							<p><input type="text" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_customize_text]" value="<?php echo esc_attr( $s['cookie_customize_text'] ); ?>" /> <span class="description"><?php esc_html_e( 'Customize', 'qora-accessibility-cookie' ); ?></span></p>
							<p><input type="text" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_save_text]" value="<?php echo esc_attr( $s['cookie_save_text'] ); ?>" /> <span class="description"><?php esc_html_e( 'Save Preferences', 'qora-accessibility-cookie' ); ?></span></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_policy_url"><?php esc_html_e( 'Privacy / Cookie Policy URL', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="qora_policy_url" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_policy_url]" value="<?php echo esc_attr( $s['cookie_policy_url'] ); ?>" placeholder="https://example.com/privacy-policy" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Compliance Features', 'qora-accessibility-cookie' ); ?></th>
						<td>
							<label style="display:block;margin-bottom:8px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_gcm_v2]" value="1" <?php checked( 1, $s['cookie_gcm_v2'] ); ?> />
								<?php esc_html_e( 'Enable Google Consent Mode v2 (auto-updates gtag consent)', 'qora-accessibility-cookie' ); ?>
							</label>
							<label style="display:block;margin-bottom:8px;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_block_embeds]" value="1" <?php checked( 1, $s['cookie_block_embeds'] ); ?> />
								<?php esc_html_e( 'Auto-block YouTube / Vimeo embeds until Marketing consent', 'qora-accessibility-cookie' ); ?>
							</label>
							<label style="display:block;">
								<input type="checkbox" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_log_enabled]" value="1" <?php checked( 1, $s['cookie_log_enabled'] ); ?> />
								<?php esc_html_e( 'Enable Local Consent Logging (anonymized SHA-256 IP + timestamp in DB)', 'qora-accessibility-cookie' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_blocked_patterns"><?php esc_html_e( 'Auto-Block Script URLs', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<textarea class="large-text code" rows="4" id="qora_blocked_patterns" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_blocked_patterns]"><?php echo esc_textarea( $s['cookie_blocked_patterns'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One domain/URL pattern per line (e.g. googletagmanager.com, connect.facebook.net). Enqueued scripts matching these patterns are held until consent.', 'qora-accessibility-cookie' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="qora_cookie_ver"><?php esc_html_e( 'Consent Policy Version', 'qora-accessibility-cookie' ); ?></label></th>
						<td>
							<input type="text" class="small-text" id="qora_cookie_ver" name="<?php echo esc_attr( QORA_AC_OPTION ); ?>[cookie_version]" value="<?php echo esc_attr( $s['cookie_version'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Bump this version (e.g. 1.1) to re-prompt visitors after policy changes.', 'qora-accessibility-cookie' ); ?></p>
						</td>
					</tr>
				</table>
			</div>

			<?php submit_button( __( 'Save Qora Settings', 'qora-accessibility-cookie' ) ); ?>
		</form>

		<aside style="flex:0 0 300px;position:sticky;top:44px;display:flex;flex-direction:column;gap:14px;">
			<div style="padding:18px;background:#212121;color:#f5f6f8;border:1px solid #D4AF37;border-radius:10px;box-shadow:0 6px 20px rgba(0,0,0,0.12);">
				<div style="display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;background:#D4AF37;color:#212121;margin-bottom:10px;">QORA ECOSYSTEM</div>
				<h3 style="margin:0 0 8px;color:#d4af37;font-size:16px;line-height:1.3;"><?php esc_html_e( 'QoraCRM — WordPress Forms, Leads & Automations', 'qora-accessibility-cookie' ); ?></h3>
				<p style="margin:0 0 12px;color:#d1d5db;font-size:13px;line-height:1.5;"><?php esc_html_e( 'Collect leads, build visual workflows, and manage Telegram, WhatsApp, Viber & Live Chat right inside WordPress.', 'qora-accessibility-cookie' ); ?></p>
				<ul style="list-style: circle;margin:0 0 14px;padding-left:16px;color:#e5e7eb;font-size:12px;line-height:1.6;">
					<li><?php esc_html_e( 'Drag & Drop Form Builder + Stripe', 'qora-accessibility-cookie' ); ?></li>
					<li><?php esc_html_e( 'Kanban CRM & Visual Automations', 'qora-accessibility-cookie' ); ?></li>
					<li><?php esc_html_e( 'Omni-channel Live Chat Widget', 'qora-accessibility-cookie' ); ?></li>
				</ul>
				<a href="https://qoracrm.com" target="_blank" rel="noopener" class="button" style="display:block;text-align:center;background:#d4af37;border-color:#d4af37;color:#fff;font-weight:700;padding:6px 12px;"><?php esc_html_e( 'Explore QoraCRM ↗', 'qora-accessibility-cookie' ); ?></a>
			</div>

			<div style="padding:16px;background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;">
				<h4 style="margin:0 0 6px;font-size:14px;">☕ <?php esc_html_e( 'Like that all Pro features are Free?', 'qora-accessibility-cookie' ); ?></h4>
				<p style="margin:0 0 12px;color:#4b5563;font-size:12px;line-height:1.5;"><?php esc_html_e( 'Qora Accessibility & Cookie includes local scanning, consent logs, dyslexia support & 14+ languages with zero subscriptions.', 'qora-accessibility-cookie' ); ?></p>
				<a href="<?php echo esc_url( QORA_AC_DONATE_URL ); ?>" target="_blank" rel="noopener" class="button" style="display:block;text-align:center;background:#d4af37;border-color:#b89528;color:#ffffff;font-weight:700;"><?php esc_html_e( 'Donate to Support Qora ❤️', 'qora-accessibility-cookie' ); ?></a>
			</div>
		</aside>
		</div>
		<?php
	}

	private function render_logs_tab() {
		global $wpdb;
		$table = $wpdb->prefix . 'qora_consent_logs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read custom plugin consent logs table.
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read custom plugin consent logs table.
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 50', $table ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read custom plugin consent logs table.
		$all_cats = $wpdb->get_col( $wpdb->prepare( 'SELECT categories FROM %i', $table ) );
		$accept_all = 0;
		$reject_all = 0;
		$custom     = 0;
		foreach ( $all_cats as $json ) {
			$c = json_decode( $json, true );
			if ( ! is_array( $c ) ) {
				continue;
			}
			if ( in_array( 'analytics', $c, true ) && in_array( 'marketing', $c, true ) ) {
				$accept_all++;
			} elseif ( count( $c ) <= 1 ) {
				$reject_all++;
			} else {
				$custom++;
			}
		}
		$accept_pct = $total > 0 ? round( ( $accept_all / $total ) * 100 ) : 0;
		$reject_pct = $total > 0 ? round( ( $reject_all / $total ) * 100 ) : 0;
		$custom_pct = $total > 0 ? round( ( $custom / $total ) * 100 ) : 0;
		?>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px;">
			<div class="card" style="margin:0;padding:14px 16px;">
				<div style="font-size:12px;color:#64748b;"><?php esc_html_e( 'Total Consents', 'qora-accessibility-cookie' ); ?></div>
				<div style="font-size:24px;font-weight:700;"><?php echo esc_html( number_format_i18n( $total ) ); ?></div>
			</div>
			<div class="card" style="margin:0;padding:14px 16px;">
				<div style="font-size:12px;color:#64748b;"><?php esc_html_e( 'Accept All', 'qora-accessibility-cookie' ); ?></div>
				<div style="font-size:24px;font-weight:700;color:#10b981;"><?php echo esc_html( $accept_pct ); ?>% <span style="font-size:13px;color:#64748b;font-weight:400;">(<?php echo esc_html( $accept_all ); ?>)</span></div>
			</div>
			<div class="card" style="margin:0;padding:14px 16px;">
				<div style="font-size:12px;color:#64748b;"><?php esc_html_e( 'Reject All', 'qora-accessibility-cookie' ); ?></div>
				<div style="font-size:24px;font-weight:700;color:#ef4444;"><?php echo esc_html( $reject_pct ); ?>% <span style="font-size:13px;color:#64748b;font-weight:400;">(<?php echo esc_html( $reject_all ); ?>)</span></div>
			</div>
			<div class="card" style="margin:0;padding:14px 16px;">
				<div style="font-size:12px;color:#64748b;"><?php esc_html_e( 'Custom Preferences', 'qora-accessibility-cookie' ); ?></div>
				<div style="font-size:24px;font-weight:700;color:#d4af37;"><?php echo esc_html( $custom_pct ); ?>% <span style="font-size:13px;color:#64748b;font-weight:400;">(<?php echo esc_html( $custom ); ?>)</span></div>
			</div>
		</div>

		<div class="card" style="max-width:100%;padding:16px 20px;">
			<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
				<div>
					<h2 style="margin:0;"><?php esc_html_e( 'Local Consent Logs', 'qora-accessibility-cookie' ); ?> (<?php echo esc_html( number_format_i18n( $total ) ); ?>)</h2>
					<p class="description" style="margin:4px 0 0;"><?php esc_html_e( 'Stored 100% locally with anonymized SHA-256 IP hashes.', 'qora-accessibility-cookie' ); ?> (<code><?php echo esc_html( $table ); ?></code>)</p>
				</div>
				<div style="display:flex;gap:8px;">
					<a class="button" style="background:#d4af37;border-color:#b89528;color:#ffffff;font-weight:700;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qora_ac_export_logs' ), 'qora_ac_export_logs' ) ); ?>">
						<?php esc_html_e( 'Export CSV', 'qora-accessibility-cookie' ); ?>
					</a>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=qora_ac_clear_logs' ), 'qora_ac_clear_logs' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Clear all consent logs?', 'qora-accessibility-cookie' ) ); ?>');">
						<?php esc_html_e( 'Clear Logs', 'qora-accessibility-cookie' ); ?>
					</a>
				</div>
			</div>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>ID</th>
						<th><?php esc_html_e( 'Consent ID', 'qora-accessibility-cookie' ); ?></th>
						<th><?php esc_html_e( 'Categories', 'qora-accessibility-cookie' ); ?></th>
						<th><?php esc_html_e( 'Version', 'qora-accessibility-cookie' ); ?></th>
						<th><?php esc_html_e( 'Page URL', 'qora-accessibility-cookie' ); ?></th>
						<th><?php esc_html_e( 'Timestamp (UTC)', 'qora-accessibility-cookie' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'No consent events logged yet.', 'qora-accessibility-cookie' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $r ) : ?>
							<tr>
								<td><?php echo esc_html( $r->id ); ?></td>
								<td><code><?php echo esc_html( $r->consent_id ); ?></code></td>
								<td><?php echo esc_html( $r->categories ); ?></td>
								<td><?php echo esc_html( $r->consent_version ); ?></td>
								<td><?php echo esc_html( $r->page_url ); ?></td>
								<td><?php echo esc_html( $r->created_at ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private function render_scanner_tab() {
		$home_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$scan_url  = home_url( '/' );
		$ran       = isset( $_GET['run_scan'], $_GET['_wpnonce'] )
			&& '1' === sanitize_text_field( wp_unslash( $_GET['run_scan'] ) )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'qora_ac_run_scan' );

		if ( $ran && ! empty( $_GET['scan_url'] ) ) {
			$candidate = esc_url_raw( wp_unslash( $_GET['scan_url'] ) );
			if ( wp_http_validate_url( $candidate ) && wp_parse_url( $candidate, PHP_URL_HOST ) === $home_host ) {
				$scan_url = $candidate;
			}
		}

		$pages    = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => 30 ) );
		$results  = null;
		$err      = '';

		if ( $ran ) {
			$resp = wp_remote_get( $scan_url, array( 'timeout' => 10, 'sslverify' => false ) );
			if ( is_wp_error( $resp ) ) {
				$err = $resp->get_error_message();
			} else {
				$html = wp_remote_retrieve_body( $resp );
				$trackers = array();
				$checks = array(
					'Google Tag Manager / Analytics' => '/googletagmanager\.com|google-analytics\.com|gtag\(/i',
					'Meta (Facebook) Pixel'          => '/connect\.facebook\.net|fbq\(/i',
					'Microsoft Clarity'              => '/clarity\.ms/i',
					'YouTube Embed'                  => '/youtube\.com\/embed|youtube-nocookie\.com/i',
					'Vimeo Embed'                    => '/player\.vimeo\.com/i',
					'Google Maps'                    => '/maps\.googleapis\.com|google\.com\/maps\/embed/i',
				);
				foreach ( $checks as $label => $regex ) {
					if ( preg_match( $regex, $html ) ) {
						$trackers[] = $label;
					}
				}
				preg_match_all( '/<img\b[^>]*>/i', $html, $imgs );
				$missing_alt = 0;
				foreach ( $imgs[0] as $img ) {
					if ( ! preg_match( '/\balt\s*=\s*["\'][^"\']+["\']/i', $img ) ) {
						$missing_alt++;
					}
				}
				preg_match_all( '/<a\b[^>]*>\s*<\/a>/i', $html, $empty_links );
				preg_match_all( '/<input\b(?![^>]*type=["\'](?:hidden|submit|button)["\'])(?![^>]*aria-label)[^>]*>/i', $html, $inputs );
				preg_match_all( '/<h1\b/i', $html, $h1s );
				$has_lang = (bool) preg_match( '/<html[^>]*\blang\s*=/i', $html );

				$results = array(
					'trackers'    => $trackers,
					'total_imgs'  => count( $imgs[0] ),
					'missing_alt' => $missing_alt,
					'empty_links' => count( $empty_links[0] ),
					'raw_inputs'  => count( $inputs[0] ),
					'h1_count'    => count( $h1s[0] ),
					'has_lang'    => $has_lang,
				);
			}
		}
		?>
		<div class="card" style="max-width:860px;padding:18px 20px;">
			<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
				<div>
					<h2 style="margin:0;"><?php esc_html_e( 'Local Site Scanner (Cookie & WCAG)', 'qora-accessibility-cookie' ); ?></h2>
					<p class="description" style="margin:4px 0 0;"><?php esc_html_e( 'Scans any page on your site locally — zero cloud limits.', 'qora-accessibility-cookie' ); ?></p>
				</div>
			</div>

			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:16px;">
				<input type="hidden" name="page" value="qora-compliance" />
				<input type="hidden" name="tab" value="scanner" />
				<input type="hidden" name="run_scan" value="1" />
				<?php wp_nonce_field( 'qora_ac_run_scan', '_wpnonce', false ); ?>
				<select name="scan_url" style="min-width:260px;">
					<option value="<?php echo esc_attr( home_url( '/' ) ); ?>" <?php selected( home_url( '/' ), $scan_url ); ?>>🏠 Homepage (<?php echo esc_html( home_url( '/' ) ); ?>)</option>
					<?php foreach ( $pages as $p ) : ?>
						<?php $p_url = get_permalink( $p->ID ); ?>
						<option value="<?php echo esc_attr( $p_url ); ?>" <?php selected( $p_url, $scan_url ); ?>><?php echo esc_html( $p->post_title ); ?> (<?php echo esc_html( $p->post_type ); ?>)</option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="button" style="background:#d4af37;border-color:#b89528;color:#ffffff;font-weight:700;">
					🔍 <?php esc_html_e( 'Run Local Scan Now', 'qora-accessibility-cookie' ); ?>
				</button>
			</form>

			<?php if ( $err ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $err ); ?></p></div>
			<?php elseif ( is_array( $results ) ) : ?>
				<p class="description"><?php esc_html_e( 'Scanned URL:', 'qora-accessibility-cookie' ); ?> <code><?php echo esc_html( $scan_url ); ?></code></p>
				<h3><?php esc_html_e( '1. Detected External Trackers & Embeds', 'qora-accessibility-cookie' ); ?></h3>
				<?php if ( empty( $results['trackers'] ) ) : ?>
					<p style="color:#10b981;font-weight:600;">✅ <?php esc_html_e( 'No unblocked third-party trackers detected on this page.', 'qora-accessibility-cookie' ); ?></p>
				<?php else : ?>
					<ul>
						<?php foreach ( $results['trackers'] as $t ) : ?>
							<li>⚠️ <strong><?php echo esc_html( $t ); ?></strong> — <?php esc_html_e( 'Make sure it is listed in Auto-Block Script URLs or Embed Blocker.', 'qora-accessibility-cookie' ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<h3><?php esc_html_e( '2. WCAG Accessibility Audit', 'qora-accessibility-cookie' ); ?></h3>
				<table class="widefat striped" style="margin-top:8px;">
					<tbody>
						<tr>
							<td><strong><?php esc_html_e( 'HTML lang attribute', 'qora-accessibility-cookie' ); ?></strong></td>
							<td><?php echo $results['has_lang'] ? '✅ ' . esc_html__( 'Present', 'qora-accessibility-cookie' ) : '❌ ' . esc_html__( 'Missing', 'qora-accessibility-cookie' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( '<h1> headings count', 'qora-accessibility-cookie' ); ?></strong></td>
							<td><?php echo esc_html( $results['h1_count'] ); ?> <?php echo 1 === $results['h1_count'] ? '✅ ' . esc_html__( 'Optimal (1)', 'qora-accessibility-cookie' ) : '⚠️ ' . esc_html__( 'Recommended: 1 per page', 'qora-accessibility-cookie' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Images missing alt text', 'qora-accessibility-cookie' ); ?></strong></td>
							<td><?php echo esc_html( $results['missing_alt'] ); ?> / <?php echo esc_html( $results['total_imgs'] ); ?> <?php echo 0 === $results['missing_alt'] ? '✅ ' . esc_html__( 'All good', 'qora-accessibility-cookie' ) : '⚠️ ' . esc_html__( 'Add alt text in Media Library', 'qora-accessibility-cookie' ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Empty links (<a></a>)', 'qora-accessibility-cookie' ); ?></strong></td>
							<td><?php echo esc_html( $results['empty_links'] ); ?> <?php echo 0 === $results['empty_links'] ? '✅ ' . esc_html__( 'None', 'qora-accessibility-cookie' ) : '⚠️ ' . esc_html__( 'Add text or aria-label', 'qora-accessibility-cookie' ); ?></td>
						</tr>
					</tbody>
				</table>
			<?php else : ?>
				<p><?php esc_html_e( 'Select a page above and click Run Local Scan Now to inspect it for third-party scripts, embeds, and WCAG issues.', 'qora-accessibility-cookie' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_guide_tab() {
		?>
		<div class="card" style="max-width:860px;padding:16px 20px;">
			<h2><?php esc_html_e( 'How to Block Scripts Until Consent', 'qora-accessibility-cookie' ); ?></h2>
			<p><?php esc_html_e( 'Add type="text/plain" and data-qora-category="analytics" (or marketing) to any tracking script. Qora automatically activates it as soon as the visitor consents:', 'qora-accessibility-cookie' ); ?></p>
			<pre class="qora-copyable" data-copy='&lt;script type="text/plain" data-qora-category="analytics" src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXX"&gt;&lt;/script&gt;' title="<?php esc_attr_e( 'Click to copy', 'qora-accessibility-cookie' ); ?>" style="background:#f6f7f7;padding:12px;border-radius:6px;overflow-x:auto;cursor:pointer;border:1px dashed #cbd5e1;">&lt;script type="text/plain" data-qora-category="analytics" src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXX"&gt;&lt;/script&gt;</pre>

			<h3><?php esc_html_e( 'Available Shortcodes', 'qora-accessibility-cookie' ); ?> <span class="description" style="font-weight:400;font-size:12px;">(<?php esc_html_e( 'Click any shortcode to copy', 'qora-accessibility-cookie' ); ?>)</span></h3>
			<ul style='display:flex;gap:15px;flex-direction:column'>
				<li><code class="qora-copyable" data-copy="[qora_cookie_settings]" title="<?php esc_attr_e( 'Click to copy', 'qora-accessibility-cookie' ); ?>" style="cursor:pointer;padding:3px 7px;border:1px solid #d4af37;border-radius:4px;background:#212121;color:#d4af37;">[qora_cookie_settings]</code> — <?php esc_html_e( 'Renders a button allowing visitors to reopen cookie preferences anytime (recommended in your footer).', 'qora-accessibility-cookie' ); ?></li>
				<li><code class="qora-copyable" data-copy="[qora_cookie_list]" title="<?php esc_attr_e( 'Click to copy', 'qora-accessibility-cookie' ); ?>" style="cursor:pointer;padding:3px 7px;border:1px solid #d4af37;border-radius:4px;background:#212121;color:#d4af37;">[qora_cookie_list]</code> — <?php esc_html_e( 'Displays a summary table of cookie categories and blocked service patterns.', 'qora-accessibility-cookie' ); ?></li>
				<li><code class="qora-copyable" data-copy="[qora_accessibility_button]" title="<?php esc_attr_e( 'Click to copy', 'qora-accessibility-cookie' ); ?>" style="cursor:pointer;padding:3px 7px;border:1px solid #d4af37;border-radius:4px;background:#212121;color:#d4af37;">[qora_accessibility_button]</code> — <?php esc_html_e( 'Renders an inline button to open the Qora Accessibility Widget.', 'qora-accessibility-cookie' ); ?></li>
			</ul>
		</div>
		<?php
	}
}
