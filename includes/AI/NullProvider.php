<?php

namespace SchemaPilot\AI;

defined( 'ABSPATH' ) || exit;

class NullProvider implements ProviderInterface {

	public function analyze( array $context ): array {
		return array(
			'enabled' => false,
			'message' => 'AI is disabled',
		);
	}

	public function generate( array $context ): array {
		return array(
			'enabled' => false,
			'message' => 'AI is disabled',
		);
	}

	public function validate( array $schema ): array {
		return array(
			'enabled' => false,
			'message' => 'AI is disabled',
		);
	}
}