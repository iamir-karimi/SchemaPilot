<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\TemplateLibrary;
use SchemaPilot\Schema\TemplateParser;
use SchemaPilot\Schema\TemplateRepository;

class TemplatesPage {

	private const NONCE_ACTION = 'schemapilot_template_action';
	private const NONCE_NAME   = 'schemapilot_template_nonce';

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$message = $this->handle_actions();
		$edit_id = isset( $_GET['edit_template'] ) ? sanitize_key( wp_unslash( $_GET['edit_template'] ) ) : '';
		$edit    = $edit_id ? ( new TemplateRepository() )->get( $edit_id ) : null;

		AdminLayout::open(
			__( 'Schema Templates', 'schemapilot' ),
			__( 'Create reusable JSON-LD templates, define dynamic variables, and use them directly in Bulk Schema.', 'schemapilot' ),
			'templates'
		);

		if ( ! empty( $message ) ) {
			echo '<div class="notice notice-' . esc_attr( $message['type'] ) . ' is-dismissible"><p>' . esc_html( $message['text'] ) . '</p></div>';
		}

		$this->render_editor( $edit_id, $edit );

		echo '<div class="schemapilot-template-grid">';

		foreach ( ( new TemplateLibrary() )->all() as $key => $template ) {
			$this->render_template_card( $key, $template );
		}

		echo '</div>';

		AdminLayout::close();
	}

	private function handle_actions(): array {
		if ( isset( $_GET['schemapilot_template_action'], $_GET['_wpnonce'] ) ) {
			$action = sanitize_key( wp_unslash( $_GET['schemapilot_template_action'] ) );
			$id     = isset( $_GET['template_id'] ) ? sanitize_key( wp_unslash( $_GET['template_id'] ) ) : '';
			$nonce  = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );

			if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION . ':' . $action . ':' . $id ) ) {
				return $this->message( 'error', __( 'Security check failed.', 'schemapilot' ) );
			}

			$repository = new TemplateRepository();

			if ( 'delete' === $action ) {
				return $repository->delete( $id )
					? $this->message( 'success', __( 'Template deleted.', 'schemapilot' ) )
					: $this->message( 'error', __( 'Template could not be deleted.', 'schemapilot' ) );
			}

			if ( 'duplicate' === $action ) {
				return $repository->duplicate( $id )
					? $this->message( 'success', __( 'Template duplicated.', 'schemapilot' ) )
					: $this->message( 'error', __( 'Template could not be duplicated.', 'schemapilot' ) );
			}
		}

		if ( ! isset( $_POST['schemapilot_save_template'] ) ) {
			return array();
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return $this->message( 'error', __( 'Security check failed.', 'schemapilot' ) );
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return $this->message( 'error', __( 'Security check failed.', 'schemapilot' ) );
		}

		$label       = isset( $_POST['template_label'] ) ? sanitize_text_field( wp_unslash( $_POST['template_label'] ) ) : '';
		$description = isset( $_POST['template_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['template_description'] ) ) : '';
		$json        = isset( $_POST['template_jsonld'] ) ? trim( wp_unslash( $_POST['template_jsonld'] ) ) : '';
		$template_id = isset( $_POST['template_id'] ) ? sanitize_key( wp_unslash( $_POST['template_id'] ) ) : '';
		$variables   = isset( $_POST['template_variables'] ) && is_array( $_POST['template_variables'] )
			? wp_unslash( $_POST['template_variables'] )
			: array();

		if ( '' === $label || '' === $json ) {
			return $this->message( 'error', __( 'Template name and JSON-LD are required.', 'schemapilot' ) );
		}

		$decoded = json_decode( $json, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			return $this->message( 'error', __( 'Template JSON-LD is not valid JSON.', 'schemapilot' ) );
		}

		( new TemplateRepository() )->save(
			array(
				'label'            => $label,
				'description'      => $description,
				'jsonld'           => $decoded,
				'custom_variables' => $variables,
			),
			$template_id
		);

		return $this->message( 'success', __( 'Template saved to the library.', 'schemapilot' ) );
	}

	private function render_editor( string $edit_id, ?array $template ): void {
		$template = is_array( $template ) ? $template : array();
		$jsonld   = ! empty( $template['jsonld'] ) ? $template['jsonld'] : array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Service',
			'@id'         => '{post_url}#service',
			'name'        => '{post_title}',
			'description' => '{post_excerpt}',
			'url'         => '{post_url}',
		);
		$variables = ! empty( $template['custom_variables'] ) && is_array( $template['custom_variables'] ) ? $template['custom_variables'] : array();

		echo '<div class="schemapilot-card schemapilot-template-builder">';
		echo '<div class="schemapilot-section-heading"><div><h2>' . esc_html( $edit_id ? __( 'Edit Custom Template', 'schemapilot' ) : __( 'Create Custom Template', 'schemapilot' ) ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Build a reusable schema template and optionally connect custom variables to post meta, WordPress options, taxonomies, or fixed values.', 'schemapilot' ) . '</p></div></div>';

		echo '<form method="post" id="schemapilot-template-form">';
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		echo '<input type="hidden" name="template_id" value="' . esc_attr( $edit_id ) . '">';

		echo '<div class="schemapilot-template-fields">';
		echo '<label><span>' . esc_html__( 'Template Name', 'schemapilot' ) . '</span><input type="text" class="regular-text" name="template_label" value="' . esc_attr( (string) ( $template['label'] ?? '' ) ) . '" required></label>';
		echo '<label><span>' . esc_html__( 'Description', 'schemapilot' ) . '</span><textarea name="template_description" rows="3">' . esc_textarea( (string) ( $template['description'] ?? '' ) ) . '</textarea></label>';
		echo '</div>';

		echo '<h3>' . esc_html__( 'JSON-LD Template', 'schemapilot' ) . '</h3>';
		echo '<textarea class="schemapilot-json-textarea" name="template_jsonld" id="schemapilot-template-jsonld" required>';
		echo esc_textarea( wp_json_encode( $jsonld, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		echo '</textarea>';

		$this->render_builtin_variables();
		$this->render_custom_variables( $variables );

		echo '<div class="schemapilot-template-builder-actions">';
		submit_button( $edit_id ? __( 'Update Template', 'schemapilot' ) : __( 'Save Template', 'schemapilot' ), 'primary', 'schemapilot_save_template', false );
		if ( $edit_id ) {
			echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=schemapilot-templates' ) ) . '">' . esc_html__( 'Cancel', 'schemapilot' ) . '</a>';
		}
		echo '</div>';
		echo '</form>';
		echo '</div>';
	}

	private function render_builtin_variables(): void {
		echo '<div class="schemapilot-variable-panel">';
		echo '<h3>' . esc_html__( 'Built-in Variables', 'schemapilot' ) . '</h3>';
		echo '<div class="schemapilot-variable-grid">';

		foreach ( ( new TemplateParser() )->get_available_variables() as $variable => $label ) {
			echo '<button type="button" class="schemapilot-variable-chip" data-variable="' . esc_attr( $variable ) . '" data-target="#schemapilot-template-jsonld"><code>' . esc_html( $variable ) . '</code><span>' . esc_html( $label ) . '</span></button>';
		}

		echo '</div></div>';
	}

	private function render_custom_variables( array $variables ): void {
		echo '<div class="schemapilot-custom-variables">';
		echo '<div class="schemapilot-section-heading"><div><h3>' . esc_html__( 'Custom Variables', 'schemapilot' ) . '</h3><p class="description">' . esc_html__( 'Example: create {service_price} and read it from a post meta key such as service_price.', 'schemapilot' ) . '</p></div>';
		echo '<button type="button" class="button" id="schemapilot-add-variable">' . esc_html__( 'Add Variable', 'schemapilot' ) . '</button></div>';
		echo '<div id="schemapilot-custom-variable-rows">';

		foreach ( $variables as $index => $variable ) {
			$this->render_variable_row( (int) $index, $variable );
		}

		echo '</div>';
		echo '<script type="text/html" id="schemapilot-variable-row-template">';
		$this->render_variable_row( '__INDEX__', array() );
		echo '</script>';
		echo '</div>';
	}

	private function render_variable_row( $index, array $variable ): void {
		$name   = (string) ( $variable['name'] ?? '' );
		$label  = (string) ( $variable['label'] ?? '' );
		$source = (string) ( $variable['source'] ?? 'post_meta' );
		$key    = (string) ( $variable['key'] ?? '' );
		$value  = (string) ( $variable['value'] ?? '' );
		$base   = 'template_variables[' . $index . ']';

		echo '<div class="schemapilot-custom-variable-row">';
		echo '<label><span>' . esc_html__( 'Variable', 'schemapilot' ) . '</span><div class="schemapilot-variable-name-wrap"><span>{</span><input type="text" name="' . esc_attr( $base . '[name]' ) . '" value="' . esc_attr( $name ) . '" placeholder="service_price"><span>}</span></div></label>';
		echo '<label><span>' . esc_html__( 'Label', 'schemapilot' ) . '</span><input type="text" name="' . esc_attr( $base . '[label]' ) . '" value="' . esc_attr( $label ) . '" placeholder="Service Price"></label>';
		echo '<label><span>' . esc_html__( 'Source', 'schemapilot' ) . '</span><select name="' . esc_attr( $base . '[source]' ) . '" class="schemapilot-variable-source">';
		foreach ( array( 'post_meta' => __( 'Post Meta', 'schemapilot' ), 'site_option' => __( 'Site Option', 'schemapilot' ), 'taxonomy' => __( 'Taxonomy Terms', 'schemapilot' ), 'static' => __( 'Static Value', 'schemapilot' ) ) as $source_key => $source_label ) {
			echo '<option value="' . esc_attr( $source_key ) . '" ' . selected( $source, $source_key, false ) . '>' . esc_html( $source_label ) . '</option>';
		}
		echo '</select></label>';
		echo '<label><span>' . esc_html__( 'Source Key', 'schemapilot' ) . '</span><input type="text" name="' . esc_attr( $base . '[key]' ) . '" value="' . esc_attr( $key ) . '" placeholder="meta_key / option_name / taxonomy"></label>';
		echo '<label><span>' . esc_html__( 'Static Value', 'schemapilot' ) . '</span><input type="text" name="' . esc_attr( $base . '[value]' ) . '" value="' . esc_attr( $value ) . '" placeholder="Used only for Static Value"></label>';
		echo '<button type="button" class="button-link-delete schemapilot-remove-variable">' . esc_html__( 'Remove', 'schemapilot' ) . '</button>';
		echo '</div>';
	}

	private function render_template_card( string $key, array $template ): void {
		$json    = wp_json_encode( $template['jsonld'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$builtin = ! empty( $template['builtin'] );

		echo '<div class="schemapilot-template-card">';
		echo '<div class="schemapilot-template-card-header"><div><h2>' . esc_html( $template['label'] ) . '</h2><p>' . esc_html( $template['description'] ) . '</p></div>';
		echo '<span class="schemapilot-badge">' . esc_html( $builtin ? __( 'Built-in', 'schemapilot' ) : __( 'Custom', 'schemapilot' ) ) . '</span></div>';
		echo '<textarea class="schemapilot-template-code" readonly>' . esc_textarea( $json ) . '</textarea>';

		if ( ! empty( $template['custom_variables'] ) ) {
			echo '<div class="schemapilot-template-variable-list">';
			foreach ( ( new TemplateParser() )->get_custom_variable_tokens( $template['custom_variables'] ) as $token => $label ) {
				echo '<code>' . esc_html( $token ) . '</code>';
			}
			echo '</div>';
		}

		echo '<div class="schemapilot-template-actions"><button type="button" class="button schemapilot-copy-template">' . esc_html__( 'Copy Template', 'schemapilot' ) . '</button>';

		if ( ! $builtin ) {
			$edit_url = add_query_arg( array( 'page' => 'schemapilot-templates', 'edit_template' => $key ), admin_url( 'admin.php' ) );
			$duplicate_url = wp_nonce_url( add_query_arg( array( 'page' => 'schemapilot-templates', 'schemapilot_template_action' => 'duplicate', 'template_id' => $key ), admin_url( 'admin.php' ) ), self::NONCE_ACTION . ':duplicate:' . $key );
			$delete_url = wp_nonce_url( add_query_arg( array( 'page' => 'schemapilot-templates', 'schemapilot_template_action' => 'delete', 'template_id' => $key ), admin_url( 'admin.php' ) ), self::NONCE_ACTION . ':delete:' . $key );
			echo '<a class="button" href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'schemapilot' ) . '</a>';
			echo '<a class="button" href="' . esc_url( $duplicate_url ) . '">' . esc_html__( 'Duplicate', 'schemapilot' ) . '</a>';
			echo '<a class="button button-link-delete" href="' . esc_url( $delete_url ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this template?', 'schemapilot' ) ) . '\');">' . esc_html__( 'Delete', 'schemapilot' ) . '</a>';
		}

		echo '</div></div>';
	}

	private function message( string $type, string $text ): array {
		return array( 'type' => $type, 'text' => $text );
	}
}
