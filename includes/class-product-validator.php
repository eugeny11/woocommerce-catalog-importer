
<?php

namespace Nemeton\CatalogImporter;

use InvalidArgumentException;

final class Product_Validator {

    /**
     * Validate and normalize one CSV record.
     *
     * @param array<string, string> $row
     * @return array{sku: string, name: string, price: string,
     *               description: ?string, category: ?string}
     */
    public function validate( array $row ): array {

        $sku   = $this->required_field( $row, 'sku' );
        $name  = $this->required_field( $row, 'name' );
        $price = $this->required_field( $row, 'price' );

        if ( ! preg_match( '/\A[0-9]{1,12}(?:\.[0-9]{1,4})?\z/', $price ) ) {
            throw new InvalidArgumentException(
                'Price must be a non-negative decimal with a dot separator, '
                . 'up to 12 integer digits and 4 decimal places.'
            );
        }

        return [
            'sku'         => $sku,
            'name'        => $name,
            'price'       => $price,
            'description' => $this->read_field( $row, 'description', true ),
            'category'    => $this->read_field( $row, 'category' ),
        ];
    }

    private function required_field(
        array $row,
        string $field
    ): string {

        $value = $this->read_field( $row, $field );

        if ( null === $value || '' === $value ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Required field "%s" is missing or empty.',
                    $field
                )
            );
        }

        return $value;
    }

    private function read_field(
        array $row,
        string $field,
        bool $multiline = false
    ): ?string {

        if ( ! array_key_exists( $field, $row ) ) {
            return null;
        }

        $value = $row[ $field ];

        if (
            ! is_string( $value ) ||
            1 !== preg_match( '//u', $value )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Field "%s" must contain valid UTF-8 text.',
                    $field
                )
            );
        }

        $pattern = $multiline
            ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'
            : '/[\x00-\x1F\x7F]/';

        if ( preg_match( $pattern, $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Field "%s" contains invalid control characters.',
                    $field
                )
            );
        }

        return trim( $value );
    }
}
