<?php
defined( 'ABSPATH' ) || exit;

// gw_glossary_fs(), the Freemius integration snippet, lives in glossary-gowave.php.

/** Pro code runs when Freemius allows premium code; the filter lets Local development force either side. */
function gw_glossary_is_pro(): bool {
	$fs  = gw_glossary_fs();
	$pro = $fs && $fs->can_use_premium_code();
	return (bool) apply_filters( 'gw_glossary_is_pro', $pro );
}

/** Upgrade page from Freemius; without the SDK (WordPress.org free build) the Freemius checkout of the Pro plan. */
function gw_glossary_upgrade_url(): string {
	$fs  = gw_glossary_fs();
	$url = $fs ? (string) $fs->get_upgrade_url() : 'https://checkout.freemius.com/plugin/48779/plan/86151/';
	return (string) apply_filters( 'gw_glossary_upgrade_url', $url );
}
