<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class TemplateLibrary {

	public function all(): array {
		$templates = array(
			'service'        => $this->service(),
			'local_business' => $this->local_business(),
			'medical_business' => $this->medical_business(),
			'faq_page'       => $this->faq_page(),
			'article'        => $this->article(),
			'product'        => $this->product(),
			'organization'   => $this->organization(),
			'web_page'       => $this->web_page(),
		);

		foreach ( ( new TemplateRepository() )->all() as $key => $template ) {
			if ( ! is_array( $template ) || empty( $template['jsonld'] ) ) {
				continue;
			}

			$template['builtin'] = false;
			$templates[ $key ]   = $template;
		}

		foreach ( $templates as $key => $template ) {
			if ( ! isset( $templates[ $key ]['builtin'] ) ) {
				$templates[ $key ]['builtin'] = true;
			}
			if ( ! isset( $templates[ $key ]['custom_variables'] ) ) {
				$templates[ $key ]['custom_variables'] = array();
			}
		}

		return apply_filters( 'schemapilot_schema_templates', $templates );
	}

	private function service(): array {
		return array(
			'label'       => __( 'Service', 'schemapilot' ),
			'description' => __( 'Best for service landing pages.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'    => 'https://schema.org',
				'@type'       => 'Service',
				'@id'         => '{post_url}#service',
				'name'        => '{post_title}',
				'description' => '{post_excerpt}',
				'url'         => '{post_url}',
				'provider'    => array(
					'@type' => 'Organization',
					'name'  => '{site_name}',
					'url'   => '{site_url}',
				),
			),
		);
	}

	private function local_business(): array {
		return array(
			'label'       => __( 'LocalBusiness', 'schemapilot' ),
			'description' => __( 'Best for local business pages with address and contact details.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'    => 'https://schema.org',
				'@type'       => 'LocalBusiness',
				'@id'         => '{site_url}#localbusiness',
				'name'        => '{site_name}',
				'url'         => '{site_url}',
				'description' => '{post_excerpt}',
				'image'       => '{featured_image}',
				'address'     => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => '',
					'addressLocality' => '',
					'addressRegion'   => '',
					'postalCode'      => '',
					'addressCountry'  => '',
				),
				'telephone'   => '',
				'priceRange'  => '',
			),
		);
	}

	private function medical_business(): array {
		return array(
			'label'       => __( 'MedicalBusiness', 'schemapilot' ),
			'description' => __( 'Best for clinics, doctors, and healthcare service pages.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'         => 'https://schema.org',
				'@type'            => 'MedicalBusiness',
				'@id'              => '{site_url}#medicalbusiness',
				'name'             => '{site_name}',
				'url'              => '{site_url}',
				'description'      => '{post_excerpt}',
				'image'            => '{featured_image}',
				'medicalSpecialty' => '',
				'address'          => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => '',
					'addressLocality' => '',
					'addressRegion'   => '',
					'postalCode'      => '',
					'addressCountry'  => '',
				),
				'telephone'        => '',
				'priceRange'       => '',
			),
		);
	}

	private function faq_page(): array {
		return array(
			'label'       => __( 'FAQPage', 'schemapilot' ),
			'description' => __( 'Best for pages that contain clear questions and answers.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'@id'        => '{post_url}#faq',
				'url'        => '{post_url}',
				'name'       => '{post_title}',
				'mainEntity' => array(
					array(
						'@type'          => 'Question',
						'name'           => 'Question 1',
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => 'Answer 1',
						),
					),
				),
			),
		);
	}

	private function article(): array {
		return array(
			'label'       => __( 'Article', 'schemapilot' ),
			'description' => __( 'Best for editorial articles, guides, and long-form content.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'      => 'https://schema.org',
				'@type'         => 'Article',
				'@id'           => '{post_url}#article',
				'headline'      => '{post_title}',
				'description'   => '{post_excerpt}',
				'url'           => '{post_url}',
				'image'         => '{featured_image}',
				'datePublished' => '{post_date}',
				'dateModified'  => '{post_modified}',
				'author'        => array(
					'@type' => 'Person',
					'name'  => '{author_name}',
				),
				'publisher'     => array(
					'@type' => 'Organization',
					'name'  => '{site_name}',
					'url'   => '{site_url}',
				),
			),
		);
	}

	private function product(): array {
		return array(
			'label'       => __( 'Product', 'schemapilot' ),
			'description' => __( 'Best for product pages. Complete price, currency, and availability manually if needed.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'    => 'https://schema.org',
				'@type'       => 'Product',
				'@id'         => '{post_url}#product',
				'name'        => '{post_title}',
				'description' => '{post_excerpt}',
				'url'         => '{post_url}',
				'image'       => '{featured_image}',
				'offers'      => array(
					'@type'         => 'Offer',
					'url'           => '{post_url}',
					'priceCurrency' => '',
					'price'         => '',
					'availability'  => 'https://schema.org/InStock',
				),
			),
		);
	}

	private function organization(): array {
		return array(
			'label'       => __( 'Organization', 'schemapilot' ),
			'description' => __( 'Best for site-wide organization identity schema.', 'schemapilot' ),
			'jsonld'      => array(
				'@context' => 'https://schema.org',
				'@type'    => 'Organization',
				'@id'      => '{site_url}#organization',
				'name'     => '{site_name}',
				'url'      => '{site_url}',
				'logo'     => '',
				'sameAs'   => array(),
			),
		);
	}

	private function web_page(): array {
		return array(
			'label'       => __( 'WebPage', 'schemapilot' ),
			'description' => __( 'General schema for normal pages.', 'schemapilot' ),
			'jsonld'      => array(
				'@context'    => 'https://schema.org',
				'@type'       => 'WebPage',
				'@id'         => '{post_url}#webpage',
				'url'         => '{post_url}',
				'name'        => '{post_title}',
				'description' => '{post_excerpt}',
				'inLanguage'  => get_bloginfo( 'language' ),
			),
		);
	}
}