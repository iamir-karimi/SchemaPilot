<?php

namespace SchemaPilot\Storage;

defined( 'ABSPATH' ) || exit;

class Options {

	public const OPTION_KEY = 'schemapilot_settings';

	public function get(): array {
		$options = get_option( self::OPTION_KEY, array() );

		return wp_parse_args( $options, $this->defaults() );
	}

	public function defaults(): array {
		return array(
            'enable_duplicate_warnings' => 1,
			'enable_auto_schema'         => 1,
			'enable_frontend_injection' => 1,
			'enabled_post_types'        => array( 'post', 'page', 'product' ),
			'enable_breadcrumb_schema'  => 1,
			'enable_organization_schema'=> 1,
			'ai_enabled'                => 0,
			'ai_provider'               => 'none',
			'openai_api_key'            => '',
			'openai_model'              => 'gpt-4o-mini',
		);
	}

	public function is_enabled( string $key ): bool {
		$options = $this->get();

		return ! empty( $options[ $key ] );
	}

	public function get_enabled_post_types(): array {
		$options = $this->get();

		if ( empty( $options['enabled_post_types'] ) || ! is_array( $options['enabled_post_types'] ) ) {
			return array( 'post', 'page' );
		}

		return array_map( 'sanitize_key', $options['enabled_post_types'] );
	}
}