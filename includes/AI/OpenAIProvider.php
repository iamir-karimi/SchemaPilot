<?php

namespace SchemaPilot\AI;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Storage\Options;

class OpenAIProvider implements ProviderInterface {

	private string $api_key;
	private string $model;

	public function __construct() {
		$options       = ( new Options() )->get();
		$this->api_key = $options['openai_api_key'] ?? '';
		$this->model   = $options['openai_model'] ?? 'gpt-4o-mini';
	}

	public function analyze( array $context ): array {
		return $this->request(
			$this->system_prompt(),
			$this->build_analysis_prompt( $context )
		);
	}

	public function generate( array $context ): array {
		return $this->request(
			$this->system_prompt(),
			$this->build_generation_prompt( $context )
		);
	}

	public function validate( array $schema ): array {
		return $this->request(
			$this->system_prompt(),
			$this->build_validation_prompt( $schema )
		);
	}

	private function request( string $system_prompt, string $user_prompt ): array {
		if ( empty( $this->api_key ) ) {
			return array(
				'success' => false,
				'error'   => __( 'Missing OpenAI API key.', 'schemapilot' ),
			);
		}

		$response = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'       => $this->model,
						'temperature' => 0.1,
						'messages'    => array(
							array(
								'role'    => 'system',
								'content' => $system_prompt,
							),
							array(
								'role'    => 'user',
								'content' => $user_prompt,
							),
						),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $status_code ) {
			return array(
				'success' => false,
				'error'   => $body['error']['message'] ?? __( 'OpenAI request failed.', 'schemapilot' ),
			);
		}

		$content = $body['choices'][0]['message']['content'] ?? '';

		if ( empty( $content ) ) {
			return array(
				'success' => false,
				'error'   => __( 'OpenAI returned an empty response.', 'schemapilot' ),
			);
		}

		$parsed = $this->parse_json_response( $content );

		if ( null === $parsed ) {
			return array(
				'success' => false,
				'error'   => __( 'AI response was not valid JSON.', 'schemapilot' ),
				'raw'     => $content,
			);
		}

		return array(
			'success' => true,
			'data'    => $parsed,
		);
	}

	private function parse_json_response( string $content ): ?array {
		$content = trim( $content );
		$content = preg_replace( '/^```json\s*/i', '', $content );
		$content = preg_replace( '/^```\s*/', '', $content );
		$content = preg_replace( '/\s*```$/', '', $content );

		$data = json_decode( $content, true );

		return is_array( $data ) ? $data : null;
	}

	private function system_prompt(): string {
		return 'You are a WordPress structured data expert. Return strict JSON only. Do not invent facts. If data is missing, return it inside missing_fields or warnings. Generate Schema.org JSON-LD compatible with Google structured data quality guidelines.';
	}

	private function build_analysis_prompt( array $context ): string {
		return 'Analyze this WordPress content and suggest schema. Return JSON with keys: primary_schema, secondary_schemas, confidence, detected_entities, missing_fields, risk_notes. Context: ' . wp_json_encode( $context );
	}

	private function build_generation_prompt( array $context ): string {
		return 'Generate JSON-LD for this WordPress content. Return JSON with keys: jsonld, field_sources, warnings. Context: ' . wp_json_encode( $context );
	}

	private function build_validation_prompt( array $schema ): string {
		return 'Validate this JSON-LD. Return JSON with keys: errors, warnings, suggestions. Schema: ' . wp_json_encode( $schema );
	}
}