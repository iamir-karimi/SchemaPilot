<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\SchemaGenerator;
use SchemaPilot\Schema\Validator;
use SchemaPilot\Storage\Options;
use SchemaPilot\Schema\SchemaScore;

class ValidationReportPage {

	private const META_KEY = '_schemapilot_jsonld';

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		AdminLayout::open(
			__( 'Validation Report', 'schemapilot' ),
			__( 'Audit manual and auto-generated JSON-LD schema across your enabled content types.', 'schemapilot' ),
			'validation'
		);

		echo '<div class="schemapilot-card">';
		$this->render_table();
		echo '</div>';

		AdminLayout::close();
	}

	private function render_table(): void {
		$items = $this->get_items();

		echo '<table class="widefat striped schemapilot-table">';
		echo '<thead>';
		echo '<tr>';
		echo '<th>' . esc_html__( 'Title', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Post Type', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Source', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'schemapilot' ) . '</th>';
        echo '<th>' . esc_html__( 'Score', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Issues', 'schemapilot' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'schemapilot' ) . '</th>';
		echo '</tr>';
		echo '</thead>';
		echo '<tbody>';

		if ( empty( $items ) ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No published items found.', 'schemapilot' ) . '</td></tr>';
		}

		foreach ( $items as $item ) {
			$status_class = 'valid' === $item['status'] ? 'schemapilot-badge-success' : 'schemapilot-badge-error';
            $score_data = ( new SchemaScore() )->calculate( $item['jsonld'] );

			echo '<tr>';
			echo '<td><strong>' . esc_html( $item['title'] ) . '</strong></td>';
			echo '<td><code>' . esc_html( $item['post_type'] ) . '</code></td>';
			echo '<td><span class="schemapilot-badge">' . esc_html( $item['source'] ) . '</span></td>';
			echo '<td><span class="schemapilot-badge ' . esc_attr( $status_class ) . '">' . esc_html( ucfirst( $item['status'] ) ) . '</span></td>';
            echo '<td>';
            echo '<span class="schemapilot-score-mini schemapilot-score-' . esc_attr( $score_data['class'] ) . '">';
            echo esc_html( (string) $score_data['score'] );
            echo '</span>';
            echo '</td>';
			echo '<td>' . wp_kses_post( $this->format_issues( $item['errors'], $item['warnings'] ) ) . '</td>';
			echo '<td><div class="schemapilot-actions">';
			echo '<a class="button button-small" href="' . esc_url( $item['edit_url'] ) . '">' . esc_html__( 'Edit', 'schemapilot' ) . '</a>';
			echo '<a class="button button-small" target="_blank" rel="noopener noreferrer" href="' . esc_url( $item['view_url'] ) . '">' . esc_html__( 'View', 'schemapilot' ) . '</a>';
			echo '</div></td>';
			echo '</tr>';
		}

		echo '</tbody>';
		echo '</table>';
	}

	private function get_items(): array {
		$post_types = ( new Options() )->get_enabled_post_types();

		$query = new \WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$items     = array();
		$validator = new Validator();

		while ( $query->have_posts() ) {
			$query->the_post();

			$post = get_post();

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$manual_schema = get_post_meta( $post->ID, self::META_KEY, true );
			$source        = 'Manual';

			if ( empty( $manual_schema ) ) {
				$source = 'Auto';
				$schema = ( new SchemaGenerator() )->generate_for_post( $post->ID );
				$jsonld = wp_json_encode(
					$schema,
					JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
				);
			} else {
				$jsonld = $manual_schema;
			}

			$validation = $validator->validate_json_string( (string) $jsonld );
			$errors     = $validation['errors'] ?? array();
			$warnings   = $validation['warnings'] ?? array();

			$items[] = array(
				'id'        => $post->ID,
				'title'     => get_the_title( $post ),
				'post_type' => $post->post_type,
				'source'    => $source,
				'status'    => empty( $errors ) ? 'valid' : 'invalid',
				'errors'    => $errors,
				'warnings'  => $warnings,
				'edit_url'  => get_edit_post_link( $post->ID, '' ),
				'view_url'  => get_permalink( $post ),
                'jsonld' => $jsonld,
			);
		}

		wp_reset_postdata();

		return $items;
	}

	private function format_issues( array $errors, array $warnings ): string {
		if ( empty( $errors ) && empty( $warnings ) ) {
			return '<span class="schemapilot-muted-text">' . esc_html__( 'No issues found.', 'schemapilot' ) . '</span>';
		}

		$html = '<ul class="schemapilot-issues-list">';

		foreach ( $errors as $error ) {
			$html .= '<li><strong>' . esc_html__( 'Error:', 'schemapilot' ) . '</strong> ' . esc_html( $error ) . '</li>';
		}

		foreach ( $warnings as $warning ) {
			$html .= '<li><strong>' . esc_html__( 'Warning:', 'schemapilot' ) . '</strong> ' . esc_html( $warning ) . '</li>';
		}

		$html .= '</ul>';

		return $html;
	}
}