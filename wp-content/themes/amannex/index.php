<?php
/**
 * Headless WordPress Theme Index
 *
 * Silence is golden. This theme serves as a headless CMS backend for the AmanneX Portfolio.
 * All frontend rendering is handled by the Vite/React frontend.
 *
 * @package AmanneX
 */

// If accessed directly in a browser, redirect to the frontend or admin
if ( ! is_admin() ) {
    header( 'Location: ' . ( defined( 'WP_HOME' ) ? WP_HOME : home_url( '/wp-admin/' ) ) );
    exit;
}
