<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\SchemaDetector;
use SchemaPilot\Storage\Options;

class SuggestionsPage {

	private const META_KEY = '_schemapilot_jsonld';

public function render(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	AdminLayout::open(
		__( 'Schema Suggestions', 'schemapilot' ),
		__( 'Find content without manual schema, generate JSON-LD, review it, and save it without leaving this page.', 'schemapilot' ),
		'suggestions'
	);

	echo '<div class="schemapilot-card">';
	$this->render_table();
	echo '</div>';

	$this->render_modal();

	AdminLayout::close();
}

	private function render_table(): void {
		$items = $this->get_items();

		echo '<table class="widefat striped schemapilot-table" id="schemapilot-suggestions-table">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Title' class="th-schemapilot", 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Post Type', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Suggested Schema', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'schemapilot' ) . '</th>';
		echo '</tr></thead>';
		echo '<tbody>';

		if ( empty( $items ) ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No suggestions found. All published items may already have manual schema.', 'schemapilot' ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			echo '<tr data-post-id="' . esc_attr( (string) $item['id'] ) . '">';
			echo '<td><strong>' . esc_html( $item['title'] ) . '</strong></td>';
			echo '<td><code>' . esc_html( $item['post_type'] ) . '</code></td>';
			echo '<td><span class="schemapilot-badge">' . esc_html( $item['suggested_schema'] ) . '</span></td>';
			echo '<td><span class="schemapilot-badge">' . esc_html__( 'Missing manual schema', 'schemapilot' ) . '</span></td>';
			echo '<td><div class="schemapilot-actions">';
			echo '<button type="button" class="button button-primary schemapilot-open-schema-modal" data-post-id="' . esc_attr( (string) $item['id'] ) . '" data-title="' . esc_attr( $item['title'] ) . '">' . esc_html__( 'Generate Schema', 'schemapilot' ) . '</button>';
			echo '<a class="button button-small" href="' . esc_url( $item['edit_url'] ) . '">' . esc_html__( 'Open Editor', 'schemapilot' ) . '</a>';
			echo '<a class="button button-small" target="_blank" rel="noopener noreferrer" href="' . esc_url( $item['view_url'] ) . '">' . esc_html__( 'View', 'schemapilot' ) . '</a>';
			echo '</div></td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	private function render_modal(): void {
		echo '<div id="schemapilot-schema-modal" class="schemapilot-modal" aria-hidden="true">';
		echo '<div class="schemapilot-modal-backdrop" data-schemapilot-close-modal></div>';
		echo '<div class="schemapilot-modal-panel" role="dialog" aria-modal="true" aria-labelledby="schemapilot-modal-title">';
		echo '<div class="schemapilot-modal-header">';
		echo '<h2 id="schemapilot-modal-title">' . esc_html__( 'Generate Schema', 'schemapilot' ) . '</h2>';
		echo '<button type="button" class="button-link schemapilot-modal-close" data-schemapilot-close-modal aria-label="' . esc_attr__( 'Close', 'schemapilot' ) . '">&times;</button>';
		echo '</div>';
		echo '<div class="schemapilot-modal-body">';
		echo '<p id="schemapilot-modal-description"></p>';
		echo '<textarea id="schemapilot-modal-jsonld"></textarea>';
		echo '<div id="schemapilot-modal-status"></div>';
		echo '</div>';
		echo '<div class="schemapilot-modal-actions">';
		echo '<button type="button" class="button button-primary" id="schemapilot-save-generated-schema">' . esc_html__( 'Save Schema', 'schemapilot' ) . '</button>';
		echo '<button type="button" class="button" data-schemapilot-close-modal>' . esc_html__( 'Cancel', 'schemapilot' ) . '</button>';
		echo '</div>';
		echo '</div>';
		echo '</div>';
	}

	private function get_items(): array {
		$post_types = ( new Options() )->get_enabled_post_types();

		$query = new \WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'meta_query'     => array(
					array(
						'key'     => self::META_KEY,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		$items    = array();
		$detector = new SchemaDetector();

		while ( $query->have_posts() ) {
			$query->the_post();

			$post = get_post();

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$items[] = array(
				'id'               => $post->ID,
				'title'            => get_the_title( $post ),
				'post_type'        => $post->post_type,
				'suggested_schema' => $detector->detect_for_post( $post ),
				'edit_url'         => get_edit_post_link( $post->ID, '' ),
				'view_url'         => get_permalink( $post ),
			);
		}

		wp_reset_postdata();

		return $items;
	}
}