<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaFixer {

	public function fix_for_post( string $jsonld, int $post_id ): array {
		$data = json_decode( $jsonld, true );
		$post = get_post( $post_id );

		if ( ! is_array( $data ) || ! $post instanceof \WP_Post ) {
			return array(
				'success' => false,
				'message' => __( 'Invalid schema or post.', 'schemapilot' ),
				'jsonld'  => '',
			);
		}

		$data = $this->fix_data( $data, $post );

		return array(
			'success' => true,
			'message' => __( 'Schema fixed successfully.', 'schemapilot' ),
			'jsonld'  => wp_json_encode(
				$data,
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			),
		);
	}

	private function fix_data( array $data, \WP_Post $post ): array {
		if ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ) {
			foreach ( $data['@graph'] as $index => $item ) {
				if ( is_array( $item ) ) {
					$data['@graph'][ $index ] = $this->fix_item( $item, $post );
				}
			}

			return $data;
		}

		return $this->fix_item( $data, $post );
	}

	private function fix_item( array $item, \WP_Post $post ): array {
		$type = $this->get_type( $item );

		if ( empty( $item['@id'] ) ) {
			$item['@id'] = get_permalink( $post ) . '#' . strtolower( $type );
		}

		if ( empty( $item['url'] ) ) {
			$item['url'] = get_permalink( $post );
		}

		if ( empty( $item['name'] ) && ! in_array( $type, array( 'Article', 'BlogPosting' ), true ) ) {
			$item['name'] = get_the_title( $post );
		}

		if ( empty( $item['headline'] ) && in_array( $type, array( 'Article', 'BlogPosting' ), true ) ) {
			$item['headline'] = get_the_title( $post );
		}

		if ( empty( $item['description'] ) ) {
			$item['description'] = $this->get_description( $post );
		}

		if ( in_array( $type, array( 'Article', 'BlogPosting' ), true ) ) {
			$item = $this->fix_article_like( $item, $post );
		}

		if ( 'Service' === $type ) {
			$item = $this->fix_service( $item );
		}

		if ( 'Product' === $type ) {
			$item = $this->fix_product( $item, $post );
		}

		if ( 'WebPage' === $type && empty( $item['inLanguage'] ) ) {
			$item['inLanguage'] = get_bloginfo( 'language' );
		}

		return $item;
	}

	private function fix_article_like( array $item, \WP_Post $post ): array {
		$author_id = (int) $post->post_author;

		if ( empty( $item['author'] ) ) {
			$item['author'] = array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $author_id ),
			);
		}

		if ( empty( $item['datePublished'] ) ) {
			$item['datePublished'] = get_the_date( DATE_W3C, $post );
		}

		if ( empty( $item['dateModified'] ) ) {
			$item['dateModified'] = get_the_modified_date( DATE_W3C, $post );
		}

		if ( empty( $item['publisher'] ) ) {
			$item['publisher'] = array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			);
		}

		return $item;
	}

	private function fix_service( array $item ): array {
		if ( empty( $item['provider'] ) ) {
			$item['provider'] = array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			);
		}

		return $item;
	}

	private function fix_product( array $item, \WP_Post $post ): array {
		$image = get_the_post_thumbnail_url( $post, 'full' );

		if ( empty( $item['image'] ) && $image ) {
			$item['image'] = array( esc_url_raw( $image ) );
		}

		if ( empty( $item['offers'] ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post->ID );

			if ( $product && '' !== $product->get_price() ) {
				$item['offers'] = array(
					'@type'         => 'Offer',
					'url'           => get_permalink( $post ),
					'priceCurrency' => get_woocommerce_currency(),
					'price'         => $product->get_price(),
					'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				);
			}
		}

		return $item;
	}

	private function get_type( array $item ): string {
		if ( empty( $item['@type'] ) ) {
			return 'Thing';
		}

		return is_array( $item['@type'] ) ? (string) reset( $item['@type'] ) : (string) $item['@type'];
	}

	private function get_description( \WP_Post $post ): string {
		if ( has_excerpt( $post ) ) {
			return wp_strip_all_tags( get_the_excerpt( $post ) );
		}

		return wp_trim_words( wp_strip_all_tags( $post->post_content ), 35 );
	}
}