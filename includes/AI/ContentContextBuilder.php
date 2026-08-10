<?php

namespace SchemaPilot\AI;

defined( 'ABSPATH' ) || exit;

class ContentContextBuilder {

	public function build_for_post( int $post_id ): array {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return array();
		}

		return array(
			'post_id'      => $post->ID,
			'post_type'    => $post->post_type,
			'title'        => get_the_title( $post ),
			'url'          => get_permalink( $post ),
			'excerpt'      => has_excerpt( $post ) ? wp_strip_all_tags( get_the_excerpt( $post ) ) : '',
			'content'      => $this->get_limited_content( $post ),
			'language'     => get_bloginfo( 'language' ),
			'author'       => get_the_author_meta( 'display_name', (int) $post->post_author ),
			'published_at' => get_the_date( DATE_W3C, $post ),
			'modified_at'  => get_the_modified_date( DATE_W3C, $post ),
			'taxonomies'   => $this->get_taxonomies( $post ),
			'site'         => array(
				'name' => get_bloginfo( 'name' ),
				'url'  => home_url( '/' ),
			),
		);
	}

	private function get_limited_content( \WP_Post $post ): string {
		$content = wp_strip_all_tags( $post->post_content );
		$content = preg_replace( '/\s+/', ' ', $content );

		return mb_substr( trim( $content ), 0, 8000 );
	}

	private function get_taxonomies( \WP_Post $post ): array {
		$result     = array();
		$taxonomies = get_object_taxonomies( $post->post_type );

		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_post_terms( $post->ID, $taxonomy, array( 'fields' => 'names' ) );

			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$result[ $taxonomy ] = $terms;
			}
		}

		return $result;
	}
}