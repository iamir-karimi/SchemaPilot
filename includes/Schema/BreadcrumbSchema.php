<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class BreadcrumbSchema {

	public function generate_for_post( \WP_Post $post ): array {
		$items = array();

		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => __( 'Home', 'schemapilot' ),
			'item'     => home_url( '/' ),
		);

		$items[] = array(
			'@type'    => 'ListItem',
			'position' => 2,
			'name'     => get_the_title( $post ),
			'item'     => get_permalink( $post ),
		);

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => get_permalink( $post ) . '#breadcrumb',
			'itemListElement' => $items,
		);
	}
}