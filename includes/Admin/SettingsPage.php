<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Storage\Options;

class SettingsPage {

	private Options $options;

	public function __construct() {
		$this->options = new Options();
	}

	public function register_settings(): void {
		register_setting(
			'schemapilot_settings_group',
			Options::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->options->defaults(),
			)
		);

		add_settings_section(
			'schemapilot_general_section',
			__( 'General Settings', 'schemapilot' ),
			array( $this, 'render_general_section' ),
			'schemapilot-settings'
		);

		add_settings_field(
			'enable_auto_schema',
			__( 'Auto Generate Schema', 'schemapilot' ),
			array( $this, 'render_auto_schema_field' ),
			'schemapilot-settings',
			'schemapilot_general_section'
		);

		add_settings_field(
			'enable_frontend_injection',
			__( 'Frontend Injection', 'schemapilot' ),
			array( $this, 'render_frontend_injection_field' ),
			'schemapilot-settings',
			'schemapilot_general_section'
		);

		add_settings_field(
			'enabled_post_types',
			__( 'Enabled Post Types', 'schemapilot' ),
			array( $this, 'render_post_types_field' ),
			'schemapilot-settings',
			'schemapilot_general_section'
		);

		add_settings_field(
			'enable_breadcrumb_schema',
			__( 'Breadcrumb Schema', 'schemapilot' ),
			array( $this, 'render_breadcrumb_field' ),
			'schemapilot-settings',
			'schemapilot_general_section'
		);

		add_settings_field(
			'enable_organization_schema',
			__( 'Organization Schema', 'schemapilot' ),
			array( $this, 'render_organization_field' ),
			'schemapilot-settings',
			'schemapilot_general_section'
		);

		add_settings_section(
			'schemapilot_ai_section',
			__( 'AI Settings', 'schemapilot' ),
			array( $this, 'render_ai_section' ),
			'schemapilot-settings'
		);

		add_settings_field(
			'ai_enabled',
			__( 'Enable AI', 'schemapilot' ),
			array( $this, 'render_ai_enabled_field' ),
			'schemapilot-settings',
			'schemapilot_ai_section'
		);

		add_settings_field(
			'openai_api_key',
			__( 'OpenAI API Key', 'schemapilot' ),
			array( $this, 'render_openai_api_key_field' ),
			'schemapilot-settings',
			'schemapilot_ai_section'
		);

		add_settings_field(
			'openai_model',
			__( 'OpenAI Model', 'schemapilot' ),
			array( $this, 'render_openai_model_field' ),
			'schemapilot-settings',
			'schemapilot_ai_section'
		);
        add_settings_field(
            'enable_duplicate_warnings',
            __( 'Duplicate Schema Warnings', 'schemapilot' ),
            array( $this, 'render_duplicate_warnings_field' ),
            'schemapilot-settings',
            'schemapilot_general_section'
        );
	}

	public function sanitize( array $input ): array {
		$defaults = $this->options->defaults();

		$post_types = array();

		if ( ! empty( $input['enabled_post_types'] ) && is_array( $input['enabled_post_types'] ) ) {
			foreach ( $input['enabled_post_types'] as $post_type ) {
				$post_type = sanitize_key( $post_type );

				if ( post_type_exists( $post_type ) ) {
					$post_types[] = $post_type;
				}
			}
		}

		return array(
			'enable_auto_schema'          => isset( $input['enable_auto_schema'] ) ? 1 : 0,
			'enable_frontend_injection'  => isset( $input['enable_frontend_injection'] ) ? 1 : 0,
			'enabled_post_types'         => ! empty( $post_types ) ? $post_types : array( 'post', 'page' ),
			'enable_breadcrumb_schema'   => isset( $input['enable_breadcrumb_schema'] ) ? 1 : 0,
			'enable_organization_schema' => isset( $input['enable_organization_schema'] ) ? 1 : 0,
			'ai_enabled'                 => isset( $input['ai_enabled'] ) ? 1 : 0,
			'ai_provider'                => 'openai',
			'openai_api_key'             => isset( $input['openai_api_key'] ) ? sanitize_text_field( $input['openai_api_key'] ) : '',
			'openai_model'               => isset( $input['openai_model'] ) ? sanitize_text_field( $input['openai_model'] ) : $defaults['openai_model'],
            'enable_duplicate_warnings' => isset( $input['enable_duplicate_warnings'] ) ? 1 : 0,
		);
	}

	public function render_general_section(): void {
		echo '<p>' . esc_html__( 'Control how SchemaPilot generates and injects JSON-LD schema.', 'schemapilot' ) . '</p>';
	}

	public function render_ai_section(): void {
		echo '<p>' . esc_html__( 'AI features are optional. SchemaPilot still works with rule-based detection when AI is disabled.', 'schemapilot' ) . '</p>';
	}

	public function render_auto_schema_field(): void {
		$options = $this->options->get();

		$this->checkbox(
			'enable_auto_schema',
			(int) $options['enable_auto_schema'],
			__( 'Automatically generate schema when no manual schema exists.', 'schemapilot' )
		);
	}
    public function render_duplicate_warnings_field(): void {
	$options = $this->options->get();

	$this->checkbox(
		'enable_duplicate_warnings',
		(int) $options['enable_duplicate_warnings'],
		__( 'Show warnings when other SEO or ecommerce plugins may output schema.', 'schemapilot' )
	);
}

	public function render_frontend_injection_field(): void {
		$options = $this->options->get();

		$this->checkbox(
			'enable_frontend_injection',
			(int) $options['enable_frontend_injection'],
			__( 'Inject JSON-LD schema into the frontend page head.', 'schemapilot' )
		);
	}

	public function render_breadcrumb_field(): void {
		$options = $this->options->get();

		$this->checkbox(
			'enable_breadcrumb_schema',
			(int) $options['enable_breadcrumb_schema'],
			__( 'Add BreadcrumbList schema to generated schema graph.', 'schemapilot' )
		);
	}

	public function render_organization_field(): void {
		$options = $this->options->get();

		$this->checkbox(
			'enable_organization_schema',
			(int) $options['enable_organization_schema'],
			__( 'Add Organization schema to generated schema graph.', 'schemapilot' )
		);
	}

	public function render_ai_enabled_field(): void {
		$options = $this->options->get();

		$this->checkbox(
			'ai_enabled',
			(int) $options['ai_enabled'],
			__( 'Enable AI-assisted schema suggestions.', 'schemapilot' )
		);
	}

	public function render_openai_api_key_field(): void {
		$options = $this->options->get();

		echo '<input type="password" class="regular-text" name="' . esc_attr( Options::OPTION_KEY ) . '[openai_api_key]" value="' . esc_attr( $options['openai_api_key'] ) . '" autocomplete="off" />';
		echo '<p class="description">' . esc_html__( 'Stored in WordPress options. For production, consider defining it via environment constants later.', 'schemapilot' ) . '</p>';
	}

	public function render_openai_model_field(): void {
		$options = $this->options->get();

		echo '<input type="text" class="regular-text" name="' . esc_attr( Options::OPTION_KEY ) . '[openai_model]" value="' . esc_attr( $options['openai_model'] ) . '" />';
	}

	public function render_post_types_field(): void {
		$options      = $this->options->get();
		$enabled      = isset( $options['enabled_post_types'] ) && is_array( $options['enabled_post_types'] ) ? $options['enabled_post_types'] : array();
		$post_types   = get_post_types( array( 'public' => true ), 'objects' );

		foreach ( $post_types as $post_type ) {
			echo '<label style="display:block;margin-bottom:6px;">';
			echo '<input type="checkbox" name="' . esc_attr( Options::OPTION_KEY ) . '[enabled_post_types][]" value="' . esc_attr( $post_type->name ) . '" ' . checked( in_array( $post_type->name, $enabled, true ), true, false ) . ' />';
			echo ' ' . esc_html( $post_type->labels->singular_name ) . ' <code>' . esc_html( $post_type->name ) . '</code>';
			echo '</label>';
		}
	}

	private function checkbox( string $key, int $checked, string $label ): void {
		echo '<label>';
		echo '<input type="checkbox" name="' . esc_attr( Options::OPTION_KEY ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( 1, $checked, false ) . ' />';
		echo ' ' . esc_html( $label );
		echo '</label>';
	}
}