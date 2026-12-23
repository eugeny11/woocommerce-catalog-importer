<?php

namespace Nemeton\CatalogImporter;

use InvalidArgumentException;
use RuntimeException;
use WC_Product_Simple;

final class Product_Importer {

    public function preview( array $data ): array {

        $prepared = $this->prepare( $data );

        return [
            'action'     => $prepared['action'],
            'product_id' => $prepared['product']->get_id() ?: null,
        ];
    }

    public function import( array $data ): array {

        $prepared = $this->prepare( $data );
        $product  = $prepared['product'];

        $product_id = $product->save();

        if ( $product_id <= 0 ) {
            throw new RuntimeException(
                'Unable to save the product.'
            );
        }

        return [
            'action'     => $prepared['action'],
            'product_id' => $product_id,
        ];
    }

    private function prepare( array $data ): array {

        $sku  = sanitize_text_field( $data['sku'] );
        $name = sanitize_text_field( $data['name'] );

        if ( '' === $sku || $sku !== $data['sku'] ) {
            throw new InvalidArgumentException(
                'SKU contains invalid characters.'
            );
        }

        if ( '' === $name ) {
            throw new InvalidArgumentException(
                'Product name is empty after sanitization.'
            );
        }

        $product_id = wc_get_product_id_by_sku( $sku );

        if ( $product_id > 0 ) {

            $product = wc_get_product( $product_id );

            if (
                ! ( $product instanceof WC_Product_Simple ) ||
                'simple' !== $product->get_type()
            ) {
                throw new RuntimeException(
                    'Only simple products are supported.'
                );
            }

            if ( 'trash' === $product->get_status( 'edit' ) ) {
                throw new RuntimeException(
                    'The existing product is in the trash.'
                );
            }

            $action = 'update';

        } else {

            $product = new WC_Product_Simple();

            $product->set_sku( $sku );
            $product->set_status( 'draft' );

            $action = 'create';
        }

        $product->set_name( $name );
        $product->set_regular_price( $data['price'] );

        if ( null !== $data['description'] ) {
            $product->set_description(
                wp_kses_post( $data['description'] )
            );
        }

        if ( null !== $data['category'] ) {
            $product->set_category_ids(
                $this->resolve_category_ids( $data['category'] )
            );
        }

        return [
            'action'  => $action,
            'product' => $product,
        ];
    }

    private function resolve_category_ids(
        string $category
    ): array {

        if ( '' === $category ) {
            return [];
        }

        $ids = get_terms(
            [
                'taxonomy'   => 'product_cat',
                'name'       => $category,
                'hide_empty' => false,
                'fields'     => 'ids',
            ]
        );

        if ( is_wp_error( $ids ) ) {
            throw new RuntimeException(
                $ids->get_error_message()
            );
        }

        if ( 1 !== count( $ids ) ) {
            throw new RuntimeException(
                sprintf(
                    'Category "%s" is missing or ambiguous.',
                    $category
                )
            );
        }

        return array_map( 'intval', $ids );
    }
}