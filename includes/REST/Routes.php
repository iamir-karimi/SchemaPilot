<?php

namespace SchemaPilot\REST;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\AI\ContentContextBuilder;
use SchemaPilot\AI\ProviderFactory;
use SchemaPilot\Schema\SchemaGenerator;
use SchemaPilot\Schema\Validator;
use SchemaPilot\Schema\SchemaFixer;
class Routes {

	private const META_KEY = '_schemapilot_jsonld';

	public function register(): void {
		register_rest_route(
			'schemapilot/v1',
			'/ai/analyze/(?P<post_id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'analyze' ),
				'permission_callback' => array( $this, 'can_edit_post' ),
				'args'                => $this->post_id_args(),
			)
		);

		register_rest_route(
			'schemapilot/v1',
			'/schema/generate/(?P<post_id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'generate_schema' ),
				'permission_callback' => array( $this, 'can_edit_post' ),
				'args'                => $this->post_id_args(),
			)
		);

		register_rest_route(
			'schemapilot/v1',
			'/schema/save/(?P<post_id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_schema' ),
				'permission_callback' => array( $this, 'can_edit_post' ),
				'args'                => $this->post_id_args(),
			)
		);

        register_rest_route(
        'schemapilot/v1',
        '/schema/fix/(?P<post_id>\d+)',
        array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'fix_schema' ),
            'permission_callback' => array( $this, 'can_edit_post' ),
            'args'                => $this->post_id_args(),
        )
    );
        }

	public function validate_post_id( $value ): bool {
		return is_numeric( $value ) && (int) $value > 0;
	}
    public function fix_schema( \WP_REST_Request $request ): \WP_REST_Response {
	$post_id = (int) $request->get_param( 'post_id' );
	$jsonld  = $request->get_param( 'jsonld' );

	if ( ! is_string( $jsonld ) || empty( trim( $jsonld ) ) ) {
		return $this->error_response( __( 'JSON-LD is empty.', 'schemapilot' ), 400 );
	}

	$result = ( new SchemaFixer() )->fix_for_post( wp_unslash( $jsonld ), $post_id );

	if ( empty( $result['success'] ) ) {
		return $this->error_response( $result['message'], 400 );
	}

	return new \WP_REST_Response( $result, 200 );
}

	public function can_edit_post( \WP_REST_Request $request ): bool {
		$post_id = (int) $request->get_param( 'post_id' );

		return current_user_can( 'edit_post', $post_id );
	}

	public function analyze( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = (int) $request->get_param( 'post_id' );

		$context = ( new ContentContextBuilder() )->build_for_post( $post_id );

		if ( empty( $context ) ) {
			return $this->error_response( __( 'Invalid post.', 'schemapilot' ), 404 );
		}

		$result = ProviderFactory::make()->generate( $context );

		return new \WP_REST_Response( $result, 200 );
	}

	public function generate_schema( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = (int) $request->get_param( 'post_id' );
		$schema  = ( new SchemaGenerator() )->generate_for_post( $post_id );

		if ( empty( $schema ) ) {
			return $this->error_response( __( 'Schema could not be generated.', 'schemapilot' ), 400 );
		}

		$jsonld = wp_json_encode(
			$schema,
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'jsonld'  => $jsonld,
			),
			200
		);
	}

	public function save_schema( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = (int) $request->get_param( 'post_id' );
		$jsonld  = $request->get_param( 'jsonld' );

		if ( ! is_string( $jsonld ) || empty( trim( $jsonld ) ) ) {
			return $this->error_response( __( 'JSON-LD is empty.', 'schemapilot' ), 400 );
		}

		$jsonld     = trim( wp_unslash( $jsonld ) );
		$validation = ( new Validator() )->validate_json_string( $jsonld );

		if ( ! empty( $validation['errors'] ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Validation failed.', 'schemapilot' ),
					'errors'  => $validation['errors'],
				),
				400
			);
		}

		update_post_meta( $post_id, self::META_KEY, $jsonld );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Schema saved.', 'schemapilot' ),
			),
			200
		);
	}

	private function post_id_args(): array {
		return array(
			'post_id' => array(
				'required'          => true,
				'validate_callback' => array( $this, 'validate_post_id' ),
			),
		);
	}

	private function error_response( string $message, int $status ): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'success' => false,
				'message' => $message,
			),
			$status
		);
	}
}