<?php
/**
 * Application types as editable data (custom post type).
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Application types.
 */
class PUS_Types {

	const POST_TYPE = 'pus_app_type';

	/**
	 * Meta fields: key => [label, type, help].
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'_pus_percent'        => array( 'Bidrag i procent av kostnaden', 'number', 'Till exempel 50 eller 75.' ),
			'_pus_cap'            => array( 'Tak (kr)', 'number', 'Högsta bidrag i hela kronor.' ),
			'_pus_cap_note'       => array( 'Text efter taket', 'text', 'Valfritt, till exempel "per termin".' ),
			'_pus_form_id'        => array( 'Forminator-formulär (ID)', 'number', 'Lämna tomt för att använda portalens standardformulär. ID står i Forminators formulärlista och i kortkoden.' ),
			'_pus_title_field'    => array( 'Forminator: fält för ansökans namn', 'text', 'Fältets ID i Forminator, till exempel text-1. Valfritt.' ),
			'_pus_amount_field'   => array( 'Forminator: fält för sökt belopp', 'text', 'Fältets ID i Forminator, till exempel number-1 eller currency-1.' ),
		);
	}

	/**
	 * Hook registration.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
	}

	/**
	 * Register the post type (admin only, not public).
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => 'Ansökningstyper',
					'singular_name' => 'Ansökningstyp',
					'add_new'       => 'Lägg till typ',
					'add_new_item'  => 'Lägg till ansökningstyp',
					'edit_item'     => 'Redigera ansökningstyp',
					'menu_name'     => 'Ansökningstyper',
					'all_items'     => 'Ansökningstyper',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'pus-portal',
				'supports'        => array( 'title', 'editor', 'page-attributes' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'hierarchical'    => false,
			)
		);
	}

	/**
	 * Meta box.
	 */
	public static function add_meta_box() {
		add_meta_box( 'pus_type_settings', 'Bidragsregler och formulär', array( __CLASS__, 'render_meta_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Render meta box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'pus_type_save', 'pus_type_nonce' );
		echo '<p>Texten i rutan ovan visas för föreningen när de väljer typ. Ordning styrs av "Ordning" under Sidattribut.</p>';
		echo '<table class="form-table">';
		foreach ( self::fields() as $key => $field ) {
			$value = get_post_meta( $post->ID, $key, true );
			printf(
				'<tr><th><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%1$s" value="%4$s" class="regular-text" %5$s><p class="description">%6$s</p></td></tr>',
				esc_attr( $key ),
				esc_html( $field[0] ),
				esc_attr( $field[1] ),
				esc_attr( $value ),
				'number' === $field[1] ? 'min="0" step="1"' : '',
				esc_html( $field[2] )
			);
		}
		echo '</table>';
		if ( ! class_exists( 'Forminator' ) ) {
			echo '<p><em>Forminator är inte aktivt. Portalens standardformulär används.</em></p>';
		}
	}

	/**
	 * Save meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['pus_type_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pus_type_nonce'] ) ), 'pus_type_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || self::POST_TYPE !== $post->post_type ) {
			return;
		}
		foreach ( self::fields() as $key => $field ) {
			$raw = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			if ( 'number' === $field[1] ) {
				$raw = '' === $raw ? '' : (string) absint( $raw );
			} else {
				$raw = '_pus_cap_note' === $key ? $raw : sanitize_key( $raw );
			}
			update_post_meta( $post_id, $key, $raw );
		}
	}

	/**
	 * List columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : null;
		unset( $columns['date'] );
		$columns['pus_rule'] = 'Bidrag';
		$columns['pus_form'] = 'Formulär';
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * List column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column_content( $column, $post_id ) {
		if ( 'pus_rule' === $column ) {
			echo esc_html( self::rule_text( $post_id ) );
		} elseif ( 'pus_form' === $column ) {
			$form_id = (int) get_post_meta( $post_id, '_pus_form_id', true );
			echo $form_id ? esc_html( 'Forminator #' . $form_id ) : 'Standardformulär';
		}
	}

	/**
	 * Published types in menu order.
	 *
	 * @return WP_Post[]
	 */
	public static function get_active() {
		return get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
			)
		);
	}

	/**
	 * A published type by ID.
	 *
	 * @param int $id Type ID.
	 * @return WP_Post|null
	 */
	public static function get( $id ) {
		$post = get_post( (int) $id );
		return ( $post && self::POST_TYPE === $post->post_type ) ? $post : null;
	}

	/**
	 * Type name or fallback.
	 *
	 * @param int $id Type ID.
	 * @return string
	 */
	public static function name( $id ) {
		$post = self::get( $id );
		return $post ? $post->post_title : 'Okänd typ';
	}

	/**
	 * Rule text, e.g. "50 % av kostnaden – max 14 000 kr".
	 *
	 * @param int $id Type ID.
	 * @return string
	 */
	public static function rule_text( $id ) {
		$percent = get_post_meta( $id, '_pus_percent', true );
		$cap     = get_post_meta( $id, '_pus_cap', true );
		$note    = get_post_meta( $id, '_pus_cap_note', true );
		$parts   = array();
		if ( '' !== $percent ) {
			$parts[] = (int) $percent . ' % av kostnaden';
		}
		if ( '' !== $cap ) {
			$parts[] = 'max ' . PUS_Data::format_amount( (int) $cap ) . ( $note ? ' ' . $note : '' );
		}
		return implode( ' – ', $parts );
	}

	/**
	 * Linked Forminator form ID (0 if built-in form is used).
	 *
	 * @param int $id Type ID.
	 * @return int
	 */
	public static function form_id( $id ) {
		return class_exists( 'Forminator' ) ? (int) get_post_meta( $id, '_pus_form_id', true ) : 0;
	}

	/**
	 * Find the published type linked to a Forminator form.
	 *
	 * @param int $form_id Forminator form ID.
	 * @return WP_Post|null
	 */
	public static function type_for_form( $form_id ) {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'meta_key'       => '_pus_form_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key
				'meta_value'     => (string) (int) $form_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value
			)
		);
		return $posts ? $posts[0] : null;
	}
}
