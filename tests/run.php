<?php

use Nemeton\CatalogImporter\Csv_Parser;
use Nemeton\CatalogImporter\Product_Validator;
use Nemeton\CatalogImporter\Import_Report;

if ( PHP_SAPI !== 'cli' ) {
    exit;
}

require_once __DIR__ . '/../includes/class-csv-parser.php';
require_once __DIR__ . '/../includes/class-product-validator.php';
require_once __DIR__ . '/../includes/class-import-report.php';

/**
 * Compare expected and actual values.
 */
function check_same( $expected, $actual ): void {

    if ( $expected !== $actual ) {
        throw new RuntimeException(
            'Expected: ' . var_export( $expected, true )
            . '; Actual: ' . var_export( $actual, true )
        );
    }
}

/**
 * Verify that an operation throws the expected exception.
 */
function expect_exception(
    string $class,
    callable $callback
): void {

    try {
        $callback();

    } catch ( Throwable $e ) {

        if ( $e instanceof $class ) {
            return;
        }

        throw new RuntimeException(
            'Unexpected exception: ' . get_class( $e ),
            0,
            $e
        );
    }

    throw new RuntimeException(
        'Expected exception was not thrown: ' . $class
    );
}

/**
 * Parse CSV content using a temporary file.
 */
function parse_csv( string $content ): array {

    $path = tempnam( sys_get_temp_dir(), 'nwp-ci-' );

    if ( false === $path ) {
        throw new RuntimeException(
            'Unable to create temporary file.'
        );
    }

    try {

        if ( false === file_put_contents( $path, $content ) ) {
            throw new RuntimeException(
                'Unable to write temporary CSV.'
            );
        }

        $parser = new Csv_Parser();

        return iterator_to_array(
            $parser->parse( $path )
        );

    } finally {
        unlink( $path );
    }
}

$tests = [];

/**
 * 1. Delimiter detection.
 */
$tests['CSV delimiter detection'] = function (): void {

    foreach ( [ ',', ';', "\t" ] as $delimiter ) {

        $csv = implode(
            $delimiter,
            [ 'sku', 'name', 'price' ]
        ) . "\n" . implode(
            $delimiter,
            [ 'SKU001', 'Shampoo', '1500' ]
        );

        $rows = parse_csv( $csv );

        check_same( 'SKU001', $rows[2]['sku'] );
        check_same( '1500', $rows[2]['price'] );
    }
};

/**
 * 2. UTF-8 BOM.
 */
$tests['UTF-8 BOM handling'] = function (): void {

    $rows = parse_csv(
        "\xEF\xBB\xBFsku,name,price\nSKU001,Shampoo,1500\n"
    );

    check_same( 'SKU001', $rows[2]['sku'] );
};

/**
 * 3. Quoted fields.
 */
$tests['Quoted CSV values'] = function (): void {

    $rows = parse_csv(
        "sku,name,price\nSKU001,\"Shampoo, 200 ml\",1500\n"
    );

    check_same( 'Shampoo, 200 ml', $rows[2]['name'] );
};

/**
 * 4. Invalid column count.
 */
$tests['Invalid record structure'] = function (): void {

    expect_exception(
        RuntimeException::class,
        fn() => parse_csv(
            "sku,name,price\nSKU001,Shampoo\n"
        )
    );
};

/**
 * 5. Duplicate headers.
 */
$tests['Duplicate CSV headers'] = function (): void {

    expect_exception(
        RuntimeException::class,
        fn() => parse_csv(
            "sku,name,price,PRICE\nSKU001,Shampoo,1500,2000\n"
        )
    );
};

/**
 * 6. Product validation.
 */
$tests['Product field validation'] = function (): void {

    $validator = new Product_Validator();

    $result = $validator->validate(
        [
            'sku'   => ' SKU001 ',
            'name'  => ' Shampoo ',
            'price' => '1500',
        ]
    );

    check_same( 'SKU001', $result['sku'] );
    check_same( 'Shampoo', $result['name'] );
    check_same( '1500', $result['price'] );

    expect_exception(
        InvalidArgumentException::class,
        fn() => $validator->validate(
            [
                'sku'   => 'SKU001',
                'name'  => "\xFF",
                'price' => '1500',
            ]
        )
    );
};

/**
 * 7. Invalid prices.
 */
$tests['Invalid prices'] = function (): void {

    $validator = new Product_Validator();

    foreach (
        [ '-100', '100,50', '100.12345', '100 RUB' ]
        as $price
    ) {

        expect_exception(
            InvalidArgumentException::class,
            fn() => $validator->validate(
                [
                    'sku'   => 'SKU001',
                    'name'  => 'Shampoo',
                    'price' => $price,
                ]
            )
        );
    }
};

/**
 * 8. Missing required fields.
 */
$tests['Missing required fields'] = function (): void {

    $validator = new Product_Validator();

    expect_exception(
        InvalidArgumentException::class,
        fn() => $validator->validate(
            [
                'name'  => 'Shampoo',
                'price' => '1500',
            ]
        )
    );
};

/**
 * 9. Optional field semantics.
 */
$tests['Optional field semantics'] = function (): void {

    $validator = new Product_Validator();

    $row = [
        'sku'   => 'SKU001',
        'name'  => 'Shampoo',
        'price' => '0',
    ];

    $result = $validator->validate( $row );

    check_same( null, $result['description'] );
    check_same( null, $result['category'] );
    check_same( '0', $result['price'] );

    $row['description'] = '';
    $row['category'] = '';

    $result = $validator->validate( $row );

    check_same( '', $result['description'] );
    check_same( '', $result['category'] );
};

/**
 * 10. Import report counters.
 */
$tests['Import report counters'] = function (): void {

    $report = new Import_Report( true );

    $report->add_success( 2, 'SKU001', 'create' );
    $report->add_success( 3, 'SKU002', 'update', 10 );
    $report->add_error( 4, 'SKU003', 'Invalid price.' );

    check_same(
        [
            'mode'         => 'preview',
            'total'        => 3,
            'create'       => 1,
            'update'       => 1,
            'error'        => 1,
            'fatal_errors' => 0,
        ],
        $report->get_summary()
    );

    check_same( 3, count( $report->get_entries() ) );
    check_same( true, $report->has_errors() );
};

/**
 * 11. Fatal errors.
 */
$tests['Fatal error reporting'] = function (): void {

    $report = new Import_Report( false );

    check_same( false, $report->has_errors() );

    $report->add_fatal_error( 'Import stopped.' );

    check_same( true, $report->has_errors() );

    check_same(
        [ 'Import stopped.' ],
        $report->get_fatal_errors()
    );

    check_same(
        1,
        $report->get_summary()['fatal_errors']
    );
};

/**
 * 12. Product ID requirements.
 */
$tests['Product ID requirements'] = function (): void {

    $preview = new Import_Report( true );
    $import  = new Import_Report( false );

    $preview->add_success( 2, 'SKU001', 'create' );

    expect_exception(
        InvalidArgumentException::class,
        fn() => $preview->add_success(
            3, 'SKU002', 'update'
        )
    );

    expect_exception(
        InvalidArgumentException::class,
        fn() => $import->add_success(
            2, 'SKU001', 'create'
        )
    );

    $import->add_success( 2, 'SKU001', 'create', 10 );

    check_same(
        1,
        $import->get_summary()['create']
    );
};

/**
 * Execute all tests.
 */
$passed = 0;
$failed = 0;

foreach ( $tests as $name => $test ) {

    try {

        $test();

        ++$passed;

        echo "[PASS] {$name}\n";

    } catch ( Throwable $e ) {

        ++$failed;

        echo "[FAIL] {$name}: "
            . $e->getMessage() . "\n";
    }
}

echo "\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

exit( 0 === $failed ? 0 : 1 );