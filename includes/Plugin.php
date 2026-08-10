<?php

namespace SchemaPilot;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Admin\AdminMenu;
use SchemaPilot\Admin\Assets;
use SchemaPilot\Admin\MetaBox;
use SchemaPilot\REST\Routes;
use SchemaPilot\Schema\JsonLdInjector;

class Plugin {

	public function boot(): void {
		if ( is_admin() ) {
			$this->init_admin();
		}

		$this->init_frontend();
		$this->init_rest();
	}

	private function init_admin(): void {
		$admin_menu = new AdminMenu();
		$meta_box   = new MetaBox();
		$assets     = new Assets();

		add_action( 'admin_menu', array( $admin_menu, 'register' ) );
		add_action( 'add_meta_boxes', array( $meta_box, 'register' ) );
		add_action( 'save_post', array( $meta_box, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $assets, 'enqueue' ) );
	}

	private function init_frontend(): void {
		$injector = new JsonLdInjector();

		add_action( 'wp_head', array( $injector, 'render' ) );
	}

	private function init_rest(): void {
		add_action(
			'rest_api_init',
			static function (): void {
				( new Routes() )->register();
			}
		);
	}
}