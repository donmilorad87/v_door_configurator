<?php
/**
 * Uninstall handler. Clears the plugin's settings on uninstall.
 *
 * @package Visifib\Door_Configurator
 */

\defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

\delete_option( 'visifib_door_configurator_settings' );
