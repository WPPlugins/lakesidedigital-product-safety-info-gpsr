<?php
/**
 * Frontend output: product tab, summary block, shortcode, block, variations.
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend integration.
 */
class PSIG_Frontend {

	/**
	 * Hook into WordPress and WooCommerce.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_shortcode( 'psig_safety_info', array( __CLASS__, 'shortcode' ) );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_data' ), 10, 3 );

		$position = PSIG_Settings::get( 'position' );
		if ( 'tab' === $position ) {
			add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'add_tab' ) );
		} elseif ( 'after_summary' === $position ) {
			add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'output_after_summary' ), 5 );
		}
	}

	/**
	 * Register frontend assets.
	 */
	public static function register_assets() {
		wp_register_style( 'psig-frontend', PSIG_URL . 'assets/css/frontend.css', array(), PSIG_VERSION );
		wp_register_script( 'psig-frontend', PSIG_URL . 'assets/js/frontend.js', array( 'jquery' ), PSIG_VERSION, true );
	}

	/**
	 * Enqueue assets when output is printed.
	 *
	 * @param WC_Product $product Product.
	 */
	private static function enqueue( $product ) {
		if ( ! wp_style_is( 'psig-frontend', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'psig-frontend' );
		if ( $product->is_type( 'variable' ) ) {
			wp_enqueue_script( 'psig-frontend' );
		}
	}

	/**
	 * Whether a product (or one of its variations) has information to display.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function should_show( $product ) {
		if ( PSIG_Data::has_content( PSIG_Data::for_product( $product ) ) ) {
			return true;
		}
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child && PSIG_Data::has_content( PSIG_Data::for_product( $child ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Render for a product, enqueueing assets.
	 *
	 * @param WC_Product $product      Product.
	 * @param bool       $with_heading Output heading.
	 * @return string
	 */
	public static function render( $product, $with_heading = true ) {
		if ( ! self::should_show( $product ) ) {
			return '';
		}
		self::enqueue( $product );
		return PSIG_Renderer::render( $product, $with_heading );
	}

	/**
	 * Add the product tab.
	 *
	 * @param array<string, array<string, mixed>> $tabs Tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public static function add_tab( $tabs ) {
		global $product;
		if ( $product instanceof WC_Product && self::should_show( $product ) ) {
			$tabs['psig_safety'] = array(
				'title'    => PSIG_Settings::title(),
				'priority' => 40,
				'callback' => array( __CLASS__, 'output_tab' ),
			);
		}
		return $tabs;
	}

	/**
	 * Tab content callback.
	 */
	public static function output_tab() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in PSIG_Renderer.
		}
	}

	/**
	 * Output below the product summary.
	 */
	public static function output_after_summary() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in PSIG_Renderer.
		}
	}

	/**
	 * Resolve a product from an ID or the current context.
	 *
	 * @param int $id Product ID or 0.
	 * @return WC_Product|null
	 */
	private static function resolve_product( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				return $product;
			}
			$id = get_the_ID();
		}
		$found = $id ? wc_get_product( $id ) : false;
		return $found ? $found : null;
	}

	/**
	 * Shortcode [psig_safety_info id="123" heading="yes"].
	 *
	 * @param array<string, string>|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'      => 0,
				'heading' => 'yes',
			),
			$atts,
			'psig_safety_info'
		);
		$product = self::resolve_product( (int) $atts['id'] );
		if ( ! $product ) {
			return '';
		}
		return self::render( $product, 'no' !== $atts['heading'] );
	}

	/**
	 * Register the dynamic block.
	 */
	public static function register_block() {
		register_block_type(
			PSIG_DIR . 'blocks/safety-info',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Inner content (unused).
	 * @param WP_Block|null        $block      Block instance.
	 * @return string
	 */
	public static function render_block( $attributes, $content = '', $block = null ) {
		$id = isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0;
		if ( ! $id && $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
			$id = absint( $block->context['postId'] );
		}
		$product = self::resolve_product( $id );
		if ( ! $product ) {
			return '';
		}
		$html = self::render( $product, ! empty( $attributes['showHeading'] ) );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Add rendered variation sections to the variation data used by WooCommerce JS.
	 *
	 * @param array<string, mixed> $data      Variation data.
	 * @param WC_Product           $parent_product Parent product (unused).
	 * @param WC_Product           $variation Variation.
	 * @return array<string, mixed>
	 */
	public static function variation_data( $data, $parent_product, $variation ) {
		$data['psig_html'] = PSIG_Renderer::sections( PSIG_Data::for_product( $variation ) );
		return $data;
	}
}
