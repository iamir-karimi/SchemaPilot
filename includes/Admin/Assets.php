<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

class Assets {

	public function enqueue( string $hook_suffix ): void {
		if ( ! $this->should_enqueue() ) {
			return;
		}

		wp_enqueue_style(
			'schemapilot-font-outfit',
			'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap',
			array(),
			null
		);

		wp_enqueue_style(
			'schemapilot-admin',
			SCHEMAPILOT_URL . 'assets/admin.css',
			array( 'schemapilot-font-outfit' ),
			SCHEMAPILOT_VERSION
		);

		wp_enqueue_script(
			'schemapilot-admin',
			SCHEMAPILOT_URL . 'assets/admin.js',
			array(),
			SCHEMAPILOT_VERSION,
			true
		);

		wp_localize_script(
			'schemapilot-admin',
			'SchemaPilotAdmin',
			array(
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'restUrl' => esc_url_raw( rest_url( 'schemapilot/v1' ) ),
			)
		);
	}

	private function should_enqueue(): bool {
		$screen = get_current_screen();

		if ( ! $screen ) {
			return false;
		}

		if ( in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			return true;
		}

		return false !== strpos( $screen->id, 'schemapilot' );
	}
}