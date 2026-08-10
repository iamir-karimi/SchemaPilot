<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class OrganizationSchema {

	public function generate(): array {
		$logo_id  = get_theme_mod( 'custom_logo' );
		$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';

		$schema = array(
			'@type' => 'Organization',
			'@id'   => home_url( '/' ) . '#organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		);

		if ( $logo_url ) {
			$schema['logo'] = esc_url_raw( $logo_url );
		}

		return $schema;
	}
}