<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaPreview {

	public function build( string $jsonld ): array {
		$data = json_decode( $jsonld, true );

		if ( ! is_array( $data ) ) {
			return array(
				'valid'   => false,
				'type'    => '',
				'summary' => array(),
				'missing' => array( 'Invalid JSON-LD structure' ),
			);
		}

		$type = $this->extract_type( $data );

		$summary = array(
			'name' => $data['name'] ?? '',
			'url'  => $data['url'] ?? '',
		);

		$missing = $this->detect_missing_fields( $type, $data );

		return array(
			'valid'   => true,
			'type'    => $type,
			'summary' => $summary,
			'missing' => $missing,
		);
	}

	private function extract_type( array $data ): string {
		if ( isset( $data['@type'] ) ) {
			return is_array( $data['@type'] )
				? implode( ', ', $data['@type'] )
				: (string) $data['@type'];
		}

		return 'Unknown';
	}

	private function detect_missing_fields( string $type, array $data ): array {
		$required = array();

		switch ( $type ) {
			case 'Service':
				$required = array( 'name', 'description', 'provider' );
				break;

			case 'Product':
				$required = array( 'name', 'offers' );
				break;

			case 'Article':
				$required = array( 'headline', 'author', 'datePublished' );
				break;

			case 'LocalBusiness':
				$required = array( 'name', 'address', 'telephone' );
				break;
		}

		$missing = array();

		foreach ( $required as $field ) {
			if ( empty( $data[ $field ] ) ) {
				$missing[] = $field;
			}
		}

		return $missing;
	}
}