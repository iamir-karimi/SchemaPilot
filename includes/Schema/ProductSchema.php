<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class ProductSchema {

	public function generate( \WP_Post $post ): array {
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'@id'         => get_permalink( $post ) . '#product',
			'name'        => get_the_title( $post ),
			'description' => $this->get_description( $post ),
			'url'         => get_permalink( $post ),
		);

		$image = get_the_post_thumbnail_url( $post, 'full' );

		if ( $image ) {
			$schema['image'] = array( esc_url_raw( $image ) );
		}

		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post->ID );

			if ( $product ) {
				$price = $product->get_price();

				if ( '' !== $price ) {
					$schema['offers'] = array(
						'@type'         => 'Offer',
						'url'           => get_permalink( $post ),
						'priceCurrency' => get_woocommerce_currency(),
						'price'         => $price,
						'availability'  => $product->is_in_stock()
							? 'https://schema.org/InStock'
							: 'https://schema.org/OutOfStock',
					);
				}

				$sku = $product->get_sku();

				if ( $sku ) {
					$schema['sku'] = $sku;
				}
			}
		}

		return $schema;
	}

	private function get_description( \WP_Post $post ): string {
		if ( has_excerpt( $post ) ) {
			return wp_strip_all_tags( get_the_excerpt( $post ) );
		}

		return wp_trim_words( wp_strip_all_tags( $post->post_content ), 35 );
	}
}