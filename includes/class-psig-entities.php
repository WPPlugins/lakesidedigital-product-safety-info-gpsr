<?php
/**
 * Reusable manufacturers and EU responsible persons (custom post types).
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the two contact entity post types and their address meta box.
 */
class PSIG_Entities {

	const MANUFACTURER = 'psig_manufacturer';
	const RESPONSIBLE  = 'psig_responsible';

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::MANUFACTURER, array( __CLASS__, 'save' ) );
		add_action( 'save_post_' . self::RESPONSIBLE, array( __CLASS__, 'save' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Entity post types.
	 *
	 * @return string[]
	 */
	public static function types() {
		return array( self::MANUFACTURER, self::RESPONSIBLE );
	}

	/**
	 * Contact field definitions (meta key => label).
	 *
	 * @return array<string, string>
	 */
	public static function fields() {
		return array(
			'_psig_address' => __( 'Postal address', 'lakesidedigital-product-safety-info-gpsr' ),
			'_psig_email'   => __( 'Email address', 'lakesidedigital-product-safety-info-gpsr' ),
			'_psig_url'     => __( 'Website or contact form URL', 'lakesidedigital-product-safety-info-gpsr' ),
			'_psig_phone'   => __( 'Phone (optional)', 'lakesidedigital-product-safety-info-gpsr' ),
		);
	}

	/**
	 * Register the post types below the Products menu.
	 */
	public static function register_post_types() {
		$common = array(
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=product',
			'show_in_rest'    => false,
			'supports'        => array( 'title' ),
			'capability_type' => 'product',
			'map_meta_cap'    => true,
			'rewrite'         => false,
			'query_var'       => false,
		);

		register_post_type(
			self::MANUFACTURER,
			array_merge(
				$common,
				array(
					'labels' => array(
						'name'          => __( 'Manufacturers', 'lakesidedigital-product-safety-info-gpsr' ),
						'singular_name' => __( 'Manufacturer', 'lakesidedigital-product-safety-info-gpsr' ),
						'add_new'       => __( 'Add manufacturer', 'lakesidedigital-product-safety-info-gpsr' ),
						'add_new_item'  => __( 'Add manufacturer', 'lakesidedigital-product-safety-info-gpsr' ),
						'edit_item'     => __( 'Edit manufacturer', 'lakesidedigital-product-safety-info-gpsr' ),
						'menu_name'     => __( 'Manufacturers', 'lakesidedigital-product-safety-info-gpsr' ),
						'all_items'     => __( 'Manufacturers', 'lakesidedigital-product-safety-info-gpsr' ),
						'not_found'     => __( 'No manufacturers found.', 'lakesidedigital-product-safety-info-gpsr' ),
					),
				)
			)
		);

		register_post_type(
			self::RESPONSIBLE,
			array_merge(
				$common,
				array(
					'labels' => array(
						'name'          => __( 'Responsible persons', 'lakesidedigital-product-safety-info-gpsr' ),
						'singular_name' => __( 'Responsible person', 'lakesidedigital-product-safety-info-gpsr' ),
						'add_new'       => __( 'Add responsible person', 'lakesidedigital-product-safety-info-gpsr' ),
						'add_new_item'  => __( 'Add responsible person', 'lakesidedigital-product-safety-info-gpsr' ),
						'edit_item'     => __( 'Edit responsible person', 'lakesidedigital-product-safety-info-gpsr' ),
						'menu_name'     => __( 'Responsible persons', 'lakesidedigital-product-safety-info-gpsr' ),
						'all_items'     => __( 'Responsible persons', 'lakesidedigital-product-safety-info-gpsr' ),
						'not_found'     => __( 'No responsible persons found.', 'lakesidedigital-product-safety-info-gpsr' ),
					),
				)
			)
		);
	}

	/**
	 * Placeholder text for the title field.
	 *
	 * @param string  $text Default placeholder.
	 * @param WP_Post $post Current post.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		if ( in_array( $post->post_type, self::types(), true ) ) {
			return __( 'Name, registered trade name or trademark', 'lakesidedigital-product-safety-info-gpsr' );
		}
		return $text;
	}

	/**
	 * Register the contact details meta box.
	 */
	public static function add_meta_boxes() {
		foreach ( self::types() as $type ) {
			add_meta_box(
				'psig_contact',
				__( 'Contact details', 'lakesidedigital-product-safety-info-gpsr' ),
				array( __CLASS__, 'render_meta_box' ),
				$type,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render the contact details meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'psig_save_entity', 'psig_entity_nonce' );
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( self::fields() as $key => $label ) {
			$value = (string) get_post_meta( $post->ID, $key, true );
			$id    = 'psig' . str_replace( '_psig', '', $key );
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
			if ( '_psig_address' === $key ) {
				echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $value ) . '</textarea>';
			} else {
				$type = '_psig_email' === $key ? 'email' : ( '_psig_url' === $key ? 'url' : 'text' );
				echo '<input type="' . esc_attr( $type ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
			}
			echo '</td></tr>';
		}

		if ( self::MANUFACTURER === $post->post_type ) {
			$outside = (bool) get_post_meta( $post->ID, '_psig_outside_eu', true );
			echo '<tr><th scope="row">' . esc_html__( 'Location', 'lakesidedigital-product-safety-info-gpsr' ) . '</th><td><label><input type="checkbox" name="_psig_outside_eu" value="1" ' . checked( $outside, true, false ) . ' /> ';
			echo esc_html__( 'Manufacturer is established outside the EU (an EU responsible person should be shown)', 'lakesidedigital-product-safety-info-gpsr' ) . '</label></td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Provide a postal address and at least one electronic contact (email or website).', 'lakesidedigital-product-safety-info-gpsr' ) . '</p>';
	}

	/**
	 * Save meta box values.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['psig_entity_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['psig_entity_nonce'] ) ), 'psig_save_entity' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$address = isset( $_POST['_psig_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_psig_address'] ) ) : '';
		$email   = isset( $_POST['_psig_email'] ) ? sanitize_email( wp_unslash( $_POST['_psig_email'] ) ) : '';
		$url     = isset( $_POST['_psig_url'] ) ? esc_url_raw( wp_unslash( $_POST['_psig_url'] ) ) : '';
		$phone   = isset( $_POST['_psig_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_phone'] ) ) : '';

		update_post_meta( $post_id, '_psig_address', $address );
		update_post_meta( $post_id, '_psig_email', $email );
		update_post_meta( $post_id, '_psig_url', $url );
		update_post_meta( $post_id, '_psig_phone', $phone );

		if ( self::MANUFACTURER === get_post_type( $post_id ) ) {
			update_post_meta( $post_id, '_psig_outside_eu', empty( $_POST['_psig_outside_eu'] ) ? '' : '1' );
		}
	}

	/**
	 * Load an entity as a plain array.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Expected post type.
	 * @return array<string, mixed>|null
	 */
	public static function get( $id, $type ) {
		$id   = absint( $id );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || $type !== $post->post_type || 'publish' !== $post->post_status ) {
			return null;
		}
		return array(
			'id'         => $post->ID,
			'name'       => get_the_title( $post ),
			'address'    => (string) get_post_meta( $post->ID, '_psig_address', true ),
			'email'      => (string) get_post_meta( $post->ID, '_psig_email', true ),
			'url'        => (string) get_post_meta( $post->ID, '_psig_url', true ),
			'phone'      => (string) get_post_meta( $post->ID, '_psig_phone', true ),
			'outside_eu' => (bool) get_post_meta( $post->ID, '_psig_outside_eu', true ),
		);
	}

	/**
	 * Options for select fields (ID => title).
	 *
	 * @param string $type Post type.
	 * @return array<int, string>
	 */
	public static function options( $type ) {
		$posts = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'publish',
				'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Admin select list, bounded.
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$out[ $post->ID ] = get_the_title( $post );
		}
		return $out;
	}
}
