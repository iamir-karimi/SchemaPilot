<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class DuplicateDetector {

	public function detect(): array {
		$warnings = array();

		if ( defined( 'WPSEO_VERSION' ) ) {
			$warnings[] = __( 'Yoast SEO is active and may output its own schema graph.', 'schemapilot' );
		}

		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$warnings[] = __( 'Rank Math SEO is active and may output its own schema data.', 'schemapilot' );
		}

		if ( defined( 'AIOSEO_VERSION' ) ) {
			$warnings[] = __( 'All in One SEO is active and may output its own schema data.', 'schemapilot' );
		}

		if ( class_exists( 'WooCommerce' ) ) {
			$warnings[] = __( 'WooCommerce is active and may output product-related structured data.', 'schemapilot' );
		}

		return apply_filters( 'schemapilot_duplicate_schema_warnings', $warnings );
	}
}