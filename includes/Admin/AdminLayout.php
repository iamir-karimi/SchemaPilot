<?php

namespace SchemaPilot\Admin;

defined( 'ABSPATH' ) || exit;

class AdminLayout {

	public static function open( string $title, string $description, string $active = 'dashboard' ): void {
		echo '<div class="wrap schemapilot-wrap">';
		echo '<div class="schemapilot-shell">';

		self::sidebar( $active );

		echo '<main class="schemapilot-main">';
		echo '<div class="schemapilot-topbar">';
		echo '<div>';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<p>' . esc_html( $description ) . '</p>';
		echo '</div>';
		echo '<span class="schemapilot-version">v' . esc_html( SCHEMAPILOT_VERSION ) . '</span>';
		echo '</div>';
	}

	public static function close(): void {
		echo '</main>';
		echo '</div>';
		echo '</div>';
	}

	private static function sidebar( string $active ): void {
		$items = array(
			'dashboard'   => array(
				'label' => __( 'Dashboard', 'schemapilot' ),
				'url'   => admin_url( 'admin.php?page=schemapilot' ),
			),
			'suggestions' => array(
				'label' => __( 'Suggestions', 'schemapilot' ),
				'url'   => admin_url( 'admin.php?page=schemapilot-suggestions' ),
			),
			'settings'    => array(
				'label' => __( 'Settings', 'schemapilot' ),
				'url'   => admin_url( 'admin.php?page=schemapilot-settings' ),
			),
            'bulk'        => array(
            'label' => __( 'Bulk Schema', 'schemapilot' ),
            'url'   => admin_url( 'admin.php?page=schemapilot-bulk-schema' ),
            ),
            'validation'  => array(
            'label' => __( 'Validation Report', 'schemapilot' ),
            'url'   => admin_url( 'admin.php?page=schemapilot-validation' ),
             ),
             'templates'   => array(
            'label' => __( 'Templates', 'schemapilot' ),
            'url'   => admin_url( 'admin.php?page=schemapilot-templates' ),
             ),
		);

            $logo_url = plugins_url( 'assets/images/logo.png', SCHEMAPILOT_FILE );

            echo '<aside class="schemapilot-sidebar">';
            echo '<div class="schemapilot-brand">';

            echo '<img src="' . esc_url( $logo_url ) . '" alt="SchemaPilot" class="schemapilot-logo" />';

            echo '<div>';
            echo '<strong>SchemaPilot</strong>';
            echo '<span>JSON-LD Builder</span>';
            echo '</div>';

            echo '</div>';

		echo '<nav class="schemapilot-nav">';

		foreach ( $items as $key => $item ) {
			$class = $key === $active ? 'is-active' : '';

			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $item['url'] ) . '">';
			echo esc_html( $item['label'] );
			echo '</a>';
		}

		echo '</nav>';
		echo '</aside>';
	}
}