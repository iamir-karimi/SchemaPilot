<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class Validator {

	public function validate_json_string( string $json ): array {
		$errors   = array();
		$warnings = array();

		if ( empty( trim( $json ) ) ) {
			return array(
				'valid'    => false,
				'errors'   => array( __( 'JSON-LD is empty.', 'schemapilot' ) ),
				'warnings' => array(),
			);
		}

		$data = json_decode( $json, true );

		if ( JSON_ERROR_NONE !== json_last_error() ) {
			return array(
				'valid'    => false,
				'errors'   => array( json_last_error_msg() ),
				'warnings' => array(),
			);
		}

		if ( ! is_array( $data ) ) {
			$errors[] = __( 'JSON-LD must be a valid object or array.', 'schemapilot' );
		}

		$schemas = $this->normalize_schema_items( $data );

		foreach ( $schemas as $schema ) {
			if ( is_array( $schema ) ) {
				$this->validate_schema_item( $schema, $errors, $warnings );
			}
		}

		return array(
			'valid'    => empty( $errors ),
			'errors'   => $errors,
			'warnings' => $warnings,
		);
	}

	private function normalize_schema_items( array $data ): array {
		if ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ) {
			return $data['@graph'];
		}

		if ( isset( $data[0] ) && is_array( $data[0] ) ) {
			return $data;
		}

		return array( $data );
	}

	private function validate_schema_item( array $schema, array &$errors, array &$warnings ): void {
		if ( empty( $schema['@type'] ) ) {
			$errors[] = __( 'Schema item is missing @type.', 'schemapilot' );
			return;
		}

		$type = is_array( $schema['@type'] ) ? reset( $schema['@type'] ) : $schema['@type'];
		$type = (string) $type;

		$required_fields = $this->get_required_fields( $type );

		foreach ( $required_fields as $field ) {
			if ( empty( $schema[ $field ] ) ) {
				$errors[] = sprintf(
					__( '%1$s schema is missing required field: %2$s.', 'schemapilot' ),
					$type,
					$field
				);
			}
		}

		$recommended_fields = $this->get_recommended_fields( $type );

		foreach ( $recommended_fields as $field ) {
			if ( empty( $schema[ $field ] ) ) {
				$warnings[] = sprintf(
					__( '%1$s schema is missing recommended field: %2$s.', 'schemapilot' ),
					$type,
					$field
				);
			}
		}
	}

	private function get_required_fields( string $type ): array {
		$fields = array(
			'WebPage'        => array( 'name', 'url' ),
			'BlogPosting'    => array( 'headline', 'author', 'datePublished' ),
			'Article'        => array( 'headline', 'author', 'datePublished' ),
			'FAQPage'        => array( 'mainEntity' ),
			'Product'        => array( 'name' ),
			'Service'        => array( 'name' ),
			'BreadcrumbList' => array( 'itemListElement' ),
			'Organization'   => array( 'name', 'url' ),
		);

		return $fields[ $type ] ?? array();
	}

	private function get_recommended_fields( string $type ): array {
		$fields = array(
			'WebPage'        => array( 'description', 'inLanguage' ),
			'BlogPosting'    => array( 'description', 'dateModified', 'publisher', 'mainEntityOfPage' ),
			'Article'        => array( 'description', 'dateModified', 'publisher', 'mainEntityOfPage' ),
			'FAQPage'        => array( 'name', 'url' ),
			'Product'        => array( 'description', 'image', 'offers' ),
			'Service'        => array( 'description', 'provider' ),
			'BreadcrumbList' => array(),
			'Organization'   => array( 'logo' ),
		);

		return $fields[ $type ] ?? array();
	}
}