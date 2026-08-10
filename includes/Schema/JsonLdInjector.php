<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Storage\Options;

class JsonLdInjector {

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

		$repository = new SchemaRepository();
		$schemas    = $repository->get_enabled_schemas( $post_id );

		if (
			empty( $schemas ) &&
			! empty( $options['enable_auto_schema'] )
		) {
			$generated_schema = ( new SchemaGenerator() )
				->generate_for_post( $post_id );

			if ( ! empty( $generated_schema ) ) {
				$schemas[] = $generated_schema;
			}
		}

		if ( empty( $schemas ) ) {
			return;
		}

		$graph = ( new SchemaGraphBuilder() )->build( $schemas );

		if ( empty( $graph ) ) {
			return;
		}

		$graph = apply_filters(
			'schemapilot_schema_graph',
			$graph,
			$post_id,
			$schemas
		);

		if ( empty( $graph ) || ! is_array( $graph ) ) {
			return;
		}

		$output = wp_json_encode(
			$graph,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);

		if ( empty( $output ) ) {
			return;
		}

		$output = apply_filters(
			'schemapilot_final_jsonld',
			$output,
			$post_id
		);

		if ( empty( $output ) ) {
			return;
		}

		echo "\n<!-- SchemaPilot JSON-LD -->\n";
		echo '<script type="application/ld+json">';
		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</script>';
		echo "\n<!-- /SchemaPilot JSON-LD -->\n";
	}
}