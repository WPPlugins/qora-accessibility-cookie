<?php
/**
 * Plugin Name:       Qora Accessibility & Cookie – Usability Widget, Site Scanner, GDPR Consent
 * Plugin URI:        https://qoracrm.com/qora-accessibility-cookie/
 * Description:       100% local, zero-SaaS WCAG/EAA Accessibility Widget & GDPR Cookie Consent with local consent logging and script blocking.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            IceDesign
 * Author URI:        https://profiles.wordpress.org/icedesign/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       qora-accessibility-cookie
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QORA_AC_VERSION', '1.0.0' );
define( 'QORA_AC_PATH', plugin_dir_path( __FILE__ ) );
define( 'QORA_AC_URL', plugin_dir_url( __FILE__ ) );
define( 'QORA_AC_OPTION', 'qora_ac_settings' );
define( 'QORA_AC_BASENAME', plugin_basename( __FILE__ ) );
define( 'QORA_AC_DONATE_URL', 'https://qoracrm.com/donate?plugin=qora-accessibility-cookie' );

require_once QORA_AC_PATH . 'includes/class-qora-settings.php';
require_once QORA_AC_PATH . 'includes/class-qora-frontend.php';

/**
 * Default plugin settings.
 */
function qora_ac_default_settings() {
	return array(
		// General
		'a11y_enabled'           => 1,
		'cookie_enabled'         => 1,
		'accent_color'           => '#2563eb',
		'dark_color'             => '#212121',
		'theme_mode'             => 'auto', // auto | light | dark
		'widget_language'        => 'auto', // auto | en | uk | ru | he | de | es

		// Accessibility
		'a11y_position'          => 'bottom-right', // bottom-right | bottom-left
		'a11y_button_label'      => 'Accessibility',
		'a11y_statement_url'     => '',
		'a11y_show_desktop'      => 1,
		'a11y_show_mobile'       => 1,
		'a11y_skip_link'         => 1,
		'a11y_focus_outline'     => 1,
		'a11y_unlock_zoom'       => 1,
		'a11y_tts_enabled'       => 1,

		// Cookie Consent
		'cookie_layout'          => 'bar', // bar | box-left | box-right
		'cookie_title'           => 'We value your privacy',
		'cookie_description'     => 'We use cookies to enhance your browsing experience, analyze site traffic, and serve relevant content. You can accept all, reject non-essential cookies, or customize your preferences.',
		'cookie_accept_text'     => 'Accept All',
		'cookie_reject_text'     => 'Reject All',
		'cookie_customize_text'  => 'Customize',
		'cookie_save_text'       => 'Save Preferences',
		'cookie_policy_url'      => '',
		'cookie_gcm_v2'          => 1,
		'cookie_block_embeds'    => 1,
		'cookie_blocked_patterns'=> "googletagmanager.com\ngoogle-analytics.com\nconnect.facebook.net\nclarity.ms",
		'cookie_log_enabled'     => 1,
		'cookie_version'         => '1.0',
	);
}

/**
 * Get merged settings.
 */
function qora_ac_get_settings() {
	$saved = get_option( QORA_AC_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, qora_ac_default_settings() );
}

/**
 * Create local consent logs table on activation.
 */
function qora_ac_activate() {
	global $wpdb;
	$table_name      = $wpdb->prefix . 'qora_consent_logs';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		consent_id varchar(64) NOT NULL,
		ip_hash varchar(64) NOT NULL DEFAULT '',
		categories text NOT NULL,
		consent_version varchar(20) NOT NULL DEFAULT '1.0',
		page_url text NOT NULL,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY consent_id (consent_id),
		KEY created_at (created_at)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	if ( false === get_option( QORA_AC_OPTION ) ) {
		add_option( QORA_AC_OPTION, qora_ac_default_settings() );
	}
}
register_activation_hook( __FILE__, 'qora_ac_activate' );

/**
 * Register REST API endpoint to store anonymized local consent logs.
 */
add_action( 'rest_api_init', function () {
	register_rest_route( 'qora-ac/v1', '/consent', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'qora_ac_handle_consent_log',
	) );
} );

/**
 * Store consent event in local DB.
 */
function qora_ac_handle_consent_log( WP_REST_Request $request ) {
	$settings = qora_ac_get_settings();
	if ( empty( $settings['cookie_log_enabled'] ) ) {
		return rest_ensure_response( array( 'logged' => false ) );
	}

	$params         = $request->get_json_params();
	$raw_consent_id = isset( $params['consent_id'] ) ? sanitize_text_field( $params['consent_id'] ) : '';
	$consent_id     = preg_replace( '/[^a-zA-Z0-9_-]/', '', $raw_consent_id );
	if ( '' === $consent_id ) {
		$consent_id = wp_generate_uuid4();
	}
	$cats       = isset( $params['categories'] ) && is_array( $params['categories'] )
		? array_map( 'sanitize_text_field', $params['categories'] )
		: array( 'necessary' );
	$page_url   = isset( $params['page_url'] ) ? esc_url_raw( $params['page_url'] ) : '';

	$ip_raw  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip_hash = $ip_raw ? hash( 'sha256', $ip_raw . wp_salt( 'auth' ) ) : '';

	global $wpdb;
	$table_name = $wpdb->prefix . 'qora_consent_logs';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Insert into custom plugin consent logs table.
	$wpdb->insert(
		$table_name,
		array(
			'consent_id'      => substr( $consent_id, 0, 64 ),
			'ip_hash'         => $ip_hash,
			'categories'      => wp_json_encode( array_values( array_unique( $cats ) ) ),
			'consent_version' => sanitize_text_field( $settings['cookie_version'] ),
			'page_url'        => substr( $page_url, 0, 500 ),
			'created_at'      => current_time( 'mysql', true ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s' )
	);

	return rest_ensure_response( array(
		'logged'     => true,
		'consent_id' => $consent_id,
	) );
}

// Initialize Admin & Frontend.
new Qora_AC_Settings();
new Qora_AC_Frontend();
