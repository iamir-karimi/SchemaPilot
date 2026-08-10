<?php

namespace SchemaPilot\Schema;
use SchemaPilot\AI\ProviderFactory;
defined( 'ABSPATH' ) || exit;

use SchemaPilot\Storage\Options;
class SchemaGenerator {

	public function generate_for_post( int $post_id ): array {
        $options = new Options();
		$post = get_post( $post_id );
        $ai = ProviderFactory::make();

        $ai_result = $ai->analyze(
            array(
                'title'   => get_the_title( $post ),
                'content' => wp_strip_all_tags( $post->post_content ),
            )
        );

		if ( ! $post instanceof \WP_Post ) {
			return array();
		}

		$primary_type = ( new SchemaDetector() )->detect_for_post( $post );

		$graph = array();

        if ( $options->is_enabled( 'enable_organization_schema' ) ) {
            $graph[] = ( new OrganizationSchema() )->generate();
        }

        if ( $options->is_enabled( 'enable_breadcrumb_schema' ) ) {
            $graph[] = ( new BreadcrumbSchema() )->generate_for_post( $post );
        }

		switch ( $primary_type ) {
			case 'Product':
				$graph[] = ( new ProductSchema() )->generate( $post );
				break;

			case 'FAQPage':
				$graph[] = $this->generate_faq_page( $post );
				break;

			case 'Article':
				$graph[] = $this->generate_article( $post );
				break;

			case 'BlogPosting':
				$graph[] = $this->generate_blog_posting( $post );
				break;

			case 'Service':
				$graph[] = $this->generate_service( $post );
				break;

			case 'WebPage':
			default:
				$graph[] = $this->generate_web_page( $post );
				break;
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		return apply_filters( 'schemapilot_generated_schema', $schema, $post_id, $primary_type );
	}

	private function generate_web_page( \WP_Post $post ): array {
		return array(
			'@type'       => 'WebPage',
			'@id'         => get_permalink( $post ) . '#webpage',
			'url'         => get_permalink( $post ),
			'name'        => get_the_title( $post ),
			'description' => $this->get_description( $post ),
			'inLanguage'  => get_bloginfo( 'language' ),
			'isPartOf'    => array(
				'@id' => home_url( '/' ) . '#website',
			),
		);
	}

	private function generate_blog_posting( \WP_Post $post ): array {
		$author_id = (int) $post->post_author;

		return array(
			'@type'            => 'BlogPosting',
			'@id'              => get_permalink( $post ) . '#blogposting',
			'url'              => get_permalink( $post ),
			'headline'         => get_the_title( $post ),
			'description'      => $this->get_description( $post ),
			'datePublished'    => get_the_date( DATE_W3C, $post ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
			'inLanguage'       => get_bloginfo( 'language' ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $author_id ),
			),
			'publisher'        => array(
				'@id' => home_url( '/' ) . '#organization',
			),
			'mainEntityOfPage' => array(
				'@id' => get_permalink( $post ) . '#webpage',
			),
		);
	}

	private function generate_article( \WP_Post $post ): array {
		$schema           = $this->generate_blog_posting( $post );
		$schema['@type']  = 'Article';
		$schema['@id']    = get_permalink( $post ) . '#article';

		return $schema;
	}

	private function generate_service( \WP_Post $post ): array {
		return array(
			'@type'       => 'Service',
			'@id'         => get_permalink( $post ) . '#service',
			'name'        => get_the_title( $post ),
			'description' => $this->get_description( $post ),
			'url'         => get_permalink( $post ),
			'provider'    => array(
				'@id' => home_url( '/' ) . '#organization',
			),
		);
	}

	private function generate_faq_page( \WP_Post $post ): array {
		$faqs       = ( new FaqExtractor() )->extract_from_post( $post );
		$main_items = array();

		foreach ( $faqs as $faq ) {
			$main_items[] = array(
				'@type'          => 'Question',
				'name'           => $faq['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $faq['answer'],
				),
			);
		}

		return array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink( $post ) . '#faq',
			'url'        => get_permalink( $post ),
			'name'       => get_the_title( $post ),
			'mainEntity' => $main_items,
		);
	}

	private function get_description( \WP_Post $post ): string {
		if ( has_excerpt( $post ) ) {
			return wp_strip_all_tags( get_the_excerpt( $post ) );
		}

		return wp_trim_words( wp_strip_all_tags( $post->post_content ), 35 );
	}
}