<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\TemplateParser;
use SchemaPilot\Schema\Validator;
use SchemaPilot\Storage\Options;

class BulkSchemaPage {

	private const META_KEY     = '_schemapilot_jsonld';
	private const NONCE_ACTION = 'schemapilot_bulk_schema';
	private const NONCE_NAME   = 'schemapilot_bulk_schema_nonce';

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$message = $this->maybe_handle_submit();

		AdminLayout::open(
			__( 'Bulk Schema', 'schemapilot' ),
			__( 'Create reusable JSON-LD templates and apply them to multiple content items with dynamic variables.', 'schemapilot' ),
			'bulk'
		);

		if ( ! empty( $message ) ) {
			echo '<div class="notice notice-' . esc_attr( $message['type'] ) . ' is-dismissible"><p>' . esc_html( $message['text'] ) . '</p></div>';
		}

		echo '<div class="schemapilot-card">';
		echo '<form method="post">';
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$this->render_items_selector();
		$this->render_schema_editor();
		$this->render_variables_panel();

		echo '<p>';
		submit_button( __( 'Apply Schema Template', 'schemapilot' ), 'primary', 'schemapilot_bulk_schema_submit', false );
		echo '</p>';

		echo '</form>';
		echo '</div>';

		AdminLayout::close();
	}

	private function maybe_handle_submit(): array {
		if ( ! isset( $_POST['schemapilot_bulk_schema_submit'] ) ) {
			return array();
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return $this->message( 'error', __( 'Security check failed.', 'schemapilot' ) );
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return $this->message( 'error', __( 'Security check failed.', 'schemapilot' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->message( 'error', __( 'You do not have permission to perform this action.', 'schemapilot' ) );
		}

		$post_ids = isset( $_POST['schemapilot_post_ids'] ) && is_array( $_POST['schemapilot_post_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['schemapilot_post_ids'] ) )
			: array();

		$template = isset( $_POST['schemapilot_bulk_jsonld'] )
			? trim( wp_unslash( $_POST['schemapilot_bulk_jsonld'] ) )
			: '';

		if ( empty( $post_ids ) ) {
			return $this->message( 'error', __( 'Please select at least one content item.', 'schemapilot' ) );
		}

		if ( empty( $template ) ) {
			return $this->message( 'error', __( 'JSON-LD template cannot be empty.', 'schemapilot' ) );
		}

		$updated        = 0;
		$failed         = 0;
		$template_parser = new TemplateParser();
		$validator      = new Validator();

		foreach ( $post_ids as $post_id ) {
			if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
				++$failed;
				continue;
			}

			$jsonld     = $template_parser->parse_for_post( $template, $post_id );
			$validation = $validator->validate_json_string( $jsonld );

			if ( ! empty( $validation['errors'] ) ) {
				++$failed;
				continue;
			}

			update_post_meta( $post_id, self::META_KEY, $jsonld );
			++$updated;
		}

		if ( 0 === $updated ) {
			return $this->message(
				'error',
				sprintf(
					/* translators: %d: failed item count. */
					__( 'No schemas were applied. Failed items: %d.', 'schemapilot' ),
					$failed
				)
			);
		}

		return $this->message(
			'success',
			sprintf(
				/* translators: 1: updated count, 2: failed count. */
				__( 'Schema template applied to %1$d item(s). Failed: %2$d.', 'schemapilot' ),
				$updated,
				$failed
			)
		);
	}

	private function render_items_selector(): void {
		$items = $this->get_items();

		echo '<h2>' . esc_html__( 'Select Content Items', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Choose the pages, posts, or products where this schema template should be saved and injected.', 'schemapilot' ) . '</p>';

		echo '<div class="schemapilot-bulk-toolbar">';
		echo '<button type="button" class="button" id="schemapilot-select-all-items">' . esc_html__( 'Select All', 'schemapilot' ) . '</button>';
		echo '<button type="button" class="button" id="schemapilot-clear-all-items">' . esc_html__( 'Clear', 'schemapilot' ) . '</button>';
		echo '</div>';

		echo '<div class="schemapilot-bulk-list">';

		if ( empty( $items ) ) {
			echo '<p>' . esc_html__( 'No published items found for enabled post types.', 'schemapilot' ) . '</p>';
		}

		foreach ( $items as $item ) {
			echo '<label class="schemapilot-bulk-item">';
			echo '<input type="checkbox" name="schemapilot_post_ids[]" value="' . esc_attr( (string) $item['id'] ) . '" />';
			echo '<span>';
			echo '<strong>' . esc_html( $item['title'] ) . '</strong>';
			echo '<small>' . esc_html( $item['post_type'] ) . ' · ' . esc_html( $item['status'] ) . '</small>';
			echo '</span>';
			echo '</label>';
		}

		echo '</div>';
	}

	private function render_schema_editor(): void {
		$example = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Service',
			'@id'         => '{post_url}#service',
			'name'        => '{post_title}',
			'description' => '{post_excerpt}',
			'url'         => '{post_url}',
			'provider'    => array(
				'@type' => 'Organization',
				'name'  => '{site_name}',
				'url'   => '{site_url}',
			),
		);

		echo '<h2>' . esc_html__( 'JSON-LD Template', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Use dynamic variables like {post_title}, {post_url}, and {site_name}. They will be replaced for each selected item.', 'schemapilot' ) . '</p>';

		echo '<textarea class="schemapilot-json-textarea" name="schemapilot_bulk_jsonld" id="schemapilot-bulk-jsonld">';
		echo esc_textarea(
			wp_json_encode(
				$example,
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			)
		);
		echo '</textarea>';
	}

	private function render_variables_panel(): void {
		$variables = ( new TemplateParser() )->get_available_variables();

		echo '<div class="schemapilot-variable-panel">';
		echo '<h2>' . esc_html__( 'Available Variables', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Click a variable to copy it, then paste it into your JSON-LD template.', 'schemapilot' ) . '</p>';

		echo '<div class="schemapilot-variable-grid">';

		foreach ( $variables as $variable => $label ) {
			echo '<button type="button" class="schemapilot-variable-chip" data-variable="' . esc_attr( $variable ) . '">';
			echo '<code>' . esc_html( $variable ) . '</code>';
			echo '<span>' . esc_html( $label ) . '</span>';
			echo '</button>';
		}

		echo '</div>';
		echo '</div>';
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

		$items = array();

		while ( $query->have_posts() ) {
			$query->the_post();

			$post = get_post();

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$items[] = array(
				'id'        => $post->ID,
				'title'     => get_the_title( $post ),
				'post_type' => $post->post_type,
				'status'    => get_post_status( $post ),
			);
		}

		wp_reset_postdata();

		return $items;
	}

	private function message( string $type, string $text ): array {
		return array(
			'type' => $type,
			'text' => $text,
		);
	}
}