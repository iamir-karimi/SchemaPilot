<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Schema\SchemaGenerator;
use SchemaPilot\Schema\Validator;
use SchemaPilot\Storage\Options;
use SchemaPilot\Schema\DuplicateDetector;
use SchemaPilot\Schema\SchemaPreview;
use SchemaPilot\Schema\SchemaScore;

class MetaBox {

	private const META_KEY     = '_schemapilot_jsonld';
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
    private function render_duplicate_warnings(): void {
	$warnings = ( new DuplicateDetector() )->detect();

	if ( empty( $warnings ) ) {
		return;
	}

	echo '<div class="schemapilot-validation-box is-warning">';
	echo '<strong>' . esc_html__( 'Potential Duplicate Schema', 'schemapilot' ) . '</strong>';
	echo '<ul>';

	foreach ( $warnings as $warning ) {
		echo '<li>' . esc_html( $warning ) . '</li>';
	}

	echo '</ul>';
	echo '</div>';
}

	public function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$saved_schema = get_post_meta( $post->ID, self::META_KEY, true );

		if ( empty( $saved_schema ) ) {
			$saved_schema = wp_json_encode(
				( new SchemaGenerator() )->generate_for_post( $post->ID ),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			);
		}

		$validation = ( new Validator() )->validate_json_string( $saved_schema );
        $options = ( new Options() )->get();

        if ( ! empty( $options['enable_duplicate_warnings'] ) ) {
            $this->render_duplicate_warnings();
        }

            echo '<div class="schemapilot-editor-box">';
            echo '<div class="schemapilot-editor-toolbar">';
            echo '<p><strong>' . esc_html__( 'Review, edit, and save JSON-LD schema for this content.', 'schemapilot' ) . '</strong></p>';
            echo '<button type="button" class="button button-secondary" id="schemapilot-ai-analyze" data-post-id="' . esc_attr( (string) $post->ID ) . '">';
            echo esc_html__( 'Analyze with AI', 'schemapilot' );
            echo ' ';
            echo '<button type="button" class="button button-secondary" id="schemapilot-auto-fix" data-post-id="' . esc_attr( (string) $post->ID ) . '">';
            echo esc_html__( 'Auto Fix', 'schemapilot' );
            echo '</button>';
            echo '</button>';
            echo '</div>';

            echo '<p id="schemapilot-ai-status"></p>';

            echo '<textarea class="schemapilot-json-textarea" name="schemapilot_jsonld">';
            echo esc_textarea( $saved_schema );
            echo '</textarea>';

            echo '<p>';
            echo '<label>';
            echo '<input type="checkbox" name="schemapilot_delete_schema" value="1" />';
            echo ' ' . esc_html__( 'Delete saved manual schema for this post', 'schemapilot' );
            echo '</label>';
            echo '</p>';
            echo '</div>';

		$this->render_validation_result( $validation );
        $preview = ( new SchemaPreview() )->build( $saved_schema );
        $score = ( new SchemaScore() )->calculate( $saved_schema );
        $this->render_preview( $preview );
        $this->render_score( $score );
	}
private function render_preview( array $preview ): void {
	if ( empty( $preview['valid'] ) ) {
		return;
	}

	echo '<div class="schemapilot-preview-box">';
	echo '<strong>Schema Preview</strong>';

	echo '<p><strong>Type:</strong> ' . esc_html( $preview['type'] ) . '</p>';

	if ( ! empty( $preview['summary']['name'] ) ) {
		echo '<p><strong>Name:</strong> ' . esc_html( $preview['summary']['name'] ) . '</p>';
	}

	if ( ! empty( $preview['summary']['url'] ) ) {
		echo '<p><strong>URL:</strong> ' . esc_html( $preview['summary']['url'] ) . '</p>';
	}

	if ( ! empty( $preview['missing'] ) ) {
		echo '<p><strong>Missing:</strong></p><ul>';

		foreach ( $preview['missing'] as $field ) {
			echo '<li>' . esc_html( $field ) . '</li>';
		}

		echo '</ul>';
	}

	echo '</div>';
}
	public function save( int $post_id ): void {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['schemapilot_delete_schema'] ) ) {
			delete_post_meta( $post_id, self::META_KEY );
			return;
		}

		if ( ! isset( $_POST['schemapilot_jsonld'] ) ) {
			return;
		}

		$jsonld = trim( wp_unslash( $_POST['schemapilot_jsonld'] ) );

		if ( empty( $jsonld ) ) {
			delete_post_meta( $post_id, self::META_KEY );
			return;
		}

		$validation = ( new Validator() )->validate_json_string( $jsonld );

		if ( ! empty( $validation['errors'] ) ) {
			return;
		}

		update_post_meta( $post_id, self::META_KEY, $jsonld );
	}
        private function render_score( array $score ): void {
            echo '<div class="schemapilot-score-box">';
            echo '<div class="schemapilot-score-circle schemapilot-score-' . esc_attr( $score['class'] ) . '">';
            echo '<strong>' . esc_html( (string) $score['score'] ) . '</strong>';
            echo '<span>/100</span>';
            echo '</div>';

            echo '<div class="schemapilot-score-content">';
            echo '<strong>' . esc_html( $score['label'] ) . '</strong>';
            echo '<p>' . esc_html__( 'Schema quality score based on validation errors, warnings, and missing important fields.', 'schemapilot' ) . '</p>';

            echo '<div class="schemapilot-score-meta">';
            echo '<span>' . esc_html( sprintf( __( '%d errors', 'schemapilot' ), $score['errors'] ) ) . '</span>';
            echo '<span>' . esc_html( sprintf( __( '%d warnings', 'schemapilot' ), $score['warnings'] ) ) . '</span>';
            echo '<span>' . esc_html( sprintf( __( '%d missing fields', 'schemapilot' ), $score['missing'] ) ) . '</span>';
            echo '</div>';

            echo '</div>';
            echo '</div>';
        }
        private function render_validation_result( array $validation ): void {
            if ( ! empty( $validation['errors'] ) ) {
                echo '<div class="schemapilot-validation-box is-error">';
                echo '<strong>' . esc_html__( 'Errors', 'schemapilot' ) . '</strong>';
                echo '<ul>';

                foreach ( $validation['errors'] as $error ) {
                    echo '<li>' . esc_html( $error ) . '</li>';
                }

                echo '</ul>';
                echo '</div>';

                return;
            }

            echo '<div class="schemapilot-validation-box">';
            echo '<strong>' . esc_html__( 'JSON-LD is valid.', 'schemapilot' ) . '</strong>';

            if ( ! empty( $validation['warnings'] ) ) {
                echo '<p><strong>' . esc_html__( 'Warnings', 'schemapilot' ) . '</strong></p>';
                echo '<ul>';

                foreach ( $validation['warnings'] as $warning ) {
                    echo '<li>' . esc_html( $warning ) . '</li>';
                }

                echo '</ul>';
            }

            echo '</div>';
        }
}
