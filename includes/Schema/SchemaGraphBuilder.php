<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaGraphBuilder {

	public function build( array $schemas ): array {
		$graph = array();

		foreach ( $schemas as $schema ) {
			if ( ! is_array( $schema ) || empty( $schema ) ) {
				continue;
			}

			if (
				isset( $schema['@graph'] ) &&
				is_array( $schema['@graph'] )
			) {
				foreach ( $schema['@graph'] as $graph_item ) {
					if ( ! is_array( $graph_item ) || empty( $graph_item ) ) {
						continue;
					}

					unset( $graph_item['@context'] );

					$graph[] = $graph_item;
				}

				continue;
			}

			unset( $schema['@context'] );

			$graph[] = $schema;
		}

		if ( empty( $graph ) ) {
			return array();
		}

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( $graph ),
		);
	}

	public function build_from_collection(
		SchemaCollection $collection
	): array {
		return $this->build(
			$collection->schemas_only( true )
		);
	}

	public function encode(
		array $schemas,
		bool $pretty = false
	): string {
		$graph = $this->build( $schemas );

		if ( empty( $graph ) ) {
			return '';
		}

		$flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

		if ( $pretty ) {
			$flags |= JSON_PRETTY_PRINT;
		}

		$json = wp_json_encode(
			$graph,
			$flags
		);

		return is_string( $json ) ? $json : '';
	}
}