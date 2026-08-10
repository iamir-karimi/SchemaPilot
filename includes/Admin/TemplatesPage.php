<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\TemplateLibrary;

class TemplatesPage {

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		AdminLayout::open(
			__( 'Schema Templates', 'schemapilot' ),
			__( 'Copy ready-made JSON-LD templates and use them in Bulk Schema or manual schema editors.', 'schemapilot' ),
			'templates'
		);

		echo '<div class="schemapilot-template-grid">';

		foreach ( ( new TemplateLibrary() )->all() as $key => $template ) {
			$this->render_template_card( $key, $template );
		}

		echo '</div>';

		AdminLayout::close();
	}

	private function render_template_card( string $key, array $template ): void {
		$json = wp_json_encode(
			$template['jsonld'],
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);

		echo '<div class="schemapilot-template-card">';
		echo '<div class="schemapilot-template-card-header">';
		echo '<div>';
		echo '<h2>' . esc_html( $template['label'] ) . '</h2>';
		echo '<p>' . esc_html( $template['description'] ) . '</p>';
		echo '</div>';
		echo '<span class="schemapilot-badge">' . esc_html( $key ) . '</span>';
		echo '</div>';

		echo '<textarea class="schemapilot-template-code" readonly>';
		echo esc_textarea( $json );
		echo '</textarea>';

		echo '<div class="schemapilot-template-actions">';
		echo '<button type="button" class="button button-primary schemapilot-copy-template">' . esc_html__( 'Copy Template', 'schemapilot' ) . '</button>';
		echo '</div>';
		echo '</div>';
	}
}