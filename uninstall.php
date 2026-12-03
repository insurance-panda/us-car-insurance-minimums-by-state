<?php
/**
 * Remove the plugin's one option on uninstall.
 *
 * @package USCIM
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'uscim_show_credit' );
