<?php
/**
 * Uninstall Nested Blog Posts.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wwhry_nbp_enabled' );
delete_option( 'wwhry_nbp_needs_flush' );
delete_option( 'wwhry_nbp_admin_tree' );
delete_option( 'wwhry_nbp_redirect_short' );
delete_option( 'wwhry_nbp_breadcrumb_schema' );
