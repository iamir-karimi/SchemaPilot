<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaDetector {

	public function detect_for_post( \WP_Post $post ): string {
		if ( 'product' === $post->post_type ) {
			return 'Product';
		}

		if ( $this->looks_like_faq( $post ) ) {
			return 'FAQPage';
		}

		if ( 'post' === $post->post_type ) {
			return $this->is_article_like( $post ) ? 'Article' : 'BlogPosting';
		}

		if ( $this->looks_like_service( $post ) ) {
			return 'Service';
		}

		return 'WebPage';
	}

	private function is_article_like( \WP_Post $post ): bool {
		$categories = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'names' ) );
		$keywords   = array( 'news', 'article', 'guide', 'report', 'analysis', 'خبر', 'مقاله', 'راهنما', 'گزارش', 'تحلیل' );

		foreach ( $categories as $category ) {
			if ( $this->contains_any( $category, $keywords ) ) {
				return true;
			}
		}

		return false;
	}

	private function looks_like_faq( \WP_Post $post ): bool {
		$faqs = ( new FaqExtractor() )->extract_from_post( $post );

		return count( $faqs ) >= 2;
	}

	private function looks_like_service( \WP_Post $post ): bool {
		$text = strtolower( get_the_title( $post ) . ' ' . wp_strip_all_tags( $post->post_content ) );

		$patterns = array(
			'service',
			'services',
			'خدمت',
			'خدمات',
			'سرویس',
			'مشاوره',
		);

		return $this->contains_any( $text, $patterns );
	}

	private function contains_any( string $text, array $needles ): bool {
		foreach ( $needles as $needle ) {
			if ( false !== mb_stripos( $text, $needle ) ) {
				return true;
			}
		}

		return false;
	}
}