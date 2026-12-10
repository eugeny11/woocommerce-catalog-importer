
<?php

namespace Nemeton\CatalogImporter;

use InvalidArgumentException;

final class Import_Report {

    private array $entries = [];

    private array $fatal_errors = [];

    private array $counts = [
        'create' => 0,
        'update' => 0,
        'error'  => 0,
    ];

    public function __construct(
        private readonly bool $dry_run
    ) {}

    /**
     * Register a successfully processed product.
     */
    public function add_success(
        int $record_number,
        string $sku,
        string $action,
        ?int $product_id = null
    ): void {

        if ( ! in_array( $action, [ 'create', 'update' ], true ) ) {
            throw new InvalidArgumentException(
                'Unsupported import action.'
            );
        }

        if (
            ( ! $this->dry_run || 'update' === $action ) &&
            ( null === $product_id || $product_id <= 0 )
        ) {
            throw new InvalidArgumentException(
                'A valid product ID is required.'
            );
        }

        ++$this->counts[ $action ];

        $this->entries[] = [
            'record'     => $record_number,
            'sku'        => $sku,
            'action'     => $action,
            'product_id' => $product_id,
            'message'    => '',
        ];
    }

    /**
     * Register a record-level error.
     */
    public function add_error(
        int $record_number,
        string $sku,
        string $message
    ): void {

        ++$this->counts['error'];

        $this->entries[] = [
            'record'     => $record_number,
            'sku'        => $sku,
            'action'     => 'error',
            'product_id' => null,
            'message'    => $message,
        ];
    }

    /**
     * Register an error that interrupts the entire import.
     */
    public function add_fatal_error( string $message ): void {
        $this->fatal_errors[] = $message;
    }

    public function is_dry_run(): bool {
        return $this->dry_run;
    }

    public function has_errors(): bool {
        return $this->counts['error'] > 0
            || [] !== $this->fatal_errors;
    }

    /**
     * Return aggregated import statistics.
     */
    public function get_summary(): array {

        return [
            'mode'         => $this->dry_run ? 'preview' : 'import',
            'total'        => array_sum( $this->counts ),
            'create'       => $this->counts['create'],
            'update'       => $this->counts['update'],
            'error'        => $this->counts['error'],
            'fatal_errors' => count( $this->fatal_errors ),
        ];
    }

    public function get_entries(): array {
        return $this->entries;
    }

    public function get_fatal_errors(): array {
        return $this->fatal_errors;
    }
}
