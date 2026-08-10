<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class FaqExtractor {

	public function extract_from_post( \WP_Post $post ): array {
		$content = wp_strip_all_tags( $post->post_content );
		$lines   = preg_split( '/\r\n|\r|\n/', $content );

		if ( empty( $lines ) ) {
			return array();
		}

		$faqs             = array();
		$current_question = '';

		foreach ( $lines as $line ) {
			$line = trim( $line );

			if ( empty( $line ) ) {
				continue;
			}

			if ( $this->is_question( $line ) ) {
				$current_question = $line;
				continue;
			}

			if ( ! empty( $current_question ) ) {
				$faqs[] = array(
					'question' => $current_question,
					'answer'   => $line,
				);

				$current_question = '';
			}
		}

		return array_slice( $faqs, 0, 10 );
	}

	private function is_question( string $line ): bool {
		$line = trim( $line );

		if ( false !== mb_strpos( $line, '?' ) || false !== mb_strpos( $line, '؟' ) ) {
			return true;
		}

		$starts = array(
			'آیا',
			'چرا',
			'چطور',
			'چگونه',
			'چه',
			'کجا',
			'کی',
			'کدام',
			'Can',
			'What',
			'Why',
			'How',
			'Where',
			'When',
		);

		foreach ( $starts as $start ) {
			if ( 0 === mb_stripos( $line, $start ) ) {
				return true;
			}
		}

		return false;
	}
}