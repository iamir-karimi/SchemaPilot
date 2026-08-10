<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class TemplateParser {

	public function parse_for_post( string $template, int $post_id, array $custom_variables = array() ): string {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return $template;
		}

		$replacements = array_merge(
			$this->get_replacements( $post ),
			$this->get_custom_replacements( $post, $custom_variables )
		);

		return str_replace(
			array_keys( $replacements ),
			array_values( $replacements ),
			$template
		);
	}

	public function get_available_variables(): array {
		return array(
			'{post_id}'        => __( 'Post ID', 'schemapilot' ),
			'{post_title}'     => __( 'Post title', 'schemapilot' ),
			'{post_url}'       => __( 'Post permalink', 'schemapilot' ),
			'{post_excerpt}'   => __( 'Post excerpt or trimmed content', 'schemapilot' ),
			'{post_type}'      => __( 'Post type', 'schemapilot' ),
			'{post_date}'      => __( 'Published date', 'schemapilot' ),
			'{post_modified}'  => __( 'Modified date', 'schemapilot' ),
			'{site_name}'      => __( 'Site name', 'schemapilot' ),
			'{site_url}'       => __( 'Site URL', 'schemapilot' ),
			'{author_name}'    => __( 'Author display name', 'schemapilot' ),
			'{featured_image}' => __( 'Featured image URL', 'schemapilot' ),
		);
	}

	public function get_custom_variable_tokens( array $variables ): array {
		$tokens = array();

		foreach ( $variables as $variable ) {
			if ( ! is_array( $variable ) || empty( $variable['name'] ) ) {
				continue;
			}

			$name = strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $variable['name'] ) );

			if ( '' === $name ) {
				continue;
			}

			$tokens[ '{' . $name . '}' ] = (string) ( $variable['label'] ?? $name );
		}

		return $tokens;
	}

	private function get_replacements( \WP_Post $post ): array {
		$author_id      = (int) $post->post_author;
		$featured_image = get_the_post_thumbnail_url( $post, 'full' );

		return array(
			'{post_id}'        => (string) $post->ID,
			'{post_title}'     => $this->json_safe_value( get_the_title( $post ) ),
			'{post_url}'       => $this->json_safe_value( esc_url_raw( get_permalink( $post ) ) ),
			'{post_excerpt}'   => $this->json_safe_value( $this->get_excerpt( $post ) ),
			'{post_type}'      => $this->json_safe_value( sanitize_key( $post->post_type ) ),
			'{post_date}'      => $this->json_safe_value( get_the_date( DATE_W3C, $post ) ),
			'{post_modified}'  => $this->json_safe_value( get_the_modified_date( DATE_W3C, $post ) ),
			'{site_name}'      => $this->json_safe_value( get_bloginfo( 'name' ) ),
			'{site_url}'       => $this->json_safe_value( esc_url_raw( home_url( '/' ) ) ),
			'{author_name}'    => $this->json_safe_value( get_the_author_meta( 'display_name', $author_id ) ),
			'{featured_image}' => $this->json_safe_value( $featured_image ? esc_url_raw( $featured_image ) : '' ),
		);
	}

	private function get_custom_replacements( \WP_Post $post, array $variables ): array {
		$replacements = array();

		foreach ( $variables as $variable ) {
			if ( ! is_array( $variable ) || empty( $variable['name'] ) ) {
				continue;
			}

			$name = strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $variable['name'] ) );

			if ( '' === $name ) {
				continue;
			}

			$source = sanitize_key( (string) ( $variable['source'] ?? 'static' ) );
			$key    = (string) ( $variable['key'] ?? '' );
			$value  = '';

			switch ( $source ) {
				case 'post_meta':
					$value = get_post_meta( $post->ID, $key, true );
					break;

				case 'site_option':
					$value = get_option( $key, '' );
					break;

				case 'taxonomy':
					$terms = taxonomy_exists( $key ) ? wp_get_post_terms( $post->ID, $key, array( 'fields' => 'names' ) ) : array();
					$value = is_wp_error( $terms ) ? '' : implode( ', ', $terms );
					break;

				case 'static':
				default:
					$value = (string) ( $variable['value'] ?? '' );
					break;
			}

			if ( is_array( $value ) || is_object( $value ) ) {
				$value = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			}

			$replacements[ '{' . $name . '}' ] = $this->json_safe_value( (string) $value );
		}

		return $replacements;
	}

	private function get_excerpt( \WP_Post $post ): string {
		if ( has_excerpt( $post ) ) {
			return wp_strip_all_tags( get_the_excerpt( $post ) );
		}

		return wp_trim_words( wp_strip_all_tags( $post->post_content ), 35 );
	}

	private function json_safe_value( string $value ): string {
		$value = wp_strip_all_tags( $value );
		$value = html_entity_decode( $value, ENT_QUOTES, get_bloginfo( 'charset' ) );
		$value = trim( $value );

		$encoded = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $encoded ) || strlen( $encoded ) < 2 ) {
			return $value;
		}

		return substr( $encoded, 1, -1 );
	}
}
