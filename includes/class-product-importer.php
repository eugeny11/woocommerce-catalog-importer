
<?php
/**
 * Plugin Name: Nemeton Catalog Importer for WooCommerce
 * Description: CSV-based product import, validation, duplicate detection and import reporting.
 * Version: 0.1.0
 * Author: Eugeny Iakovlev
 * Author URI: https://nemeton-webportals.co.rs/
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * Text Domain: nemeton-catalog-importer
 */

namespace Nemeton\CatalogImporter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'NWP_CI_VERSION', '0.1.0' );
define( 'NWP_CI_PATH', plugin_dir_path( __FILE__ ) );
define( 'NWP_CI_URL', plugin_dir_url( __FILE__ ) );

add_action(
    'plugins_loaded',
    __NAMESPACE__ . '\\bootstrap',
    20
);

/**
 * Initialize plugin dependencies and register the admin interface.
 */
function bootstrap(): void {

    if ( ! is_admin() ) {
        return;
    }

    if (
        version_compare( PHP_VERSION, '8.2', '<' ) ||
        ! class_exists( 'WooCommerce' )
    ) {
        add_action(
            'admin_notices',
            __NAMESPACE__ . '\\dependency_notice'
        );

        return;
    }

    require_once NWP_CI_PATH . 'includes/class-csv-parser.php';
    require_once NWP_CI_PATH . 'includes/class-product-validator.php';
    require_once NWP_CI_PATH . 'includes/class-product-importer.php';
    require_once NWP_CI_PATH . 'includes/class-import-report.php';
    require_once NWP_CI_PATH . 'includes/class-import-manager.php';
    require_once NWP_CI_PATH . 'admin/class-admin-page.php';

    $manager = new Import_Manager(
        new Csv_Parser(),
        new Product_Validator(),
        new Product_Importer()
    );

    $admin_page = new Admin_Page( $manager );

    $admin_page->register();
}

/**
 * Display a notice when plugin requirements are not met.
 */
function dependency_notice(): void {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    echo '<div class="notice notice-error"><p>';

    echo esc_html(
        'Nemeton Catalog Importer requires PHP 8.2 or later '
        . 'and an active WooCommerce plugin.'
    );

    echo '</p></div>';
}
