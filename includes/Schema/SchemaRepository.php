<?php

namespace SchemaPilot\Schema;

defined( 'ABSPATH' ) || exit;

class SchemaRepository {

	public const COLLECTION_META_KEY = '_schemapilot_schemas';
	public const LEGACY_META_KEY     = '_schemapilot_jsonld';

	public function get_collection( int $post_id ): SchemaCollection {
		if ( $post_id <= 0 ) {
			return new SchemaCollection();
		}

		$stored = get_post_meta(
			$post_id,
			self::COLLECTION_META_KEY,
			true
		);

		if ( is_array( $stored ) && ! empty( $stored ) ) {
			return new SchemaCollection( $stored );
		}

		$legacy = $this->get_legacy_schema( $post_id );

		if ( empty( $legacy ) ) {
			return new SchemaCollection();
		}

		$collection = new SchemaCollection();

		$this->add_schema_data_to_collection(
			$collection,
			$legacy,
			'legacy'
		);

		return $collection;
	}

	public function save_collection(
		int $post_id,
		SchemaCollection $collection
	): bool {
		if ( $post_id <= 0 ) {
			return false;
		}

		if ( $collection->is_empty() ) {
			delete_post_meta(
				$post_id,
				self::COLLECTION_META_KEY
			);

			return true;
		}

		$result = update_post_meta(
			$post_id,
			self::COLLECTION_META_KEY,
			$collection->to_array()
		);

		return false !== $result;
	}

	public function add(
		int $post_id,
		array $schema,
		string $source = 'manual',
		bool $enabled = true
	): string {
		$collection = $this->get_collection( $post_id );

		$id = $collection->add(
			$schema,
			$source,
			$enabled
		);

		if ( empty( $id ) ) {
			return '';
		}

		$this->save_collection(
			$post_id,
			$collection
		);

		return $id;
	}

	public function update(
		int $post_id,
		string $schema_id,
		array $schema,
		?bool $enabled = null,
		?string $source = null
	): bool {
		$collection = $this->get_collection( $post_id );

		if (
			! $collection->update(
				$schema_id,
				$schema,
				$enabled,
				$source
			)
		) {
			return false;
		}

		return $this->save_collection(
			$post_id,
			$collection
		);
	}

	public function remove(
		int $post_id,
		string $schema_id
	): bool {
		$collection = $this->get_collection( $post_id );

		if ( ! $collection->remove( $schema_id ) ) {
			return false;
		}

		return $this->save_collection(
			$post_id,
			$collection
		);
	}

	public function replace(
		int $post_id,
		array $schemas,
		string $source = 'manual'
	): bool {
		$collection = new SchemaCollection();

		foreach ( $schemas as $schema ) {
			if ( ! is_array( $schema ) ) {
				continue;
			}

			$this->add_schema_data_to_collection(
				$collection,
				$schema,
				$source
			);
		}

		return $this->save_collection(
			$post_id,
			$collection
		);
	}

	public function get_enabled_schemas( int $post_id ): array {
		return $this
			->get_collection( $post_id )
			->schemas_only( true );
	}

	public function has_schemas( int $post_id ): bool {
		return ! $this
			->get_collection( $post_id )
			->is_empty();
	}

	public function delete_all( int $post_id ): void {
		delete_post_meta(
			$post_id,
			self::COLLECTION_META_KEY
		);

		delete_post_meta(
			$post_id,
			self::LEGACY_META_KEY
		);
	}

	public function migrate_legacy( int $post_id ): bool {
		$existing = get_post_meta(
			$post_id,
			self::COLLECTION_META_KEY,
			true
		);

		if ( is_array( $existing ) && ! empty( $existing ) ) {
			return true;
		}

		$legacy = $this->get_legacy_schema( $post_id );

		if ( empty( $legacy ) ) {
			return false;
		}

		$collection = new SchemaCollection();

		$this->add_schema_data_to_collection(
			$collection,
			$legacy,
			'legacy'
		);

		return $this->save_collection(
			$post_id,
			$collection
		);
	}

	private function get_legacy_schema( int $post_id ): array {
		$jsonld = get_post_meta(
			$post_id,
			self::LEGACY_META_KEY,
			true
		);

		if ( empty( $jsonld ) ) {
			return array();
		}

		if ( is_array( $jsonld ) ) {
			return $jsonld;
		}

		if ( ! is_string( $jsonld ) ) {
			return array();
		}

		$decoded = json_decode(
			$jsonld,
			true
		);

		if (
			JSON_ERROR_NONE !== json_last_error() ||
			! is_array( $decoded )
		) {
			return array();
		}

		return $decoded;
	}

	private function add_schema_data_to_collection(
		SchemaCollection $collection,
		array $schema,
		string $source
	): void {
		if (
			isset( $schema['@graph'] ) &&
			is_array( $schema['@graph'] )
		) {
			foreach ( $schema['@graph'] as $graph_schema ) {
				if ( ! is_array( $graph_schema ) ) {
					continue;
				}

				$collection->add(
					$graph_schema,
					$source
				);
			}

			return;
		}

		if ( array_is_list( $schema ) ) {
			foreach ( $schema as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$collection->add(
					$item,
					$source
				);
			}

			return;
		}

		$collection->add(
			$schema,
			$source
		);
	}
}