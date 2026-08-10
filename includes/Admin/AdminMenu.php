<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

class AdminMenu {

	private SettingsPage $settings_page;
	private DashboardPage $dashboard_page;
	private SuggestionsPage $suggestions_page;
	private BulkSchemaPage $bulk_schema_page;
	private TemplatesPage $templates_page;
	private ValidationReportPage $validation_report_page;

	public function __construct() {
		$this->settings_page          = new SettingsPage();
		$this->dashboard_page         = new DashboardPage();
		$this->suggestions_page       = new SuggestionsPage();
		$this->bulk_schema_page       = new BulkSchemaPage();
		$this->templates_page         = new TemplatesPage();
		$this->validation_report_page = new ValidationReportPage();

		add_action( 'admin_init', array( $this->settings_page, 'register_settings' ) );
	}

	public function register(): void {
		add_menu_page(
			__( 'SchemaPilot', 'schemapilot' ),
			__( 'SchemaPilot', 'schemapilot' ),
			'manage_options',
			'schemapilot',
			array( $this->dashboard_page, 'render' ),
			'dashicons-editor-code',
			58
		);

		add_submenu_page(
			'schemapilot',
			__( 'Dashboard', 'schemapilot' ),
			__( 'Dashboard', 'schemapilot' ),
			'manage_options',
			'schemapilot',
			array( $this->dashboard_page, 'render' )
		);

		add_submenu_page(
			'schemapilot',
			__( 'Suggestions', 'schemapilot' ),
			__( 'Suggestions', 'schemapilot' ),
			'manage_options',
			'schemapilot-suggestions',
			array( $this->suggestions_page, 'render' )
		);

		add_submenu_page(
			'schemapilot',
			__( 'Bulk Schema', 'schemapilot' ),
			__( 'Bulk Schema', 'schemapilot' ),
			'manage_options',
			'schemapilot-bulk-schema',
			array( $this->bulk_schema_page, 'render' )
		);

		add_submenu_page(
			'schemapilot',
			__( 'Templates', 'schemapilot' ),
			__( 'Templates', 'schemapilot' ),
			'manage_options',
			'schemapilot-templates',
			array( $this->templates_page, 'render' )
		);

		add_submenu_page(
			'schemapilot',
			__( 'Validation Report', 'schemapilot' ),
			__( 'Validation Report', 'schemapilot' ),
			'manage_options',
			'schemapilot-validation',
			array( $this->validation_report_page, 'render' )
		);

		add_submenu_page(
			'schemapilot',
			__( 'Settings', 'schemapilot' ),
			__( 'Settings', 'schemapilot' ),
			'manage_options',
			'schemapilot-settings',
			array( $this, 'render_settings' )
		);
	}

	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		AdminLayout::open(
			__( 'Settings', 'schemapilot' ),
			__( 'Configure schema generation, frontend injection, enabled post types, and optional AI provider settings.', 'schemapilot' ),
			'settings'
		);

		echo '<form class="schemapilot-settings-form" method="post" action="options.php">';
		settings_fields( 'schemapilot_settings_group' );
		do_settings_sections( 'schemapilot-settings' );
		submit_button();
		echo '</form>';

		AdminLayout::close();
	}
}