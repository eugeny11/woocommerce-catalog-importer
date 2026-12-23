
<?php

namespace Nemeton\CatalogImporter;

use RuntimeException;
use Generator;

final class Csv_Parser {

    /**
     * Parse CSV records without loading the entire file into memory.
     *
     * @return Generator<int, array<string, string>>
     */
    public function parse( string $file_path ): Generator {

        $handle = fopen( $file_path, 'rb' );

        if ( false === $handle ) {
            throw new RuntimeException(
                'Unable to open the CSV file.'
            );
        }

        try {

            // Skip a UTF-8 BOM before reading the first CSV field.
            if ( "\xEF\xBB\xBF" !== fread( $handle, 3 ) ) {
                rewind( $handle );
            }

            $start = ftell( $handle );

            if ( false === $start ) {
                throw new RuntimeException(
                    'Unable to determine the CSV file position.'
                );
            }

            $delimiter = $this->detect_delimiter( $handle, $start );

            $headers = fgetcsv(
                $handle,
                0,
                $delimiter,
                '"',
                ''
            );

            if ( false === $headers ) {
                throw new RuntimeException(
                    'CSV header is missing.'
                );
            }

            $headers = array_map(
                static fn( $header ): string =>
                    strtolower( trim( (string) $header ) ),
                $headers
            );

            if (
                in_array( '', $headers, true ) ||
                count( $headers ) !== count( array_unique( $headers ) )
            ) {
                throw new RuntimeException(
                    'CSV headers must be non-empty and unique.'
                );
            }

            $missing = array_diff(
                [ 'sku', 'name' ],
                $headers
            );

            if ( $missing ) {
                throw new RuntimeException(
                    'Missing columns: ' . implode( ', ', $missing )
                );
            }

            $record_number = 1;

            while (
                false !== (
                    $row = fgetcsv(
                        $handle,
                        0,
                        $delimiter,
                        '"',
                        ''
                    )
                )
            ) {

                ++$record_number;

                // Ignore empty records.
                if ( [ null ] === $row ) {
                    continue;
                }

                if ( count( $row ) !== count( $headers ) ) {
                    throw new RuntimeException(
                        sprintf(
                            'Invalid column count in record %d.',
                            $record_number
                        )
                    );
                }

                yield $record_number => array_combine(
                    $headers,
                    array_map( 'trim', $row )
                );
            }

            if ( ! feof( $handle ) ) {
                throw new RuntimeException(
                    'An error occurred while reading the CSV file.'
                );
            }

        } finally {

            fclose( $handle );
        }
    }

    /**
     * Detect the delimiter using the required catalog headers.
     *
     * @param resource $handle
     */
    private function detect_delimiter(
        $handle,
        int $start
    ): string {

        $matches = [];

        foreach ( [ ',', ';', "\t" ] as $delimiter ) {

            if ( 0 !== fseek( $handle, $start ) ) {
                throw new RuntimeException(
                    'Unable to seek to the CSV header.'
                );
            }

            $fields = fgetcsv(
                $handle,
                0,
                $delimiter,
                '"',
                ''
            );

            if ( false === $fields ) {
                continue;
            }

            $headers = array_map(
                static fn( $field ): string =>
                    strtolower( trim( (string) $field ) ),
                $fields
            );

            if ( ! array_diff( [ 'sku', 'name' ], $headers ) ) {
                $matches[] = $delimiter;
            }
        }

        if ( 0 !== fseek( $handle, $start ) ) {
            throw new RuntimeException(
                'Unable to seek to the CSV header.'
            );
        }

        if ( 1 !== count( $matches ) ) {
            throw new RuntimeException(
                'Cannot determine the CSV delimiter. Expected sku and name columns.'
            );
        }

        return $matches[0];
    }
}
