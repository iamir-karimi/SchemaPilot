<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class TemplateParser {

	public function parse_for_post( string $template, int $post_id ): string {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return $template;
		}

		$replacements = $this->get_replacements( $post );

		return str_replace(
			array_keys( $replacements ),
			array_values( $replacements ),
			$template
		);
	}

	public function get_available_variables(): array {
		return array(
			'{post_id}'       => __( 'Post ID', 'schemapilot' ),
			'{post_title}'    => __( 'Post title', 'schemapilot' ),
			'{post_url}'      => __( 'Post permalink', 'schemapilot' ),
			'{post_excerpt}'  => __( 'Post excerpt or trimmed content', 'schemapilot' ),
			'{post_type}'     => __( 'Post type', 'schemapilot' ),
			'{post_date}'     => __( 'Published date', 'schemapilot' ),
			'{post_modified}' => __( 'Modified date', 'schemapilot' ),
			'{site_name}'     => __( 'Site name', 'schemapilot' ),
			'{site_url}'      => __( 'Site URL', 'schemapilot' ),
			'{author_name}'   => __( 'Author display name', 'schemapilot' ),
			'{featured_image}'=> __( 'Featured image URL', 'schemapilot' ),
		);
	}

	private function get_replacements( \WP_Post $post ): array {
		$author_id      = (int) $post->post_author;
		$featured_image = get_the_post_thumbnail_url( $post, 'full' );

		return array(
			'{post_id}'        => (string) $post->ID,
			'{post_title}'     => $this->clean_value( get_the_title( $post ) ),
			'{post_url}'       => esc_url_raw( get_permalink( $post ) ),
			'{post_excerpt}'   => $this->clean_value( $this->get_excerpt( $post ) ),
			'{post_type}'      => sanitize_key( $post->post_type ),
			'{post_date}'      => get_the_date( DATE_W3C, $post ),
			'{post_modified}'  => get_the_modified_date( DATE_W3C, $post ),
			'{site_name}'      => $this->clean_value( get_bloginfo( 'name' ) ),
			'{site_url}'       => esc_url_raw( home_url( '/' ) ),
			'{author_name}'    => $this->clean_value( get_the_author_meta( 'display_name', $author_id ) ),
			'{featured_image}' => $featured_image ? esc_url_raw( $featured_image ) : '',
		);
	}

	private function get_excerpt( \WP_Post $post ): string {
		if ( has_excerpt( $post ) ) {
			return wp_strip_all_tags( get_the_excerpt( $post ) );
		}

		return wp_trim_words( wp_strip_all_tags( $post->post_content ), 35 );
	}

	private function clean_value( string $value ): string {
		$value = wp_strip_all_tags( $value );
		$value = html_entity_decode( $value, ENT_QUOTES, get_bloginfo( 'charset' ) );

		return trim( $value );
	}
}