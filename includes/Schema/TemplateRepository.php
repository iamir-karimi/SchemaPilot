<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class TemplateRepository {

	private const OPTION_KEY = 'schemapilot_custom_templates';

	public function all(): array {
		$templates = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $templates ) ) {
			return array();
		}

		return $templates;
	}

	public function get( string $id ): ?array {
		$templates = $this->all();

		return isset( $templates[ $id ] ) && is_array( $templates[ $id ] )
			? $templates[ $id ]
			: null;
	}

	public function save( array $template, string $id = '' ): string {
		$templates = $this->all();
		$id        = $id ? sanitize_key( $id ) : $this->generate_id( (string) ( $template['label'] ?? 'template' ) );

		$template['id']               = $id;
		$template['label']            = sanitize_text_field( (string) ( $template['label'] ?? '' ) );
		$template['description']      = sanitize_textarea_field( (string) ( $template['description'] ?? '' ) );
		$template['jsonld']           = is_array( $template['jsonld'] ?? null ) ? $template['jsonld'] : array();
		$template['custom_variables'] = $this->sanitize_variables( $template['custom_variables'] ?? array() );
		$template['builtin']          = false;
		$template['updated_at']       = current_time( 'mysql' );

		if ( empty( $template['created_at'] ) ) {
			$template['created_at'] = $templates[ $id ]['created_at'] ?? current_time( 'mysql' );
		}

		$templates[ $id ] = $template;

		update_option( self::OPTION_KEY, $templates, false );

		return $id;
	}

	public function delete( string $id ): bool {
		$templates = $this->all();

		if ( ! isset( $templates[ $id ] ) ) {
			return false;
		}

		unset( $templates[ $id ] );

		return update_option( self::OPTION_KEY, $templates, false );
	}

	public function duplicate( string $id ): string {
		$template = $this->get( $id );

		if ( empty( $template ) ) {
			return '';
		}

		$template['label'] = sprintf(
			/* translators: %s: template name. */
			__( '%s Copy', 'schemapilot' ),
			$template['label'] ?? __( 'Template', 'schemapilot' )
		);

		unset( $template['id'], $template['created_at'], $template['updated_at'] );

		return $this->save( $template );
	}

	private function generate_id( string $label ): string {
		$base = sanitize_key( sanitize_title( $label ) );

		if ( '' === $base ) {
			$base = 'template';
		}

		return 'custom_' . $base . '_' . wp_generate_password( 6, false, false );
	}

	private function sanitize_variables( $variables ): array {
		if ( ! is_array( $variables ) ) {
			return array();
		}

		$clean = array();

		foreach ( $variables as $variable ) {
			if ( ! is_array( $variable ) ) {
				continue;
			}

			$name = strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) ( $variable['name'] ?? '' ) ) );

			if ( '' === $name ) {
				continue;
			}

			$source = sanitize_key( (string) ( $variable['source'] ?? 'static' ) );

			if ( ! in_array( $source, array( 'static', 'post_meta', 'site_option', 'taxonomy' ), true ) ) {
				$source = 'static';
			}

			$clean[] = array(
				'name'   => $name,
				'label'  => sanitize_text_field( (string) ( $variable['label'] ?? $name ) ),
				'source' => $source,
				'key'    => sanitize_text_field( (string) ( $variable['key'] ?? '' ) ),
				'value'  => sanitize_textarea_field( (string) ( $variable['value'] ?? '' ) ),
			);
		}

		return array_values( $clean );
	}
}
