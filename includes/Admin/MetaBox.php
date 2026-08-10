<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\DuplicateDetector;
use SchemaPilot\Schema\SchemaCollection;
use SchemaPilot\Schema\SchemaGenerator;
use SchemaPilot\Schema\SchemaGraphBuilder;
use SchemaPilot\Schema\SchemaPreview;
use SchemaPilot\Schema\SchemaRepository;
use SchemaPilot\Schema\SchemaScore;
use SchemaPilot\Schema\Validator;
use SchemaPilot\Storage\Options;

class MetaBox {

	private const NONCE_ACTION = 'schemapilot_save_schema';
	private const NONCE_NAME   = 'schemapilot_nonce';

	public function register(): void {
		$post_types = apply_filters(
			'schemapilot_supported_post_types',
			( new Options() )->get_enabled_post_types()
		);

		foreach ( $post_types as $post_type ) {
			if ( ! post_type_exists( $post_type ) ) {
				continue;
			}

			add_meta_box(
				'schemapilot_schema_box',
				__( 'SchemaPilot JSON-LD', 'schemapilot' ),
				array( $this, 'render' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	public function render( \WP_Post $post ): void {
		wp_nonce_field(
			self::NONCE_ACTION,
			self::NONCE_NAME
		);

		$repository = new SchemaRepository();
		$collection = $repository->get_collection( $post->ID );

		if ( $collection->is_empty() ) {
			$generated = ( new SchemaGenerator() )
				->generate_for_post( $post->ID );

			if ( ! empty( $generated ) ) {
				$collection->add(
					$generated,
					'auto'
				);
			}
		}

		$graph = ( new SchemaGraphBuilder() )
			->build_from_collection( $collection );

		$saved_schema = wp_json_encode(
			$graph,
			JSON_PRETTY_PRINT |
			JSON_UNESCAPED_SLASHES |
			JSON_UNESCAPED_UNICODE
		);

		if ( ! is_string( $saved_schema ) ) {
			$saved_schema = '';
		}

		$validation = ( new Validator() )
			->validate_json_string( $saved_schema );

		$options = ( new Options() )->get();

		if ( ! empty( $options['enable_duplicate_warnings'] ) ) {
			$this->render_duplicate_warnings();
		}

		echo '<div class="schemapilot-editor-box">';

		echo '<div class="schemapilot-editor-toolbar">';

		echo '<p><strong>';
		echo esc_html__(
			'Review, edit, and save one or multiple JSON-LD schemas for this content.',
			'schemapilot'
		);
		echo '</strong></p>';

		echo '<button type="button" class="button button-secondary" id="schemapilot-ai-analyze" data-post-id="';
		echo esc_attr( (string) $post->ID );
		echo '">';
		echo esc_html__(
			'Analyze with AI',
			'schemapilot'
		);
		echo '</button>';

		echo ' ';

		echo '<button type="button" class="button button-secondary" id="schemapilot-auto-fix" data-post-id="';
		echo esc_attr( (string) $post->ID );
		echo '">';
		echo esc_html__(
			'Auto Fix',
			'schemapilot'
		);
		echo '</button>';

		echo '</div>';

		echo '<p id="schemapilot-ai-status"></p>';

		$this->render_schema_summary( $collection );

		echo '<textarea class="schemapilot-json-textarea" name="schemapilot_jsonld">';
		echo esc_textarea( $saved_schema );
		echo '</textarea>';

		echo '<p class="description">';
		echo esc_html__(
			'You can add multiple schema objects inside @graph. Each object will be stored independently by SchemaPilot.',
			'schemapilot'
		);
		echo '</p>';

		echo '<p>';

		echo '<label>';

		echo '<input type="checkbox" name="schemapilot_delete_schema" value="1" />';

		echo ' ';

		echo esc_html__(
			'Delete all SchemaPilot schemas for this post',
			'schemapilot'
		);

		echo '</label>';

		echo '</p>';

		echo '</div>';

		$this->render_validation_result( $validation );

		$preview = ( new SchemaPreview() )
			->build( $saved_schema );

		$score = ( new SchemaScore() )
			->calculate( $saved_schema );

		$this->render_preview( $preview );
		$this->render_score( $score );
	}

	public function save( int $post_id ): void {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field(
			wp_unslash(
				$_POST[ self::NONCE_NAME ]
			)
		);

		if (
			! wp_verify_nonce(
				$nonce,
				self::NONCE_ACTION
			)
		) {
			return;
		}

		if (
			defined( 'DOING_AUTOSAVE' ) &&
			DOING_AUTOSAVE
		) {
			return;
		}

		if (
			wp_is_post_revision( $post_id ) ||
			wp_is_post_autosave( $post_id )
		) {
			return;
		}

		if (
			! current_user_can(
				'edit_post',
				$post_id
			)
		) {
			return;
		}

		$repository = new SchemaRepository();

		if ( isset( $_POST['schemapilot_delete_schema'] ) ) {
			$repository->delete_all( $post_id );

			return;
		}

		if ( ! isset( $_POST['schemapilot_jsonld'] ) ) {
			return;
		}

		$jsonld = trim(
			wp_unslash(
				$_POST['schemapilot_jsonld']
			)
		);

		if ( empty( $jsonld ) ) {
			$repository->delete_all( $post_id );

			return;
		}

		$validation = ( new Validator() )
			->validate_json_string( $jsonld );

		if ( ! empty( $validation['errors'] ) ) {
			return;
		}

		$decoded = json_decode(
			$jsonld,
			true
		);

		if (
			JSON_ERROR_NONE !== json_last_error() ||
			! is_array( $decoded )
		) {
			return;
		}

		$schemas = $this->extract_schemas(
			$decoded
		);

		if ( empty( $schemas ) ) {
			return;
		}

		$collection = new SchemaCollection();

		foreach ( $schemas as $schema ) {
			$collection->add(
				$schema,
				'manual'
			);
		}

		$repository->save_collection(
			$post_id,
			$collection
		);

		/*
		 * Keep the legacy meta key synchronized temporarily.
		 *
		 * Other SchemaPilot modules in the current version still read
		 * _schemapilot_jsonld. This prevents Bulk, Validation Report,
		 * Suggestions and REST workflows from breaking while they are
		 * migrated to SchemaRepository.
		 */
		update_post_meta(
			$post_id,
			SchemaRepository::LEGACY_META_KEY,
			$jsonld
		);
	}

	private function extract_schemas( array $data ): array {
		if (
			isset( $data['@graph'] ) &&
			is_array( $data['@graph'] )
		) {
			$schemas = array();

			foreach ( $data['@graph'] as $schema ) {
				if (
					! is_array( $schema ) ||
					empty( $schema )
				) {
					continue;
				}

				$schemas[] = $schema;
			}

			return $schemas;
		}

		if ( array_is_list( $data ) ) {
			$schemas = array();

			foreach ( $data as $schema ) {
				if (
					! is_array( $schema ) ||
					empty( $schema )
				) {
					continue;
				}

				$schemas[] = $schema;
			}

			return $schemas;
		}

		return array( $data );
	}

	private function render_schema_summary(
		SchemaCollection $collection
	): void {
		$schemas = $collection->all();

		if ( empty( $schemas ) ) {
			return;
		}

		echo '<div class="schemapilot-validation-box">';

		echo '<strong>';

		echo esc_html(
			sprintf(
				_n(
					'%d schema attached to this content',
					'%d schemas attached to this content',
					count( $schemas ),
					'schemapilot'
				),
				count( $schemas )
			)
		);

		echo '</strong>';

		echo '<ul>';

		foreach ( $schemas as $schema ) {
			$type = ! empty( $schema['type'] )
				? $schema['type']
				: 'Unknown';

			$source = ! empty( $schema['source'] )
				? $schema['source']
				: 'manual';

			echo '<li>';

			echo '<strong>';
			echo esc_html( $type );
			echo '</strong>';

			echo ' — ';

			echo esc_html(
				sprintf(
					__( 'Source: %s', 'schemapilot' ),
					$source
				)
			);

			echo '</li>';
		}

		echo '</ul>';

		echo '</div>';
	}

	private function render_duplicate_warnings(): void {
		$warnings = ( new DuplicateDetector() )
			->detect();

		if ( empty( $warnings ) ) {
			return;
		}

		echo '<div class="schemapilot-validation-box is-warning">';

		echo '<strong>';
		echo esc_html__(
			'Potential Duplicate Schema',
			'schemapilot'
		);
		echo '</strong>';

		echo '<ul>';

		foreach ( $warnings as $warning ) {
			echo '<li>';
			echo esc_html( $warning );
			echo '</li>';
		}

		echo '</ul>';

		echo '</div>';
	}

	private function render_preview(
		array $preview
	): void {
		if ( empty( $preview['valid'] ) ) {
			return;
		}

		echo '<div class="schemapilot-preview-box">';

		echo '<strong>';
		echo esc_html__(
			'Schema Preview',
			'schemapilot'
		);
		echo '</strong>';

		if ( ! empty( $preview['type'] ) ) {
			echo '<p><strong>';
			echo esc_html__(
				'Type:',
				'schemapilot'
			);
			echo '</strong> ';
			echo esc_html( $preview['type'] );
			echo '</p>';
		}

		if (
			! empty(
				$preview['summary']['name']
			)
		) {
			echo '<p><strong>';
			echo esc_html__(
				'Name:',
				'schemapilot'
			);
			echo '</strong> ';
			echo esc_html(
				$preview['summary']['name']
			);
			echo '</p>';
		}

		if (
			! empty(
				$preview['summary']['url']
			)
		) {
			echo '<p><strong>';
			echo esc_html__(
				'URL:',
				'schemapilot'
			);
			echo '</strong> ';
			echo esc_html(
				$preview['summary']['url']
			);
			echo '</p>';
		}

		if ( ! empty( $preview['missing'] ) ) {
			echo '<p><strong>';
			echo esc_html__(
				'Missing:',
				'schemapilot'
			);
			echo '</strong></p>';

			echo '<ul>';

			foreach (
				$preview['missing'] as $field
			) {
				echo '<li>';
				echo esc_html( $field );
				echo '</li>';
			}

			echo '</ul>';
		}

		echo '</div>';
	}

	private function render_score(
		array $score
	): void {
		echo '<div class="schemapilot-score-box">';

		echo '<div class="schemapilot-score-circle schemapilot-score-';
		echo esc_attr( $score['class'] );
		echo '">';

		echo '<strong>';
		echo esc_html(
			(string) $score['score']
		);
		echo '</strong>';

		echo '<span>/100</span>';

		echo '</div>';

		echo '<div class="schemapilot-score-content">';

		echo '<strong>';
		echo esc_html( $score['label'] );
		echo '</strong>';

		echo '<p>';
		echo esc_html__(
			'Schema quality score based on validation errors, warnings, and missing important fields.',
			'schemapilot'
		);
		echo '</p>';

		echo '<div class="schemapilot-score-meta">';

		echo '<span>';
		echo esc_html(
			sprintf(
				__( '%d errors', 'schemapilot' ),
				$score['errors']
			)
		);
		echo '</span>';

		echo '<span>';
		echo esc_html(
			sprintf(
				__( '%d warnings', 'schemapilot' ),
				$score['warnings']
			)
		);
		echo '</span>';

		echo '<span>';
		echo esc_html(
			sprintf(
				__(
					'%d missing fields',
					'schemapilot'
				),
				$score['missing']
			)
		);
		echo '</span>';

		echo '</div>';

		echo '</div>';

		echo '</div>';
	}

	private function render_validation_result(
		array $validation
	): void {
		if ( ! empty( $validation['errors'] ) ) {
			echo '<div class="schemapilot-validation-box is-error">';

			echo '<strong>';
			echo esc_html__(
				'Errors',
				'schemapilot'
			);
			echo '</strong>';

			echo '<ul>';

			foreach (
				$validation['errors'] as $error
			) {
				echo '<li>';
				echo esc_html( $error );
				echo '</li>';
			}

			echo '</ul>';

			echo '</div>';

			return;
		}

		echo '<div class="schemapilot-validation-box">';

		echo '<strong>';
		echo esc_html__(
			'JSON-LD is valid.',
			'schemapilot'
		);
		echo '</strong>';

		if ( ! empty( $validation['warnings'] ) ) {
			echo '<p><strong>';
			echo esc_html__(
				'Warnings',
				'schemapilot'
			);
			echo '</strong></p>';

			echo '<ul>';

			foreach (
				$validation['warnings'] as $warning
			) {
				echo '<li>';
				echo esc_html( $warning );
				echo '</li>';
			}

			echo '</ul>';
		}

		echo '</div>';
	}
}