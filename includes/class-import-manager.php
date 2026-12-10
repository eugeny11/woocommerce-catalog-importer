
<?php

namespace Nemeton\CatalogImporter;

use Exception;
use RuntimeException;

final class Import_Manager {

    private const MAX_FILE_SIZE = 2 * 1024 * 1024;
    private const MAX_RECORDS = 500;

    public function __construct(
        private readonly Csv_Parser $parser,
        private readonly Product_Validator $validator,
        private readonly Product_Importer $importer
    ) {}

    public function run(
        string $file_path,
        bool $dry_run = true
    ): Import_Report {

        $preview = new Import_Report( true );
        $prepared = [];
        $seen_skus = [];
        $seen_ids = [];
        $count = 0;

        // Phase 1: validate the entire file before saving products.

        try {
            $this->check_file( $file_path );

            foreach ( $this->parser->parse( $file_path ) as $number => $row ) {

                if ( ++$count > self::MAX_RECORDS ) {
                    throw new RuntimeException(
                        'The CSV exceeds the limit of 500 records.'
                    );
                }

                $sku = $row['sku'] ?? '';

                try {
                    $data = $this->validator->validate( $row );
                    $sku = $data['sku'];
                    $key = $this->sku_key( $sku );

                    if ( isset( $seen_skus[ $key ] ) ) {
                        throw new RuntimeException(
                            sprintf(
                                'Duplicate SKU. First seen in record %d.',
                                $seen_skus[ $key ]
                            )
                        );
                    }

                    $seen_skus[ $key ] = $number;

                    $result = $this->importer->preview( $data );
                    $id = $result['product_id'];

                    if ( null !== $id && isset( $seen_ids[ $id ] ) ) {
                        throw new RuntimeException(
                            'Another CSV record refers to the same product.'
                        );
                    }

                    if ( null !== $id ) {
                        $seen_ids[ $id ] = true;
                    }

                    $preview->add_success(
                        $number,
                        $sku,
                        $result['action'],
                        $id
                    );

                    $prepared[ $number ] = $data;

                } catch ( Exception $e ) {

                    $preview->add_error(
                        $number,
                        $sku,
                        $e->getMessage()
                    );
                }
            }

            if ( 0 === $count ) {
                throw new RuntimeException(
                    'The CSV contains no product records.'
                );
            }

        } catch ( Exception $e ) {

            $preview->add_fatal_error( $e->getMessage() );
        }

        if ( $dry_run ) {
            return $preview;
        }

        if ( $preview->has_errors() ) {
            $preview->add_fatal_error(
                'Import not started: preflight validation failed.'
            );

            return $preview;
        }

        // Phase 2: persist validated products.

        $report = new Import_Report( false );

        foreach ( $prepared as $number => $data ) {

            try {
                $result = $this->importer->import( $data );

                $report->add_success(
                    $number,
                    $data['sku'],
                    $result['action'],
                    $result['product_id']
                );

            } catch ( Exception $e ) {

                $report->add_error(
                    $number,
                    $data['sku'],
                    $e->getMessage()
                );

                $report->add_fatal_error(
                    'Import stopped. Previous changes may have been saved.'
                );

                break;
            }
        }

        return $report;
    }

    /**
     * Validate file availability and size.
     */
    private function check_file( string $file_path ): void {

        if ( ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
            throw new RuntimeException(
                'CSV file is not readable.'
            );
        }

        $size = filesize( $file_path );

        if (
            false === $size ||
            0 === $size ||
            $size > self::MAX_FILE_SIZE
        ) {
            throw new RuntimeException(
                'CSV must be non-empty and no larger than 2 MiB.'
            );
        }
    }

    /**
     * Normalize a SKU for case-insensitive duplicate detection.
     */
    private function sku_key( string $sku ): string {

        $normalized = function_exists( 'mb_strtolower' )
            ? mb_strtolower( $sku, 'UTF-8' )
            : strtolower( $sku );

        return 'sku:' . $normalized;
    }
}
