<?php
/**
 * Custom content types managed under the Better Ballots menu:
 * Initiatives, Key Dates and Resources, plus review/SEO fields on pages.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Content_Types {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );

		add_filter( 'manage_bbn_key_date_posts_columns', array( __CLASS__, 'date_columns' ) );
		add_action( 'manage_bbn_key_date_posts_custom_column', array( __CLASS__, 'date_column_value' ), 10, 2 );
		add_filter( 'manage_edit-bbn_key_date_sortable_columns', array( __CLASS__, 'date_sortable' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'admin_date_order' ) );

		add_filter( 'manage_bbn_initiative_posts_columns', array( __CLASS__, 'initiative_columns' ) );
		add_action( 'manage_bbn_initiative_posts_custom_column', array( __CLASS__, 'initiative_column_value' ), 10, 2 );

		add_filter( 'manage_bbn_resource_posts_columns', array( __CLASS__, 'resource_columns' ) );
		add_action( 'manage_bbn_resource_posts_custom_column', array( __CLASS__, 'resource_column_value' ), 10, 2 );
	}

	/* ------------------------------------------------------------------ */
	/* Field definitions                                                   */
	/* ------------------------------------------------------------------ */

	public static function initiative_statuses() {
		return array(
			'active'   => __( 'Working on it', 'bbn-site' ),
			'won'      => __( 'Now law', 'bbn-site' ),
			'watching' => __( 'Watching', 'bbn-site' ),
			'archived' => __( 'Archived', 'bbn-site' ),
		);
	}

	public static function date_categories() {
		return array(
			'registration' => __( 'Registration', 'bbn-site' ),
			'mail'         => __( 'Vote by mail', 'bbn-site' ),
			'early'        => __( 'Early voting', 'bbn-site' ),
			'election'     => __( 'Election Day', 'bbn-site' ),
			'legislature'  => __( 'Legislature', 'bbn-site' ),
			'event'        => __( 'Event', 'bbn-site' ),
			'other'        => __( 'Other', 'bbn-site' ),
		);
	}

	public static function resource_types() {
		return array(
			'video'   => __( 'Video', 'bbn-site' ),
			'podcast' => __( 'Podcast', 'bbn-site' ),
			'article' => __( 'Article', 'bbn-site' ),
			'report'  => __( 'Research or report', 'bbn-site' ),
			'tool'    => __( 'Tool or website', 'bbn-site' ),
		);
	}

	/**
	 * Meta fields per post type. Each field: label, type, options?, help?
	 */
	public static function fields( $post_type ) {
		switch ( $post_type ) {
			case 'bbn_initiative':
				return array(
					'_bbn_status'         => array( 'label' => __( 'Status', 'bbn-site' ), 'type' => 'select', 'options' => self::initiative_statuses() ),
					'_bbn_status_note'    => array( 'label' => __( 'Status note', 'bbn-site' ), 'type' => 'text', 'help' => __( 'Short line shown on the card, e.g. “Became law in 2024 (LB 20).”', 'bbn-site' ) ),
					'_bbn_achieved_date'  => array( 'label' => __( 'Date won', 'bbn-site' ), 'type' => 'date', 'help' => __( 'For initiatives that became law.', 'bbn-site' ) ),
					'_bbn_bill_number'    => array( 'label' => __( 'Current bill', 'bbn-site' ), 'type' => 'text', 'help' => __( 'e.g. LB 125. Leave blank if there is no live bill.', 'bbn-site' ) ),
					'_bbn_bill_url'       => array( 'label' => __( 'Bill link', 'bbn-site' ), 'type' => 'url' ),
					'_bbn_learn_more_url' => array( 'label' => __( 'Learn more page', 'bbn-site' ), 'type' => 'url', 'help' => __( 'Usually the page on this site about this reform.', 'bbn-site' ) ),
				);
			case 'bbn_key_date':
				return array(
					'_bbn_date'       => array( 'label' => __( 'Date', 'bbn-site' ), 'type' => 'date', 'required' => true ),
					'_bbn_end_date'   => array( 'label' => __( 'End date (optional)', 'bbn-site' ), 'type' => 'date', 'help' => __( 'For ranges such as an early-voting period.', 'bbn-site' ) ),
					'_bbn_time'       => array( 'label' => __( 'Time (optional)', 'bbn-site' ), 'type' => 'text', 'help' => __( 'e.g. “by 6 p.m.” or “close of business”.', 'bbn-site' ) ),
					'_bbn_category'   => array( 'label' => __( 'Category', 'bbn-site' ), 'type' => 'select', 'options' => self::date_categories() ),
					'_bbn_election'   => array( 'label' => __( 'Election', 'bbn-site' ), 'type' => 'text', 'help' => __( 'e.g. “2028 Primary”. Used to group and filter dates.', 'bbn-site' ) ),
					'_bbn_source_url' => array( 'label' => __( 'Source', 'bbn-site' ), 'type' => 'url', 'help' => __( 'Link to the official calendar this date came from.', 'bbn-site' ) ),
				);
			case 'bbn_resource':
				return array(
					'_bbn_url'          => array( 'label' => __( 'Link', 'bbn-site' ), 'type' => 'url', 'required' => true ),
					'_bbn_type'         => array( 'label' => __( 'Type', 'bbn-site' ), 'type' => 'select', 'options' => self::resource_types() ),
					'_bbn_source_name'  => array( 'label' => __( 'Source or publisher', 'bbn-site' ), 'type' => 'text' ),
					'_bbn_published'    => array( 'label' => __( 'Published', 'bbn-site' ), 'type' => 'date' ),
					'_bbn_last_checked' => array( 'label' => __( 'Link last checked', 'bbn-site' ), 'type' => 'date', 'help' => __( 'Update when you confirm the link still works.', 'bbn-site' ) ),
					'_bbn_embed'        => array( 'label' => __( 'Embed the video or audio player', 'bbn-site' ), 'type' => 'checkbox' ),
				);
			case 'page':
				return array(
					'_bbn_last_reviewed' => array( 'label' => __( 'Content last reviewed', 'bbn-site' ), 'type' => 'date', 'help' => __( 'Set this whenever you confirm the facts on this page are still current.', 'bbn-site' ) ),
					'_bbn_description'   => array( 'label' => __( 'Search and social summary', 'bbn-site' ), 'type' => 'textarea', 'help' => __( 'One or two sentences shown in search results and link previews.', 'bbn-site' ) ),
				);
		}
		return array();
	}

	/* ------------------------------------------------------------------ */
	/* Registration                                                        */
	/* ------------------------------------------------------------------ */

	public static function register() {
		$common = array(
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'bbn',
			'show_in_rest' => true,
			'map_meta_cap' => true,
		);

		register_post_type(
			'bbn_initiative',
			array_merge(
				$common,
				array(
					'labels'          => self::labels( __( 'Initiative', 'bbn-site' ), __( 'Initiatives', 'bbn-site' ) ),
					'capability_type' => 'page',
					'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				)
			)
		);

		register_post_type(
			'bbn_key_date',
			array_merge(
				$common,
				array(
					'labels'          => self::labels( __( 'Key Date', 'bbn-site' ), __( 'Key Dates', 'bbn-site' ) ),
					'capability_type' => 'page',
					'supports'        => array( 'title', 'excerpt' ),
				)
			)
		);

		register_post_type(
			'bbn_resource',
			array_merge(
				$common,
				array(
					'labels'          => self::labels( __( 'Resource', 'bbn-site' ), __( 'Resources', 'bbn-site' ) ),
					'capability_type' => 'page',
					'supports'        => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
				)
			)
		);

		foreach ( array( 'bbn_initiative', 'bbn_key_date', 'bbn_resource', 'page' ) as $type ) {
			foreach ( self::fields( $type ) as $key => $field ) {
				register_post_meta(
					$type,
					$key,
					array(
						'type'          => 'checkbox' === $field['type'] ? 'boolean' : 'string',
						'single'        => true,
						'show_in_rest'  => true,
						'auth_callback' => static function () {
							return current_user_can( 'edit_pages' );
						},
					)
				);
			}
		}
	}

	private static function labels( $singular, $plural ) {
		return array(
			'name'               => $plural,
			'singular_name'      => $singular,
			'menu_name'          => $plural,
			'all_items'          => $plural,
			/* translators: %s: item type */
			'add_new_item'       => sprintf( __( 'Add %s', 'bbn-site' ), $singular ),
			/* translators: %s: item type */
			'edit_item'          => sprintf( __( 'Edit %s', 'bbn-site' ), $singular ),
			/* translators: %s: item type */
			'new_item'           => sprintf( __( 'New %s', 'bbn-site' ), $singular ),
			/* translators: %s: item type */
			'search_items'       => sprintf( __( 'Search %s', 'bbn-site' ), $plural ),
			/* translators: %s: item type */
			'not_found'          => sprintf( __( 'No %s yet.', 'bbn-site' ), strtolower( $plural ) ),
			'not_found_in_trash' => __( 'Nothing in the trash.', 'bbn-site' ),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Meta boxes                                                          */
	/* ------------------------------------------------------------------ */

	public static function add_meta_boxes() {
		$titles = array(
			'bbn_initiative' => __( 'Initiative details', 'bbn-site' ),
			'bbn_key_date'   => __( 'Date details', 'bbn-site' ),
			'bbn_resource'   => __( 'Resource details', 'bbn-site' ),
			'page'           => __( 'Better Ballots: review and summary', 'bbn-site' ),
		);
		foreach ( $titles as $type => $title ) {
			add_meta_box( 'bbn_fields', $title, array( __CLASS__, 'render_box' ), $type, 'page' === $type ? 'side' : 'normal', 'high' );
		}
	}

	public static function render_box( $post ) {
		wp_nonce_field( 'bbn_save_fields', 'bbn_fields_nonce' );
		echo '<div class="bbn-fields">';
		foreach ( self::fields( $post->post_type ) as $key => $field ) {
			$value = get_post_meta( $post->ID, $key, true );
			$id    = 'bbn' . $key;
			echo '<p class="bbn-field">';
			if ( 'checkbox' === $field['type'] ) {
				printf(
					'<label><input type="checkbox" name="%1$s" id="%2$s" value="1" %3$s> %4$s</label>',
					esc_attr( $key ),
					esc_attr( $id ),
					checked( (bool) $value, true, false ),
					esc_html( $field['label'] )
				);
			} else {
				printf( '<label for="%1$s"><strong>%2$s</strong></label><br>', esc_attr( $id ), esc_html( $field['label'] ) );
				switch ( $field['type'] ) {
					case 'select':
						printf( '<select name="%1$s" id="%2$s">', esc_attr( $key ), esc_attr( $id ) );
						foreach ( $field['options'] as $opt => $label ) {
							printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
						}
						echo '</select>';
						break;
					case 'textarea':
						printf( '<textarea name="%1$s" id="%2$s" rows="3" class="widefat">%3$s</textarea>', esc_attr( $key ), esc_attr( $id ), esc_textarea( $value ) );
						break;
					default:
						printf(
							'<input type="%1$s" name="%2$s" id="%3$s" value="%4$s" class="widefat" %5$s>',
							esc_attr( 'url' === $field['type'] ? 'url' : ( 'date' === $field['type'] ? 'date' : 'text' ) ),
							esc_attr( $key ),
							esc_attr( $id ),
							esc_attr( $value ),
							! empty( $field['required'] ) ? 'required' : ''
						);
				}
			}
			if ( ! empty( $field['help'] ) ) {
				printf( '<br><span class="description">%s</span>', esc_html( $field['help'] ) );
			}
			echo '</p>';
		}
		if ( 'page' === $post->post_type ) {
			printf(
				'<p><button type="button" class="button bbn-set-today" data-target="bbn_bbn_last_reviewed">%s</button></p>',
				esc_html__( 'Mark reviewed today', 'bbn-site' )
			);
		}
		echo '</div>';
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['bbn_fields_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bbn_fields_nonce'] ), 'bbn_save_fields' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( self::fields( $post->post_type ) as $key => $field ) {
			$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per type below.
			switch ( $field['type'] ) {
				case 'checkbox':
					$value = $raw ? '1' : '';
					break;
				case 'url':
					$value = esc_url_raw( $raw );
					break;
				case 'date':
					$value = self::clean_date( $raw );
					break;
				case 'select':
					$value = array_key_exists( $raw, $field['options'] ) ? $raw : (string) array_key_first( $field['options'] );
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $raw );
					break;
				default:
					$value = sanitize_text_field( $raw );
			}
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	/** Accept Y-m-d only. */
	public static function clean_date( $raw ) {
		$raw = trim( (string) $raw );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ) {
			list( $y, $m, $d ) = array_map( 'intval', explode( '-', $raw ) );
			if ( checkdate( $m, $d, $y ) ) {
				return $raw;
			}
		}
		return '';
	}

	/** Format a stored Y-m-d date using the site's date format. */
	public static function format_date( $ymd, $format = '' ) {
		if ( ! $ymd ) {
			return '';
		}
		$ts = strtotime( $ymd . ' 12:00:00' );
		return $ts ? wp_date( $format ? $format : get_option( 'date_format' ), $ts, new DateTimeZone( 'UTC' ) ) : '';
	}

	/** Today's date in the site's timezone, Y-m-d. */
	public static function today() {
		return wp_date( 'Y-m-d' );
	}

	/* ------------------------------------------------------------------ */
	/* Admin list columns                                                  */
	/* ------------------------------------------------------------------ */

	public static function date_columns( $cols ) {
		return array(
			'cb'           => $cols['cb'],
			'title'        => __( 'What', 'bbn-site' ),
			'bbn_when'     => __( 'When', 'bbn-site' ),
			'bbn_category' => __( 'Category', 'bbn-site' ),
			'bbn_election' => __( 'Election', 'bbn-site' ),
			'bbn_source'   => __( 'Source', 'bbn-site' ),
		);
	}

	public static function date_column_value( $col, $post_id ) {
		switch ( $col ) {
			case 'bbn_when':
				$d    = get_post_meta( $post_id, '_bbn_date', true );
				$past = $d && $d < self::today();
				echo esc_html( self::format_date( $d ) );
				$end = get_post_meta( $post_id, '_bbn_end_date', true );
				if ( $end ) {
					echo ' – ' . esc_html( self::format_date( $end ) );
				}
				if ( $past ) {
					echo ' <span class="bbn-badge bbn-badge--muted">' . esc_html__( 'Past', 'bbn-site' ) . '</span>';
				}
				break;
			case 'bbn_category':
				$c    = get_post_meta( $post_id, '_bbn_category', true );
				$cats = self::date_categories();
				echo esc_html( isset( $cats[ $c ] ) ? $cats[ $c ] : '' );
				break;
			case 'bbn_election':
				echo esc_html( get_post_meta( $post_id, '_bbn_election', true ) );
				break;
			case 'bbn_source':
				$u = get_post_meta( $post_id, '_bbn_source_url', true );
				echo $u ? '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">' . esc_html__( 'Source', 'bbn-site' ) . '</a>' : '<span class="bbn-badge bbn-badge--warn">' . esc_html__( 'Missing', 'bbn-site' ) . '</span>';
				break;
		}
	}

	public static function date_sortable( $cols ) {
		$cols['bbn_when'] = 'bbn_when';
		return $cols;
	}

	public static function admin_date_order( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'bbn_key_date' !== $query->get( 'post_type' ) ) {
			return;
		}
		$orderby = $query->get( 'orderby' );
		if ( ! $orderby || 'bbn_when' === $orderby ) {
			$query->set( 'meta_key', '_bbn_date' );
			$query->set( 'orderby', 'meta_value' );
			if ( ! $query->get( 'order' ) || ! $orderby ) {
				$query->set( 'order', 'ASC' );
			}
		}
	}

	public static function initiative_columns( $cols ) {
		return array(
			'cb'         => $cols['cb'],
			'title'      => __( 'Initiative', 'bbn-site' ),
			'bbn_status' => __( 'Status', 'bbn-site' ),
			'bbn_bill'   => __( 'Bill', 'bbn-site' ),
			'menu_order' => __( 'Order', 'bbn-site' ),
		);
	}

	public static function initiative_column_value( $col, $post_id ) {
		switch ( $col ) {
			case 'bbn_status':
				$s        = get_post_meta( $post_id, '_bbn_status', true );
				$statuses = self::initiative_statuses();
				echo esc_html( isset( $statuses[ $s ] ) ? $statuses[ $s ] : $statuses['active'] );
				$note = get_post_meta( $post_id, '_bbn_status_note', true );
				if ( $note ) {
					echo '<br><span class="description">' . esc_html( $note ) . '</span>';
				}
				break;
			case 'bbn_bill':
				echo esc_html( get_post_meta( $post_id, '_bbn_bill_number', true ) );
				break;
			case 'menu_order':
				echo (int) get_post_field( 'menu_order', $post_id );
				break;
		}
	}

	public static function resource_columns( $cols ) {
		return array(
			'cb'          => $cols['cb'],
			'title'       => __( 'Resource', 'bbn-site' ),
			'bbn_type'    => __( 'Type', 'bbn-site' ),
			'bbn_pub'     => __( 'Published', 'bbn-site' ),
			'bbn_checked' => __( 'Link checked', 'bbn-site' ),
		);
	}

	public static function resource_column_value( $col, $post_id ) {
		switch ( $col ) {
			case 'bbn_type':
				$t     = get_post_meta( $post_id, '_bbn_type', true );
				$types = self::resource_types();
				echo esc_html( isset( $types[ $t ] ) ? $types[ $t ] : '' );
				break;
			case 'bbn_pub':
				$p = get_post_meta( $post_id, '_bbn_published', true );
				echo $p ? esc_html( self::format_date( $p ) ) : '<span class="bbn-badge bbn-badge--warn">' . esc_html__( 'No date', 'bbn-site' ) . '</span>';
				break;
			case 'bbn_checked':
				$c = get_post_meta( $post_id, '_bbn_last_checked', true );
				echo $c ? esc_html( self::format_date( $c ) ) : '<span class="bbn-badge bbn-badge--warn">' . esc_html__( 'Never', 'bbn-site' ) . '</span>';
				break;
		}
	}
}
