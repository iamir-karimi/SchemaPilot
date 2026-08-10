<?php

namespace SchemaPilot\AI;

defined( 'ABSPATH' ) || exit;

use SchemaPilot\Storage\Options;

class ProviderFactory {

	public static function make(): ProviderInterface {

		$options = ( new Options() )->get();

		if ( empty( $options['ai_enabled'] ) ) {
			return new NullProvider();
		}

		if ( 'openai' === $options['ai_provider'] ) {
			return new OpenAIProvider();
		}

		return new NullProvider();
	}
}