<?php
/**
 * Plugin Name:       Go Wave Glossary
 * Description:       Glossary entries with automatic links and tooltips in your content, plus an A–Z index with instant search. Imports from CM Tooltip Glossary.
 * Version:           0.3.2
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Go Wave S.r.l.
 * Text Domain:       glossary-gowave
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'GW_GLOSSARY_VERSION', '0.3.2' );
define( 'GW_GLOSSARY_FILE', __FILE__ );
define( 'GW_GLOSSARY_DIR', plugin_dir_path( __FILE__ ) );
define( 'GW_GLOSSARY_URL', plugin_dir_url( __FILE__ ) );

// Freemius integration snippet: Freemius reads (and on deploy adjusts) this exact
// call in the main plugin file. Keep the init call and its literal array here.
// The product ID and public key are public: they ship inside every copy of the plugin.
if ( ! function_exists( 'gw_glossary_fs' ) ) {
	function gw_glossary_fs() {
		global $gw_glossary_fs;
		if ( ! isset( $gw_glossary_fs ) ) {
			// The WordPress.org free build ships without the Freemius SDK.
			if ( ! is_file( dirname( __FILE__ ) . '/freemius/start.php' ) ) {
				return null;
			}
			require_once dirname( __FILE__ ) . '/freemius/start.php';
			require_once GW_GLOSSARY_DIR . 'includes/class-names.php';
			$menu_slug = 'edit.php?post_type=' . GW_Glossary_Names::post_type();

			$gw_glossary_fs = fs_dynamic_init( array(
				'id'                  => '48779',
				'slug'                => 'glossary-gowave',
				'premium_slug'        => 'glossary-gowave-premium',
				'type'                => 'plugin',
				'public_key'          => 'pk_eafac5e0aade4a3b87dca7b972802',
				'is_premium'          => false,
				'premium_suffix'      => 'Pro',
				'has_premium_version' => true,
				'has_addons'          => false,
				'has_paid_plans'      => true,
				'is_org_compliant'    => true,
				'trial'               => array(
					'days'               => 14,
					'is_require_payment' => true,
				),
				'menu'                => array(
					'slug'    => $menu_slug,
					'support' => false,
				),
			) );
		}
		return $gw_glossary_fs;
	}
}

require_once GW_GLOSSARY_DIR . 'includes/freemius.php';

/**
 * Whether CM Tooltip Glossary is running. The two plugins register the same
 * content type, so Go Wave Glossary stays idle while CM is active.
 */
function gw_glossary_cm_active(): bool {
	if ( class_exists( 'CMTT_Pro' ) || defined( 'CMTT_VERSION' ) ) {
		return true;
	}
	$active = (array) get_option( 'active_plugins', array() );
	return in_array( 'TooltipProEcommerce/glossary.php', $active, true );
}

function gw_glossary_boot(): void {
	if ( gw_glossary_cm_active() ) {
		add_action(
			'admin_notices',
			static function () {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Deactivate CM Tooltip Glossary to use Go Wave Glossary.', 'glossary-gowave' ) . '</p></div>';
			}
		);
		return;
	}
	foreach ( glob( GW_GLOSSARY_DIR . 'includes/class-*.php' ) as $file ) {
		require_once $file;
	}
	add_action( 'init', array( 'GW_Glossary_Content_Types', 'register' ), 5 );
	GW_Glossary_Dictionary::register_hooks();
	GW_Glossary_Autolink::register_hooks();
	GW_Glossary_Shortcodes::register_hooks();
	GW_Glossary_Block::register_hooks();
	GW_Glossary_Settings::register_hooks();
	GW_Glossary_Shortcodes_Screen::register_hooks();
	GW_Glossary_Onboarding::register_hooks();
	GW_Glossary_Migration_Screen::register_hooks();
	GW_Glossary_Free_Fallbacks::register_hooks();
	// Decided here, after mu-plugins and plugins have added their filters. The free build has no pro folder.
	if ( is_dir( GW_GLOSSARY_DIR . 'includes/pro' ) && gw_glossary_is_pro() ) {
		foreach ( glob( GW_GLOSSARY_DIR . 'includes/pro/*.php' ) as $file ) {
			require_once $file;
		}
		do_action( 'gw_glossary_pro_loaded' );
	}
	do_action( 'gw_glossary_loaded' );
}
add_action( 'plugins_loaded', 'gw_glossary_boot', 20 );
if ( ! gw_glossary_cm_active() ) {
	gw_glossary_fs(); // Freemius must start while the plugin file loads.
	do_action( 'gw_glossary_fs_loaded' );
}

register_activation_hook(
	__FILE__,
	static function () {
		if ( gw_glossary_cm_active() ) {
			return;
		}
		// All classes, so the content type is registered with the saved addresses (settings) before rules are flushed.
		foreach ( glob( GW_GLOSSARY_DIR . 'includes/class-*.php' ) as $file ) {
			require_once $file;
		}
		GW_Glossary_Content_Types::activate();
		GW_Glossary_Onboarding::activate();
	}
);
