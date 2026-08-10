<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaScore {

	public function calculate( string $jsonld ): array {
		$validator  = new Validator();
		$preview    = new SchemaPreview();
		$validation = $validator->validate_json_string( $jsonld );
		$summary    = $preview->build( $jsonld );

		$score = 100;

		$errors   = $validation['errors'] ?? array();
		$warnings = $validation['warnings'] ?? array();
		$missing  = $summary['missing'] ?? array();

		$score -= count( $errors ) * 30;
		$score -= count( $warnings ) * 10;
		$score -= count( $missing ) * 8;

		$score = max( 0, min( 100, $score ) );

		return array(
			'score'    => $score,
			'label'    => $this->get_label( $score ),
			'class'    => $this->get_class( $score ),
			'errors'   => count( $errors ),
			'warnings' => count( $warnings ),
			'missing'  => count( $missing ),
		);
	}

	private function get_label( int $score ): string {
		if ( $score >= 90 ) {
			return __( 'Excellent', 'schemapilot' );
		}

		if ( $score >= 75 ) {
			return __( 'Good', 'schemapilot' );
		}

		if ( $score >= 50 ) {
			return __( 'Needs Improvement', 'schemapilot' );
		}

		return __( 'Poor', 'schemapilot' );
	}

	private function get_class( int $score ): string {
		if ( $score >= 75 ) {
			return 'good';
		}

		if ( $score >= 50 ) {
			return 'warning';
		}

		return 'bad';
	}
}