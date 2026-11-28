<?php
/**
 * HTML output of the safety information.
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds theme-friendly, escaped markup.
 */
class PSIG_Renderer {

	/**
	 * Render the contact block of an entity.
	 *
	 * @param array<string, mixed> $entity Entity data.
	 * @param string               $label  Section label.
	 * @param string               $modifier CSS modifier.
	 * @return string
	 */
	private static function entity( $entity, $label, $modifier ) {
		$html  = '<div class="psig-section psig-section--' . esc_attr( $modifier ) . '">';
		$html .= '<h3 class="psig-section__title">' . esc_html( $label ) . '</h3>';
		$html .= '<address class="psig-address">';
		$html .= '<span class="psig-address__name">' . esc_html( $entity['name'] ) . '</span>';
		if ( '' !== trim( $entity['address'] ) ) {
			$html .= '<br />' . nl2br( esc_html( $entity['address'] ) );
		}
		if ( '' !== $entity['email'] ) {
			$html .= '<br /><a href="' . esc_url( 'mailto:' . antispambot( $entity['email'] ) ) . '">' . esc_html( antispambot( $entity['email'] ) ) . '</a>';
		}
		if ( '' !== $entity['url'] ) {
			$html .= '<br /><a href="' . esc_url( $entity['url'] ) . '" rel="noopener">' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $entity['url'] ) ) ) . '</a>';
		}
		if ( '' !== $entity['phone'] ) {
			$html .= '<br />' . esc_html( $entity['phone'] );
		}
		$html .= '</address></div>';
		return $html;
	}

	/**
	 * Render the inner sections (without wrapper and heading).
	 *
	 * @param array<string, mixed> $data Data from PSIG_Data::for_product().
	 * @return string
	 */
	public static function sections( $data ) {
		$html = '';

		if ( ! empty( $data['manufacturer'] ) ) {
			$html .= self::entity( $data['manufacturer'], __( 'Manufacturer', 'lakesidedigital-product-safety-info-gpsr' ), 'manufacturer' );
		}
		if ( ! empty( $data['responsible'] ) ) {
			$html .= self::entity( $data['responsible'], __( 'Responsible person in the EU', 'lakesidedigital-product-safety-info-gpsr' ), 'responsible' );
		}

		$ids = array();
		if ( '' !== $data['identifier'] ) {
			$ids[ __( 'Product identifier', 'lakesidedigital-product-safety-info-gpsr' ) ] = $data['identifier'];
		}
		if ( PSIG_Settings::get( 'show_sku' ) && '' !== $data['sku'] ) {
			$ids[ __( 'SKU', 'lakesidedigital-product-safety-info-gpsr' ) ] = $data['sku'];
		}
		if ( PSIG_Settings::get( 'show_gtin' ) && '' !== $data['gtin'] ) {
			$ids[ __( 'GTIN / EAN', 'lakesidedigital-product-safety-info-gpsr' ) ] = $data['gtin'];
		}
		if ( $ids ) {
			$html .= '<div class="psig-section psig-section--identifiers"><h3 class="psig-section__title">' . esc_html__( 'Product identification', 'lakesidedigital-product-safety-info-gpsr' ) . '</h3><dl class="psig-identifiers">';
			foreach ( $ids as $label => $value ) {
				$html .= '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd>';
			}
			$html .= '</dl></div>';
		}

		if ( '' !== trim( wp_strip_all_tags( $data['warnings'] ) ) ) {
			$html .= '<div class="psig-section psig-section--warnings"><h3 class="psig-section__title">' . esc_html__( 'Warnings and safety information', 'lakesidedigital-product-safety-info-gpsr' ) . '</h3>';
			$html .= '<div class="psig-warnings">' . wpautop( wp_kses_post( $data['warnings'] ) ) . '</div></div>';
		}

		if ( ! empty( $data['documents'] ) ) {
			$html .= '<div class="psig-section psig-section--documents"><h3 class="psig-section__title">' . esc_html__( 'Safety documents', 'lakesidedigital-product-safety-info-gpsr' ) . '</h3><ul class="psig-documents">';
			foreach ( $data['documents'] as $doc ) {
				$html .= '<li><a href="' . esc_url( $doc['url'] ) . '" target="_blank" rel="noopener">' . esc_html( '' !== $doc['title'] ? $doc['title'] : basename( $doc['url'] ) ) . '</a></li>';
			}
			$html .= '</ul></div>';
		}

		return $html;
	}

	/**
	 * Render the full block for a product.
	 *
	 * @param WC_Product $product      Product.
	 * @param bool       $with_heading Whether to output the main heading.
	 * @return string Empty string when there is nothing to show.
	 */
	public static function render( $product, $with_heading = true ) {
		$data = PSIG_Data::for_product( $product );
		if ( ! PSIG_Data::has_content( $data ) && ! $product->is_type( 'variable' ) ) {
			return '';
		}

		$html = '<section class="psig-safety-info" data-product-id="' . esc_attr( (string) $product->get_id() ) . '">';
		if ( $with_heading ) {
			$html .= '<h2 class="psig-safety-info__title">' . esc_html( PSIG_Settings::title() ) . '</h2>';
		}
		$html .= '<div class="psig-safety-info__content">' . self::sections( $data ) . '</div>';
		$html .= '</section>';

		/**
		 * Filters the rendered safety information HTML.
		 *
		 * @param string     $html    HTML.
		 * @param WC_Product $product Product.
		 */
		return (string) apply_filters( 'psig_rendered_html', $html, $product );
	}
}
