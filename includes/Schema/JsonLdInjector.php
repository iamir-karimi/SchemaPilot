<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Storage\Options;

class JsonLdInjector {

	private const META_KEY = '_schemapilot_jsonld';

	public function render(): void {
		if ( ! is_singular() ) {
			return;
		}

		$options = ( new Options() )->get();

		if ( empty( $options['enable_frontend_injection'] ) ) {
			return;
		}

		$post_id = get_queried_object_id();

		if ( ! $post_id ) {
			return;
		}

		$jsonld = get_post_meta( $post_id, self::META_KEY, true );

		if ( empty( $jsonld ) && ! empty( $options['enable_auto_schema'] ) ) {
			$schema = ( new SchemaGenerator() )->generate_for_post( $post_id );

			$jsonld = wp_json_encode(
				$schema,
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			);
		}

		if ( empty( $jsonld ) ) {
			return;
		}

		$data = json_decode( $jsonld, true );

		if ( empty( $data ) || ! is_array( $data ) ) {
			return;
		}

		$output = wp_json_encode(
			$data,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);

		if ( empty( $output ) ) {
			return;
		}

		$output = apply_filters( 'schemapilot_final_jsonld', $output, $post_id );

		echo "\n<!-- SchemaPilot JSON-LD -->\n";
		echo '<script type="application/ld+json">' . $output . '</script>';
		echo "\n<!-- /SchemaPilot JSON-LD -->\n";
	}
}