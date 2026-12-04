<?php
/**
 * Shortcodes for placing plugin-managed content on any page.
 * They work in the block editor's Shortcode block and in classic content.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Shortcodes {

	public static function init() {
		add_shortcode( 'bbn_voter_links', array( __CLASS__, 'voter_links' ) );
		add_shortcode( 'bbn_key_dates', array( __CLASS__, 'key_dates' ) );
		add_shortcode( 'bbn_initiatives', array( __CLASS__, 'initiatives' ) );
		add_shortcode( 'bbn_resources', array( __CLASS__, 'resources' ) );
		add_shortcode( 'bbn_signup_form', array( 'BBN_Signups', 'render_form' ) );
		add_shortcode( 'bbn_join_button', array( __CLASS__, 'join_button' ) );
		add_shortcode( 'bbn_contact', array( __CLASS__, 'contact' ) );
		add_shortcode( 'bbn_last_reviewed', array( __CLASS__, 'last_reviewed' ) );
	}

	/** Reference list for the admin Help screen. */
	public static function reference() {
		return array(
			'[bbn_voter_links]'                                 => __( 'Cards linking to official Nebraska voter tools. Pick some with keys="voter_id,state_id". Use style="list" for a plain list.', 'bbn-site' ),
			'[bbn_key_dates]'                                   => __( 'Upcoming election dates. Options: election="2028 Primary", category="registration", limit="5", show_past="1".', 'bbn-site' ),
			'[bbn_initiatives]'                                 => __( 'Initiative cards. Options: status="active,won".', 'bbn-site' ),
			'[bbn_resources]'                                   => __( 'Videos, podcasts and articles. Options: type="video", limit="6".', 'bbn-site' ),
			'[bbn_signup_form]'                                 => __( 'The Join the Movement sign-up form.', 'bbn-site' ),
			'[bbn_join_button text="Join the Movement"]'         => __( 'A button linking to the Join page set in Settings.', 'bbn-site' ),
			'[bbn_contact]'                                     => __( 'Contact email and social links from Settings.', 'bbn-site' ),
			'[bbn_last_reviewed]'                               => __( 'The page’s “Last reviewed” date. Added automatically when that setting is on.', 'bbn-site' ),
		);
	}

	private static function list_attr( $value ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ) ) );
	}

	/* ------------------------------------------------------------------ */

	public static function voter_links( $atts ) {
		$atts  = shortcode_atts( array( 'keys' => '', 'style' => 'cards' ), $atts, 'bbn_voter_links' );
		$links = BBN_Settings::get( 'links' );
		$keys  = self::list_attr( $atts['keys'] );
		if ( $keys ) {
			$links = array_intersect_key( $links, array_flip( $keys ) );
			// Keep the order the editor asked for.
			$links = array_replace( array_intersect_key( array_flip( $keys ), $links ), $links );
		}
		$links = array_filter(
			$links,
			static function ( $l ) {
				return ! empty( $l['url'] );
			}
		);
		if ( ! $links ) {
			return '';
		}
		$list = 'list' === $atts['style'];
		$html = $list ? '<ul class="bbn-link-list">' : '<div class="bbn-cards bbn-cards--links">';
		foreach ( $links as $l ) {
			if ( $list ) {
				$html .= sprintf( '<li><a href="%1$s">%2$s</a>%3$s</li>', esc_url( $l['url'] ), esc_html( $l['label'] ), $l['note'] ? ' <span class="bbn-muted">— ' . esc_html( $l['note'] ) . '</span>' : '' );
			} else {
				$html .= sprintf(
					'<a class="bbn-card bbn-card--link" href="%1$s"><span class="bbn-card__title">%2$s</span>%3$s<span class="bbn-card__more" aria-hidden="true">→</span></a>',
					esc_url( $l['url'] ),
					esc_html( $l['label'] ),
					$l['note'] ? '<span class="bbn-card__text">' . esc_html( $l['note'] ) . '</span>' : ''
				);
			}
		}
		$html .= $list ? '</ul>' : '</div>';
		return $html;
	}

	public static function key_dates( $atts ) {
		$atts = shortcode_atts(
			array(
				'election'  => '',
				'category'  => '',
				'limit'     => 0,
				'show_past' => 0,
				'empty'     => __( 'Dates for the next election will be posted soon. Check the Secretary of State’s election calendar in the meantime.', 'bbn-site' ),
			),
			$atts,
			'bbn_key_dates'
		);

		$meta = array();
		if ( ! $atts['show_past'] ) {
			// Keep a range visible until its end date has passed.
			$meta[] = array(
				'relation' => 'OR',
				array( 'key' => '_bbn_date', 'value' => BBN_Content_Types::today(), 'compare' => '>=', 'type' => 'CHAR' ),
				array( 'key' => '_bbn_end_date', 'value' => BBN_Content_Types::today(), 'compare' => '>=', 'type' => 'CHAR' ),
			);
		}
		if ( $atts['election'] ) {
			$meta[] = array( 'key' => '_bbn_election', 'value' => sanitize_text_field( $atts['election'] ) );
		}
		$cats = self::list_attr( $atts['category'] );
		if ( $cats ) {
			$meta[] = array( 'key' => '_bbn_category', 'value' => $cats, 'compare' => 'IN' );
		}

		$q = new WP_Query(
			array(
				'post_type'      => 'bbn_key_date',
				'post_status'    => 'publish',
				'posts_per_page' => $atts['limit'] ? absint( $atts['limit'] ) : 100,
				'meta_key'       => '_bbn_date', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'meta_value',
				'order'          => 'ASC',
				'meta_query'     => $meta ? array_merge( array( 'relation' => 'AND' ), $meta ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
				'no_found_rows'  => true,
			)
		);

		if ( ! $q->have_posts() ) {
			$cal = BBN_Settings::link( 'voter_info' );
			$out = '<p class="bbn-empty">' . esc_html( $atts['empty'] );
			if ( $cal && $cal['url'] ) {
				$out .= ' <a href="' . esc_url( $cal['url'] ) . '">' . esc_html( $cal['label'] ) . '</a>';
			}
			return $out . '</p>';
		}

		$cats_labels = BBN_Content_Types::date_categories();
		$today       = BBN_Content_Types::today();
		$html        = '<ol class="bbn-dates">';
		foreach ( $q->posts as $p ) {
			$d     = get_post_meta( $p->ID, '_bbn_date', true );
			$end   = get_post_meta( $p->ID, '_bbn_end_date', true );
			$time  = get_post_meta( $p->ID, '_bbn_time', true );
			$cat   = get_post_meta( $p->ID, '_bbn_category', true );
			$elec  = get_post_meta( $p->ID, '_bbn_election', true );
			$src   = get_post_meta( $p->ID, '_bbn_source_url', true );
			$past  = ( $end ? $end : $d ) < $today;
			$ts    = strtotime( $d . ' 12:00:00' );
			$html .= sprintf(
				'<li class="bbn-date bbn-date--%1$s%2$s">',
				esc_attr( $cat ? $cat : 'other' ),
				$past ? ' bbn-date--past' : ''
			);
			$html .= '<time class="bbn-date__chip" datetime="' . esc_attr( $d ) . '"><span class="bbn-date__month">' . esc_html( wp_date( 'M', $ts, new DateTimeZone( 'UTC' ) ) ) . '</span><span class="bbn-date__day">' . esc_html( wp_date( 'j', $ts, new DateTimeZone( 'UTC' ) ) ) . '</span></time>';
			$html .= '<div class="bbn-date__body">';
			$html .= '<p class="bbn-date__title">' . esc_html( get_the_title( $p ) ) . '</p>';
			$when  = BBN_Content_Types::format_date( $d, 'l, F j, Y' );
			if ( $end ) {
				$when .= ' – ' . BBN_Content_Types::format_date( $end, 'l, F j, Y' );
			}
			if ( $time ) {
				$when .= ', ' . $time;
			}
			$tags = array_filter( array( isset( $cats_labels[ $cat ] ) ? $cats_labels[ $cat ] : '', $elec ) );
			$html .= '<p class="bbn-date__meta">' . esc_html( $when ) . ( $tags ? ' · ' . esc_html( implode( ' · ', $tags ) ) : '' ) . '</p>';
			if ( $p->post_excerpt ) {
				$html .= '<p class="bbn-date__note">' . esc_html( $p->post_excerpt ) . '</p>';
			}
			if ( $src ) {
				$html .= '<p class="bbn-date__source"><a href="' . esc_url( $src ) . '">' . esc_html__( 'Official source', 'bbn-site' ) . '</a></p>';
			}
			$html .= '</div></li>';
		}
		return $html . '</ol>';
	}

	public static function initiatives( $atts ) {
		$atts     = shortcode_atts( array( 'status' => '' ), $atts, 'bbn_initiatives' );
		$statuses = self::list_attr( $atts['status'] );
		$args     = array(
			'post_type'      => 'bbn_initiative',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'no_found_rows'  => true,
		);
		if ( $statuses ) {
			$args['meta_query'] = array( array( 'key' => '_bbn_status', 'value' => $statuses, 'compare' => 'IN' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$q = new WP_Query( $args );
		if ( ! $q->have_posts() ) {
			return '';
		}
		$labels = BBN_Content_Types::initiative_statuses();
		$html   = '<div class="bbn-cards bbn-cards--initiatives">';
		foreach ( $q->posts as $p ) {
			$status = get_post_meta( $p->ID, '_bbn_status', true );
			$status = $status ? $status : 'active';
			$note   = get_post_meta( $p->ID, '_bbn_status_note', true );
			$bill   = get_post_meta( $p->ID, '_bbn_bill_number', true );
			$bill_u = get_post_meta( $p->ID, '_bbn_bill_url', true );
			$more   = get_post_meta( $p->ID, '_bbn_learn_more_url', true );
			$html  .= '<article class="bbn-card bbn-card--initiative bbn-status--' . esc_attr( $status ) . '">';
			if ( has_post_thumbnail( $p ) ) {
				$html .= get_the_post_thumbnail( $p, 'medium_large', array( 'class' => 'bbn-card__image' ) );
			}
			$html .= '<span class="bbn-badge">' . esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : '' ) . '</span>';
			$html .= '<h3 class="bbn-card__title">' . esc_html( get_the_title( $p ) ) . '</h3>';
			$summary = $p->post_excerpt ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( $p->post_content ), 40 );
			if ( $summary ) {
				$html .= '<p class="bbn-card__text">' . esc_html( $summary ) . '</p>';
			}
			if ( $note ) {
				$html .= '<p class="bbn-card__note">' . esc_html( $note ) . '</p>';
			}
			$links = array();
			if ( $bill ) {
				$links[] = $bill_u ? '<a href="' . esc_url( $bill_u ) . '">' . esc_html( $bill ) . '</a>' : esc_html( $bill );
			}
			if ( $more ) {
				$links[] = '<a href="' . esc_url( $more ) . '">' . esc_html__( 'Learn more', 'bbn-site' ) . ' <span class="screen-reader-text">' . esc_html( get_the_title( $p ) ) . '</span></a>';
			}
			if ( $links ) {
				$html .= '<p class="bbn-card__links">' . implode( ' · ', $links ) . '</p>';
			}
			$html .= '</article>';
		}
		return $html . '</div>';
	}

	public static function resources( $atts ) {
		$atts  = shortcode_atts( array( 'type' => '', 'limit' => 0 ), $atts, 'bbn_resources' );
		$types = self::list_attr( $atts['type'] );
		$args  = array(
			'post_type'      => 'bbn_resource',
			'post_status'    => 'publish',
			'posts_per_page' => $atts['limit'] ? absint( $atts['limit'] ) : 50,
			'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'no_found_rows'  => true,
		);
		if ( $types ) {
			$args['meta_query'] = array( array( 'key' => '_bbn_type', 'value' => $types, 'compare' => 'IN' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		$q = new WP_Query( $args );
		if ( ! $q->have_posts() ) {
			return '';
		}
		$labels = BBN_Content_Types::resource_types();
		$html   = '<div class="bbn-cards bbn-cards--resources">';
		foreach ( $q->posts as $p ) {
			$url    = get_post_meta( $p->ID, '_bbn_url', true );
			$type   = get_post_meta( $p->ID, '_bbn_type', true );
			$source = get_post_meta( $p->ID, '_bbn_source_name', true );
			$pub    = get_post_meta( $p->ID, '_bbn_published', true );
			$embed  = get_post_meta( $p->ID, '_bbn_embed', true );
			$html  .= '<article class="bbn-card bbn-card--resource">';
			if ( $embed && $url ) {
				$player = wp_oembed_get( $url );
				if ( $player ) {
					$html .= '<div class="bbn-embed">' . $player . '</div>';
				}
			} elseif ( has_post_thumbnail( $p ) ) {
				$html .= get_the_post_thumbnail( $p, 'medium_large', array( 'class' => 'bbn-card__image' ) );
			}
			$html .= '<span class="bbn-badge">' . esc_html( isset( $labels[ $type ] ) ? $labels[ $type ] : '' ) . '</span>';
			$title = esc_html( get_the_title( $p ) );
			$html .= '<h3 class="bbn-card__title">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $title . '</a>' : $title ) . '</h3>';
			$meta  = array_filter( array( $source, $pub ? BBN_Content_Types::format_date( $pub ) : '' ) );
			if ( $meta ) {
				$html .= '<p class="bbn-card__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}
			if ( $p->post_excerpt ) {
				$html .= '<p class="bbn-card__text">' . esc_html( $p->post_excerpt ) . '</p>';
			}
			$html .= '</article>';
		}
		return $html . '</div>';
	}

	public static function join_button( $atts ) {
		$atts = shortcode_atts( array( 'text' => __( 'Join the Movement', 'bbn-site' ) ), $atts, 'bbn_join_button' );
		$url  = BBN_Settings::join_url();
		if ( ! $url ) {
			return '';
		}
		return '<p class="bbn-cta"><a class="bbn-button" href="' . esc_url( $url ) . '">' . esc_html( $atts['text'] ) . '</a></p>';
	}

	public static function contact() {
		$s      = BBN_Settings::all();
		$social = array(
			'facebook_url'  => 'Facebook',
			'instagram_url' => 'Instagram',
			'x_url'         => 'X',
			'youtube_url'   => 'YouTube',
		);
		$items = array();
		if ( $s['contact_email'] ) {
			$items[] = '<a href="mailto:' . esc_attr( antispambot( $s['contact_email'] ) ) . '">' . esc_html( antispambot( $s['contact_email'] ) ) . '</a>';
		}
		foreach ( $social as $key => $label ) {
			if ( $s[ $key ] ) {
				$items[] = '<a href="' . esc_url( $s[ $key ] ) . '">' . esc_html( $label ) . '</a>';
			}
		}
		if ( ! $items ) {
			return '';
		}
		return '<ul class="bbn-contact"><li>' . implode( '</li><li>', $items ) . '</li></ul>';
	}

	public static function last_reviewed( $atts = array(), $content = '', $tag = '', $post_id = 0 ) {
		$post_id = $post_id ? $post_id : get_the_ID();
		$d       = $post_id ? get_post_meta( $post_id, '_bbn_last_reviewed', true ) : '';
		if ( ! $d ) {
			return '';
		}
		return '<p class="bbn-reviewed">' . sprintf(
			/* translators: %s: date */
			esc_html__( 'Last reviewed %s', 'bbn-site' ),
			'<time datetime="' . esc_attr( $d ) . '">' . esc_html( BBN_Content_Types::format_date( $d ) ) . '</time>'
		) . '</p>';
	}
}
