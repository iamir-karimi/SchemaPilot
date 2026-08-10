<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\SchemaRepository;
use SchemaPilot\Schema\TemplateLibrary;
use SchemaPilot\Schema\TemplateParser;
use SchemaPilot\Schema\Validator;
use SchemaPilot\Storage\Options;

class BulkSchemaPage {

	private const NONCE_ACTION = 'schemapilot_bulk_schema';
	private const NONCE_NAME   = 'schemapilot_bulk_schema_nonce';

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$message     = $this->maybe_handle_submit();
		$filters     = $this->get_filters();
		$post_types  = $this->get_available_post_types();
		$taxonomies  = $this->get_taxonomies_for_post_type( $filters['post_type'] );
		$terms       = $this->get_terms_for_taxonomy( $filters['taxonomy'] );
		$items       = $this->get_items( $filters );

		AdminLayout::open(
			__( 'Bulk Schema', 'schemapilot' ),
			__( 'Filter content by post type and taxonomy, choose one or more schema templates, edit each schema, and apply them together.', 'schemapilot' ),
			'bulk'
		);

		if ( ! empty( $message ) ) {
			echo '<div class="notice notice-' . esc_attr( $message['type'] ) . ' is-dismissible"><p>' . esc_html( $message['text'] ) . '</p></div>';
		}

		$this->render_filters( $filters, $post_types, $taxonomies, $terms );

		echo '<div class="schemapilot-card schemapilot-bulk-main-card">';
		echo '<form method="post" id="schemapilot-bulk-form">';
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		echo '<input type="hidden" name="schemapilot_filter_post_type" value="' . esc_attr( $filters['post_type'] ) . '" />';
		echo '<input type="hidden" name="schemapilot_filter_taxonomy" value="' . esc_attr( $filters['taxonomy'] ) . '" />';
		echo '<input type="hidden" name="schemapilot_filter_term" value="' . esc_attr( (string) $filters['term_id'] ) . '" />';

		$this->render_items_selector( $items, $filters );
		$this->render_template_selector();
		$this->render_schema_editors();
		$this->render_variables_panel();

		echo '<div class="schemapilot-bulk-submit-bar">';
		submit_button( __( 'Apply Selected Schemas', 'schemapilot' ), 'primary', 'schemapilot_bulk_schema_submit', false );
		echo '<span class="description">' . esc_html__( 'Existing SchemaPilot schemas are preserved. New schemas are added to the same page.', 'schemapilot' ) . '</span>';
		echo '</div>';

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
			? array_values( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['schemapilot_post_ids'] ) ) ) ) )
			: array();

		$schema_blocks = isset( $_POST['schemapilot_schema_blocks'] ) && is_array( $_POST['schemapilot_schema_blocks'] )
			? wp_unslash( $_POST['schemapilot_schema_blocks'] )
			: array();

		if ( empty( $post_ids ) ) {
			return $this->message( 'error', __( 'Please select at least one content item.', 'schemapilot' ) );
		}

		if ( empty( $schema_blocks ) ) {
			return $this->message( 'error', __( 'Please select or add at least one schema.', 'schemapilot' ) );
		}

		$library    = ( new TemplateLibrary() )->all();
		$parser     = new TemplateParser();
		$validator  = new Validator();
		$repository = new SchemaRepository();
		$updated    = 0;
		$failed     = 0;
		$added      = 0;

		foreach ( $post_ids as $post_id ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				++$failed;
				continue;
			}

			$post_had_success = false;

			foreach ( $schema_blocks as $block_key => $template_json ) {
				$template_json = trim( (string) $template_json );

				if ( '' === $template_json ) {
					continue;
				}

				$source_key       = sanitize_key( (string) $block_key );
				$custom_variables = isset( $library[ $source_key ]['custom_variables'] ) && is_array( $library[ $source_key ]['custom_variables'] )
					? $library[ $source_key ]['custom_variables']
					: array();

				$jsonld     = $parser->parse_for_post( $template_json, $post_id, $custom_variables );
				$validation = $validator->validate_json_string( $jsonld );

				if ( ! empty( $validation['errors'] ) ) {
					continue;
				}

				$decoded = json_decode( $jsonld, true );

				if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
					continue;
				}

				$count = $this->store_decoded_schema(
					$repository,
					$post_id,
					$decoded,
					$source_key ?: 'manual'
				);

				if ( $count > 0 ) {
					$post_had_success = true;
					$added           += $count;
				}
			}

			if ( $post_had_success ) {
				++$updated;
			} else {
				++$failed;
			}
		}

		if ( 0 === $updated ) {
			return $this->message(
				'error',
				sprintf(
					/* translators: %d: failed item count. */
					__( 'No schemas were applied. Failed content items: %d.', 'schemapilot' ),
					$failed
				)
			);
		}

		return $this->message(
			'success',
			sprintf(
				/* translators: 1: schemas added, 2: updated items, 3: failed items. */
				__( '%1$d schema(s) added across %2$d content item(s). Failed items: %3$d.', 'schemapilot' ),
				$added,
				$updated,
				$failed
			)
		);
	}

	private function store_decoded_schema( SchemaRepository $repository, int $post_id, array $decoded, string $source_key ): int {
		$source = 'bulk_' . sanitize_key( $source_key );
		$count  = 0;

		if ( isset( $decoded['@graph'] ) && is_array( $decoded['@graph'] ) ) {
			foreach ( $decoded['@graph'] as $schema ) {
				if ( is_array( $schema ) && ! empty( $schema ) && '' !== $repository->add( $post_id, $schema, $source ) ) {
					++$count;
				}
			}

			return $count;
		}

		if ( array_is_list( $decoded ) ) {
			foreach ( $decoded as $schema ) {
				if ( is_array( $schema ) && ! empty( $schema ) && '' !== $repository->add( $post_id, $schema, $source ) ) {
					++$count;
				}
			}

			return $count;
		}

		return '' !== $repository->add( $post_id, $decoded, $source ) ? 1 : 0;
	}

	private function render_filters( array $filters, array $post_types, array $taxonomies, array $terms ): void {
		echo '<div class="schemapilot-card schemapilot-bulk-filter-card">';
		echo '<div class="schemapilot-section-heading">';
		echo '<div><h2>' . esc_html__( '1. Filter Content', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'First select a post type, then optionally narrow the list by taxonomy and category/term.', 'schemapilot' ) . '</p></div>';
		echo '</div>';

		echo '<form method="get" class="schemapilot-bulk-filter-form">';
		echo '<input type="hidden" name="page" value="schemapilot-bulk-schema" />';

		echo '<label><span>' . esc_html__( 'Post Type', 'schemapilot' ) . '</span>';
		echo '<select name="sp_post_type" id="schemapilot-filter-post-type">';
		foreach ( $post_types as $post_type => $label ) {
			echo '<option value="' . esc_attr( $post_type ) . '" ' . selected( $filters['post_type'], $post_type, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label>';

		echo '<label><span>' . esc_html__( 'Taxonomy', 'schemapilot' ) . '</span>';
		echo '<select name="sp_taxonomy" id="schemapilot-filter-taxonomy">';
		echo '<option value="">' . esc_html__( 'All taxonomies', 'schemapilot' ) . '</option>';
		foreach ( $taxonomies as $taxonomy => $label ) {
			echo '<option value="' . esc_attr( $taxonomy ) . '" ' . selected( $filters['taxonomy'], $taxonomy, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label>';

		echo '<label><span>' . esc_html__( 'Category / Term', 'schemapilot' ) . '</span>';
		echo '<select name="sp_term" id="schemapilot-filter-term" ' . ( empty( $filters['taxonomy'] ) ? 'disabled' : '' ) . '>';
		echo '<option value="0">' . esc_html__( 'All terms', 'schemapilot' ) . '</option>';
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			echo '<option value="' . esc_attr( (string) $term->term_id ) . '" ' . selected( $filters['term_id'], $term->term_id, false ) . '>' . esc_html( $term->name ) . ' (' . esc_html( (string) $term->count ) . ')</option>';
		}
		echo '</select></label>';

		echo '<div class="schemapilot-bulk-filter-action">';
		submit_button( __( 'Filter Content', 'schemapilot' ), 'secondary', '', false );
		echo '</div>';
		echo '</form>';
		echo '</div>';
	}

	private function render_items_selector( array $items, array $filters ): void {
		echo '<section class="schemapilot-bulk-step">';
		echo '<div class="schemapilot-section-heading"><div>';
		echo '<h2>' . esc_html__( '2. Select Content Items', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Only items matching the filters above are shown.', 'schemapilot' ) . '</p>';
		echo '</div><span class="schemapilot-bulk-count">' . esc_html( (string) count( $items ) ) . ' ' . esc_html__( 'items', 'schemapilot' ) . '</span></div>';

		echo '<div class="schemapilot-bulk-toolbar">';
		echo '<button type="button" class="button" id="schemapilot-select-all-items">' . esc_html__( 'Select All', 'schemapilot' ) . '</button>';
		echo '<button type="button" class="button" id="schemapilot-clear-all-items">' . esc_html__( 'Clear', 'schemapilot' ) . '</button>';
		echo '</div>';

		echo '<div class="schemapilot-bulk-list schemapilot-bulk-content-list">';

		if ( empty( $items ) ) {
			echo '<div class="schemapilot-empty-state"><strong>' . esc_html__( 'No content found.', 'schemapilot' ) . '</strong><p>' . esc_html__( 'Change the post type, taxonomy, or term filter and try again.', 'schemapilot' ) . '</p></div>';
		}

		foreach ( $items as $item ) {
			echo '<label class="schemapilot-bulk-item">';
			echo '<input type="checkbox" name="schemapilot_post_ids[]" value="' . esc_attr( (string) $item['id'] ) . '" />';
			echo '<span><strong>' . esc_html( $item['title'] ) . '</strong>';
			echo '<small>' . esc_html( $item['post_type_label'] ) . ' · #' . esc_html( (string) $item['id'] );
			if ( ! empty( $item['terms'] ) ) {
				echo ' · ' . esc_html( implode( ', ', $item['terms'] ) );
			}
			echo '</small></span>';
			echo '</label>';
		}

		echo '</div>';
		echo '</section>';
	}

	private function render_template_selector(): void {
		$templates = ( new TemplateLibrary() )->all();

		echo '<section class="schemapilot-bulk-step">';
		echo '<div class="schemapilot-section-heading"><div>';
		echo '<h2>' . esc_html__( '3. Select Schema Templates', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Select multiple templates if a page needs several schemas. Each selected template gets its own editable JSON-LD block.', 'schemapilot' ) . '</p>';
		echo '</div></div>';

		echo '<div class="schemapilot-bulk-template-grid" id="schemapilot-bulk-template-grid">';

		$parser = new TemplateParser();

		foreach ( $templates as $key => $template ) {
			$json             = wp_json_encode( $template['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$custom_tokens    = $parser->get_custom_variable_tokens( $template['custom_variables'] ?? array() );
			$custom_variables = wp_json_encode( $custom_tokens, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			echo '<label class="schemapilot-bulk-template-option">';
			echo '<input type="checkbox" class="schemapilot-bulk-template-checkbox" value="' . esc_attr( $key ) . '" data-label="' . esc_attr( $template['label'] ) . '" data-jsonld="' . esc_attr( (string) $json ) . '" data-custom-variables="' . esc_attr( (string) $custom_variables ) . '" />';
			echo '<span><strong>' . esc_html( $template['label'] ) . '</strong>';
			echo '<small>' . ( ! empty( $template['builtin'] ) ? esc_html__( 'Built-in template', 'schemapilot' ) : esc_html__( 'Custom template', 'schemapilot' ) ) . '</small></span>';
			echo '</label>';
		}

		echo '</div>';
		echo '<div class="schemapilot-bulk-template-actions">';
		echo '<button type="button" class="button button-secondary" id="schemapilot-add-manual-schema">' . esc_html__( 'Add Manual Schema', 'schemapilot' ) . '</button>';
		echo '</div>';
		echo '</section>';
	}

	private function render_schema_editors(): void {
		echo '<section class="schemapilot-bulk-step">';
		echo '<div class="schemapilot-section-heading"><div>';
		echo '<h2>' . esc_html__( '4. Review / Manual Edit', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Templates selected above appear here. Editing a block changes only this Bulk operation and does not modify the saved template.', 'schemapilot' ) . '</p>';
		echo '</div></div>';
		echo '<div id="schemapilot-bulk-schema-editors" class="schemapilot-bulk-schema-editors">';
		echo '<div class="schemapilot-empty-state" id="schemapilot-bulk-editor-empty"><strong>' . esc_html__( 'No schema selected yet.', 'schemapilot' ) . '</strong><p>' . esc_html__( 'Choose one or more templates above or add a manual schema.', 'schemapilot' ) . '</p></div>';
		echo '</div>';
		echo '</section>';
	}

	private function render_variables_panel(): void {
		$variables = ( new TemplateParser() )->get_available_variables();

		echo '<section class="schemapilot-variable-panel schemapilot-bulk-step">';
		echo '<h2>' . esc_html__( '5. Built-in Variables', 'schemapilot' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Click a variable to insert it into the currently focused schema editor.', 'schemapilot' ) . '</p>';
		echo '<div class="schemapilot-variable-grid">';

		foreach ( $variables as $variable => $label ) {
			echo '<button type="button" class="schemapilot-variable-chip" data-variable="' . esc_attr( $variable ) . '" data-target=".schemapilot-bulk-schema-textarea.is-active"><code>' . esc_html( $variable ) . '</code><span>' . esc_html( $label ) . '</span></button>';
		}

		echo '</div></section>';
	}

	private function get_filters(): array {
		$post_types = $this->get_available_post_types();
		$default    = array_key_first( $post_types ) ?: '';

		$post_type = isset( $_GET['sp_post_type'] )
			? sanitize_key( wp_unslash( $_GET['sp_post_type'] ) )
			: ( isset( $_POST['schemapilot_filter_post_type'] ) ? sanitize_key( wp_unslash( $_POST['schemapilot_filter_post_type'] ) ) : $default );

		if ( ! isset( $post_types[ $post_type ] ) ) {
			$post_type = $default;
		}

		$taxonomy = isset( $_GET['sp_taxonomy'] )
			? sanitize_key( wp_unslash( $_GET['sp_taxonomy'] ) )
			: ( isset( $_POST['schemapilot_filter_taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['schemapilot_filter_taxonomy'] ) ) : '' );

		$taxonomies = $this->get_taxonomies_for_post_type( $post_type );

		if ( '' !== $taxonomy && ! isset( $taxonomies[ $taxonomy ] ) ) {
			$taxonomy = '';
		}

		$term_id = isset( $_GET['sp_term'] )
			? absint( $_GET['sp_term'] )
			: ( isset( $_POST['schemapilot_filter_term'] ) ? absint( $_POST['schemapilot_filter_term'] ) : 0 );

		if ( $term_id > 0 && '' !== $taxonomy ) {
			$term = get_term( $term_id, $taxonomy );
			if ( ! $term instanceof \WP_Term ) {
				$term_id = 0;
			}
		} else {
			$term_id = 0;
		}

		return array(
			'post_type' => (string) $post_type,
			'taxonomy'  => $taxonomy,
			'term_id'   => $term_id,
		);
	}

	private function get_available_post_types(): array {
		$enabled = ( new Options() )->get_enabled_post_types();
		$result  = array();

		foreach ( $enabled as $post_type ) {
			$object = get_post_type_object( $post_type );
			if ( ! $object ) {
				continue;
			}
			$result[ $post_type ] = $object->labels->name ?: $post_type;
		}

		return $result;
	}

	private function get_taxonomies_for_post_type( string $post_type ): array {
		if ( '' === $post_type ) {
			return array();
		}

		$objects = get_object_taxonomies( $post_type, 'objects' );
		$result  = array();

		foreach ( $objects as $taxonomy => $object ) {
			if ( ! $object->public || ! $object->show_ui ) {
				continue;
			}
			$result[ $taxonomy ] = $object->labels->name ?: $taxonomy;
		}

		return $result;
	}

	private function get_terms_for_taxonomy( string $taxonomy ): array {
		if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		return is_wp_error( $terms ) ? array() : $terms;
	}

	private function get_items( array $filters ): array {
		if ( empty( $filters['post_type'] ) ) {
			return array();
		}

		$args = array(
			'post_type'              => $filters['post_type'],
			'post_status'            => 'publish',
			'posts_per_page'         => 500,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => true,
		);

		if ( ! empty( $filters['taxonomy'] ) && ! empty( $filters['term_id'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => $filters['taxonomy'],
					'field'    => 'term_id',
					'terms'    => array( $filters['term_id'] ),
				),
			);
		}

		$query  = new \WP_Query( $args );
		$items  = array();
		$object = get_post_type_object( $filters['post_type'] );
		$label  = $object ? $object->labels->singular_name : $filters['post_type'];

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$terms = array();
			if ( ! empty( $filters['taxonomy'] ) ) {
				$post_terms = wp_get_post_terms( $post->ID, $filters['taxonomy'], array( 'fields' => 'names' ) );
				$terms      = is_wp_error( $post_terms ) ? array() : $post_terms;
			}

			$items[] = array(
				'id'              => $post->ID,
				'title'           => get_the_title( $post ) ?: sprintf( __( '(no title) #%d', 'schemapilot' ), $post->ID ),
				'post_type_label' => $label,
				'terms'           => $terms,
			);
		}

		return $items;
	}

	private function message( string $type, string $text ): array {
		return array(
			'type' => $type,
			'text' => $text,
		);
	}
}
