<?php
/**
 * Resolves the safety information of a product (variation -> parent fallback).
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Data access for product safety information.
 */
class PSIG_Data {

	const STATUS_COMPLETE   = 'complete';
	const STATUS_INCOMPLETE = 'incomplete';
	const STATUS_MISSING    = 'missing';

	/**
	 * Product meta keys used by the plugin.
	 *
	 * @return string[]
	 */
	public static function meta_keys() {
		return array( '_psig_manufacturer_id', '_psig_responsible_id', '_psig_identifier', '_psig_warnings', '_psig_documents' );
	}

	/**
	 * Read a raw meta value from a product.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $key     Meta key.
	 * @return string
	 */
	private static function meta( $product, $key ) {
		return (string) $product->get_meta( $key, true );
	}

	/**
	 * Read a meta value with variation -> parent fallback.
	 *
	 * @param WC_Product $product Product or variation.
	 * @param string     $key     Meta key.
	 * @return string
	 */
	private static function inherited( $product, $key ) {
		$value = self::meta( $product, $key );
		if ( '' === $value && $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent ) {
				$value = self::meta( $parent, $key );
			}
		}
		/**
		 * Filters a resolved safety field value. Allows extensions to add further
		 * fallbacks (for example category defaults).
		 *
		 * @param string     $value   Resolved value.
		 * @param string     $key     Meta key.
		 * @param WC_Product $product Product or variation.
		 */
		return (string) apply_filters( 'psig_inherited_value', $value, $key, $product );
	}

	/**
	 * Collect all safety information for a product or variation.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array<string, mixed>
	 */
	public static function for_product( $product ) {
		$manufacturer = PSIG_Entities::get( self::inherited( $product, '_psig_manufacturer_id' ), PSIG_Entities::MANUFACTURER );
		$responsible  = PSIG_Entities::get( self::inherited( $product, '_psig_responsible_id' ), PSIG_Entities::RESPONSIBLE );

		$documents = array();
		$doc_ids   = array_filter( array_map( 'absint', explode( ',', self::inherited( $product, '_psig_documents' ) ) ) );
		foreach ( $doc_ids as $doc_id ) {
			$url = wp_get_attachment_url( $doc_id );
			if ( $url ) {
				$documents[] = array(
					'id'    => $doc_id,
					'url'   => $url,
					'title' => get_the_title( $doc_id ),
				);
			}
		}

		$gtin = '';
		if ( method_exists( $product, 'get_global_unique_id' ) ) {
			$gtin = (string) $product->get_global_unique_id();
		}

		$data = array(
			'manufacturer' => $manufacturer,
			'responsible'  => $responsible,
			'identifier'   => self::inherited( $product, '_psig_identifier' ),
			'sku'          => (string) $product->get_sku(),
			'gtin'         => $gtin,
			'warnings'     => self::inherited( $product, '_psig_warnings' ),
			'documents'    => $documents,
		);

		/**
		 * Filters the resolved safety information for a product.
		 *
		 * @param array      $data    Safety information.
		 * @param WC_Product $product Product or variation.
		 */
		return apply_filters( 'psig_product_data', $data, $product );
	}

	/**
	 * Whether any displayable information exists.
	 *
	 * @param array<string, mixed> $data Data from for_product().
	 * @return bool
	 */
	public static function has_content( $data ) {
		$has = ! empty( $data['manufacturer'] ) || ! empty( $data['responsible'] ) || '' !== $data['identifier'] || '' !== trim( wp_strip_all_tags( $data['warnings'] ) ) || ! empty( $data['documents'] );
		/**
		 * Filters whether a product has displayable safety information.
		 *
		 * @param bool                 $has  Whether content exists.
		 * @param array<string, mixed> $data Data from for_product().
		 */
		return (bool) apply_filters( 'psig_has_content', $has, $data );
	}

	/**
	 * Check whether an entity has a postal and an electronic address.
	 *
	 * @param array<string, mixed>|null $entity Entity.
	 * @return bool
	 */
	private static function entity_complete( $entity ) {
		return $entity && '' !== trim( $entity['address'] ) && ( '' !== $entity['email'] || '' !== $entity['url'] );
	}

	/**
	 * Completeness check for the admin column.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array{status: string, missing: string[]}
	 */
	public static function completeness( $product ) {
		$data    = self::for_product( $product );
		$missing = array();

		if ( empty( $data['manufacturer'] ) ) {
			return array(
				'status'  => self::STATUS_MISSING,
				'missing' => array( __( 'Manufacturer', 'lakesidedigital-product-safety-info-gpsr' ) ),
			);
		}
		if ( ! self::entity_complete( $data['manufacturer'] ) ) {
			$missing[] = __( 'Manufacturer postal or electronic address', 'lakesidedigital-product-safety-info-gpsr' );
		}
		if ( $data['manufacturer']['outside_eu'] ) {
			if ( empty( $data['responsible'] ) ) {
				$missing[] = __( 'EU responsible person', 'lakesidedigital-product-safety-info-gpsr' );
			} elseif ( ! self::entity_complete( $data['responsible'] ) ) {
				$missing[] = __( 'Responsible person postal or electronic address', 'lakesidedigital-product-safety-info-gpsr' );
			}
		}
		$show_sku  = (bool) PSIG_Settings::get( 'show_sku' );
		$show_gtin = (bool) PSIG_Settings::get( 'show_gtin' );
		if ( '' === $data['identifier'] && ! ( $show_sku && '' !== $data['sku'] ) && ! ( $show_gtin && '' !== $data['gtin'] ) ) {
			$missing[] = __( 'Product identifier', 'lakesidedigital-product-safety-info-gpsr' );
		}

		return array(
			'status'  => empty( $missing ) ? self::STATUS_COMPLETE : self::STATUS_INCOMPLETE,
			'missing' => $missing,
		);
	}
}
