
<?php

namespace Nemeton\CatalogImporter;

use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Admin_Page {

    private const CAPABILITY = 'manage_options';
    private const PAGE_SLUG = 'nwp-catalog-importer';
    private const NONCE_ACTION = 'nwp_ci_run_import';
    private const NONCE_FIELD = 'nwp_ci_nonce';

    private ?string $page_hook = null;

    public function __construct(
        private readonly Import_Manager $manager
    ) {}

    
    public function register(): void {

        add_action( 'admin_menu', [ $this, 'add_menu' ] );

        add_action(
            'admin_enqueue_scripts',
            [ $this, 'enqueue_assets' ]
        );
    }

    public function add_menu(): void {

        $hook = add_submenu_page(
            'woocommerce',
            'Catalog Importer',
            'Catalog Importer',
            self::CAPABILITY,
            self::PAGE_SLUG,
            [ $this, 'render' ]
        );

        $this->page_hook = is_string( $hook ) ? $hook : null;
    }

    public function enqueue_assets( string $hook_suffix ): void {

        if ( $this->page_hook !== $hook_suffix ) {
            return;
        }

        wp_enqueue_style(
            'nwp-ci-admin',
            NWP_CI_URL . 'assets/css/admin.css',
            [],
            NWP_CI_VERSION
        );

        wp_enqueue_script(
            'nwp-ci-admin',
            NWP_CI_URL . 'assets/js/admin.js',
            [],
            NWP_CI_VERSION,
            true
        );
    }


    public function render(): void {

        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_die( 'Access denied.', '', [ 'response' => 403 ] );
        }

        $report = null;
        $error = '';

        if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {

            check_admin_referer(
                self::NONCE_ACTION,
                self::NONCE_FIELD
            );

            try {
                $report = $this->handle_upload();
            } catch ( RuntimeException $e ) {
                $error = $e->getMessage();
            }
        }
        ?>

        <div class="wrap nwp-ci">
            <h1>WooCommerce Catalog Importer</h1>

            <p>Upload a CSV file to validate or import products.</p>
            <p>Maximum file size: 2 MiB. Maximum records: 500.</p>

            <form
                id="nwp-ci-form"
                class="nwp-ci-form"
                method="post"
                enctype="multipart/form-data"
            >

                <?php wp_nonce_field(
                    self::NONCE_ACTION,
                    self::NONCE_FIELD
                ); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">
                            <label for="nwp-ci-file">CSV file</label>
                        </th>
                        <td>
                            <input
                                type="file"
                                id="nwp-ci-file"
                                name="catalog_file"
                                accept=".csv"
                                aria-describedby="nwp-ci-file-status"
                                required
                            >

                            <p
                                id="nwp-ci-file-status"
                                class="description"
                                aria-live="polite"
                            >
                                Maximum file size: 2 MiB.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="nwp-ci-mode">Import mode</label>
                        </th>
                        <td>
                            <select id="nwp-ci-mode" name="import_mode">
                                <option value="preview">
                                    Preview (Dry Run)
                                </option>
                                <option value="import">
                                    Import products
                                </option>
                            </select>

                            <p
                                id="nwp-ci-mode-hint"
                                class="description"
                                aria-live="polite"
                            >
                                Preview validates products without saving.
                                Import mode writes changes to the database.
                                New products are created as drafts.
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button( 'Process CSV' ); ?>
                <p
                    id="nwp-ci-submit-status"
                    class="description"
                    role="status"
                ></p>

            </form>

            <?php if ( '' !== $error ) : ?>
                <div class="notice notice-error">
                    <p><?php echo esc_html( $error ); ?></p>
                </div>
            <?php endif; ?>

            <?php if ( null !== $report ) : ?>
                <?php $this->render_report( $report ); ?>
            <?php endif; ?>

        </div>

        <?php
    }

    private function handle_upload(): Import_Report {

        $mode = $_POST['import_mode'] ?? 'preview';

        if (
            ! is_string( $mode ) ||
            ! in_array( $mode, [ 'preview', 'import' ], true )
        ) {
            throw new RuntimeException( 'Invalid import mode.' );
        }

        $file = $_FILES['catalog_file'] ?? null;

        if (
            ! is_array( $file ) ||
            UPLOAD_ERR_OK !== ( $file['error'] ?? null ) ||
            ! is_string( $file['name'] ?? null ) ||
            ! is_string( $file['tmp_name'] ?? null ) ||
            ! is_uploaded_file( $file['tmp_name'] )
        ) {
            throw new RuntimeException( 'CSV upload failed.' );
        }

        if (
            'csv' !== strtolower(
                pathinfo( $file['name'], PATHINFO_EXTENSION )
            )
        ) {
            throw new RuntimeException(
                'Only CSV files are accepted.'
            );
        }

        return $this->manager->run(
            $file['tmp_name'],
            'preview' === $mode
        );
    }

    private function render_report( Import_Report $report ): void {

        $summary = $report->get_summary();
        $preview = $report->is_dry_run();

        ?>

        <h2>Import Report</h2>

        <p>
            <strong>Mode:</strong>
            <?php echo esc_html( $preview ? 'Preview' : 'Import' ); ?>
        </p>

        <ul class="nwp-ci-summary">
            <li>
                Processed:
                <?php echo esc_html( (string) $summary['total'] ); ?>
            </li>
            <li>
                <?php echo esc_html( $preview ? 'To create' : 'Created' ); ?>:
                <?php echo esc_html( (string) $summary['create'] ); ?>
            </li>
            <li>
                <?php echo esc_html( $preview ? 'To update' : 'Updated' ); ?>:
                <?php echo esc_html( (string) $summary['update'] ); ?>
            </li>
            <li>
                Record errors:
                <?php echo esc_html( (string) $summary['error'] ); ?>
            </li>
        </ul>

        <?php foreach ( $report->get_fatal_errors() as $message ) : ?>
            <div class="notice notice-error">
                <p><?php echo esc_html( $message ); ?></p>
            </div>
        <?php endforeach; ?>

        <div class="nwp-ci-table-wrap">
        <table class="widefat striped">
            <thead>
                <tr>
                    <th scope="col">Record</th>
                    <th scope="col">SKU</th>
                    <th scope="col">Action</th>
                    <th scope="col">Product ID</th>
                    <th scope="col">Message</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ( $report->get_entries() as $entry ) : ?>
                    <tr>
                        <td>
                            <?php echo esc_html( (string) $entry['record'] ); ?>
                        </td>
                        <td>
                            <?php echo esc_html( $entry['sku'] ); ?>
                        </td>
                        <td>
                            <?php echo esc_html( $entry['action'] ); ?>
                        </td>
                        <td>
                            <?php echo esc_html(
                                (string) ( $entry['product_id'] ?? '—' )
                            ); ?>
                        </td>
                        <td>
                            <?php echo esc_html( $entry['message'] ); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <?php
    }
}
