<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaCollection {

	/**
	 * @var array<int, array<string, mixed>>
	 */
	private array $schemas = array();

	public function __construct( array $schemas = array() ) {
		foreach ( $schemas as $schema ) {
			if ( is_array( $schema ) ) {
				$this->add( $schema );
			}
		}
	}

	public function add(
		array $schema,
		string $source = 'manual',
		bool $enabled = true,
		?string $id = null
	): string {
		$normalized_schema = $this->normalize_schema( $schema );

		if ( empty( $normalized_schema ) ) {
			return '';
		}

		$id = $id ?: wp_generate_uuid4();

		$this->schemas[] = array(
			'id'      => $id,
			'type'    => $this->detect_type( $normalized_schema ),
			'source'  => sanitize_key( $source ),
			'enabled' => $enabled,
			'schema'  => $normalized_schema,
		);

		return $id;
	}

	public function update(
		string $id,
		array $schema,
		?bool $enabled = null,
		?string $source = null
	): bool {
		foreach ( $this->schemas as $index => $item ) {
			if ( empty( $item['id'] ) || $item['id'] !== $id ) {
				continue;
			}

			$normalized_schema = $this->normalize_schema( $schema );

			if ( empty( $normalized_schema ) ) {
				return false;
			}

			$this->schemas[ $index ]['schema'] = $normalized_schema;
			$this->schemas[ $index ]['type']   = $this->detect_type( $normalized_schema );

			if ( null !== $enabled ) {
				$this->schemas[ $index ]['enabled'] = $enabled;
			}

			if ( null !== $source ) {
				$this->schemas[ $index ]['source'] = sanitize_key( $source );
			}

			return true;
		}

		return false;
	}

	public function remove( string $id ): bool {
		foreach ( $this->schemas as $index => $item ) {
			if ( empty( $item['id'] ) || $item['id'] !== $id ) {
				continue;
			}

			unset( $this->schemas[ $index ] );

			$this->schemas = array_values( $this->schemas );

			return true;
		}

		return false;
	}

	public function set_enabled( string $id, bool $enabled ): bool {
		foreach ( $this->schemas as $index => $item ) {
			if ( empty( $item['id'] ) || $item['id'] !== $id ) {
				continue;
			}

			$this->schemas[ $index ]['enabled'] = $enabled;

			return true;
		}

		return false;
	}

	public function get( string $id ): ?array {
		foreach ( $this->schemas as $item ) {
			if ( ! empty( $item['id'] ) && $item['id'] === $id ) {
				return $item;
			}
		}

		return null;
	}

	public function all(): array {
		return array_values( $this->schemas );
	}

	public function enabled(): array {
		return array_values(
			array_filter(
				$this->schemas,
				static function ( array $item ): bool {
					return ! empty( $item['enabled'] ) && ! empty( $item['schema'] );
				}
			)
		);
	}

	public function schemas_only( bool $enabled_only = false ): array {
		$items = $enabled_only ? $this->enabled() : $this->all();

		$schemas = array();

		foreach ( $items as $item ) {
			if ( ! empty( $item['schema'] ) && is_array( $item['schema'] ) ) {
				$schemas[] = $item['schema'];
			}
		}

		return $schemas;
	}

	public function is_empty(): bool {
		return empty( $this->schemas );
	}

	public function count(): int {
		return count( $this->schemas );
	}

	public function clear(): void {
		$this->schemas = array();
	}

	public function to_array(): array {
		return $this->all();
	}

	private function normalize_schema( array $schema ): array {
		if ( isset( $schema['@graph'] ) && is_array( $schema['@graph'] ) ) {
			return $schema;
		}

		if ( empty( $schema['@context'] ) ) {
			$schema['@context'] = 'https://schema.org';
		}

		return $schema;
	}

	private function detect_type( array $schema ): string {
		if ( empty( $schema['@type'] ) ) {
			if ( ! empty( $schema['@graph'] ) ) {
				return 'Graph';
			}

			return 'Unknown';
		}

		if ( is_array( $schema['@type'] ) ) {
			return implode(
				', ',
				array_map(
					'strval',
					$schema['@type']
				)
			);
		}

		return (string) $schema['@type'];
	}
}