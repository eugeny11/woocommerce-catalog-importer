<?php
/**
 * Plugin Name: Nemeton Catalog Importer for WooCommerce
 * Description: CSV-based product import, validation,
 *              duplicate detection and import reporting.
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