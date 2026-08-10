<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\SchemaScore;
use SchemaPilot\Schema\SchemaGenerator;
use SchemaPilot\Storage\Options;

class DashboardPage {

	private const META_KEY = '_schemapilot_jsonld';

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$data = $this->calculate_stats();

		AdminLayout::open(
			__( 'Dashboard', 'schemapilot' ),
			__( 'Overview of schema health across your website.', 'schemapilot' ),
			'dashboard'
		);

		echo '<div class="schemapilot-dashboard-grid">';

		$this->card( 'Total Items', $data['total'] );
		$this->card( 'Manual Schemas', $data['manual'] );
		$this->card( 'Auto Schemas', $data['auto'] );
		$this->card( 'Average Score', $data['avg_score'] );

		echo '</div>';

		AdminLayout::close();
	}

	private function calculate_stats(): array {
		$post_types = ( new Options() )->get_enabled_post_types();

		$query = new \WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
			)
		);

		$total   = 0;
		$manual  = 0;
		$auto    = 0;
		$scores  = array();

		$score_calc = new SchemaScore();

		while ( $query->have_posts() ) {
			$query->the_post();
			$post = get_post();

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$total++;

			$manual_schema = get_post_meta( $post->ID, self::META_KEY, true );

			if ( ! empty( $manual_schema ) ) {
				$manual++;
				$jsonld = $manual_schema;
			} else {
				$auto++;
				$schema = ( new SchemaGenerator() )->generate_for_post( $post->ID );
				$jsonld = wp_json_encode( $schema );
			}

			$score = $score_calc->calculate( $jsonld );
			$scores[] = $score['score'];
		}

		wp_reset_postdata();

		$avg = ! empty( $scores ) ? round( array_sum( $scores ) / count( $scores ) ) : 0;

		return array(
			'total'     => $total,
			'manual'    => $manual,
			'auto'      => $auto,
			'avg_score' => $avg . ' / 100',
		);
	}

	private function card( string $title, string $value ): void {
		echo '<div class="schemapilot-card">';
		echo '<h2>' . esc_html( $value ) . '</h2>';
		echo '<p>' . esc_html( $title ) . '</p>';
		echo '</div>';
	}
}