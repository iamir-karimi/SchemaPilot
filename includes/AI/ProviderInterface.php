<?php

namespace SchemaPilot\AI;

defined( 'ABSPATH' ) || exit;

interface ProviderInterface {

	/**
	 * Analyze content and suggest schema
	 */
	public function analyze( array $context ): array;

	/**
	 * Generate JSON-LD schema
	 */
	public function generate( array $context ): array;

	/**
	 * Validate schema using AI
	 */
	public function validate( array $schema ): array;
}