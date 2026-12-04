<?php
/**
 * Front-end look and feel and cleanup: styles, colors, comments off,
 * template leftovers hidden, tracking parameters stripped, search/social tags.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Frontend {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 20 );

		if ( BBN_Settings::get( 'disable_comments' ) ) {
			add_action( 'init', array( __CLASS__, 'remove_comment_support' ), 100 );
			add_filter( 'comments_open', '__return_false', 20 );
			add_filter( 'pings_open', '__return_false', 20 );
			add_filter( 'comments_array', '__return_empty_array', 20 );
			add_filter( 'get_comments_number', '__return_zero', 20 );
			add_filter( 'feed_links_show_comments_feed', '__return_false' );
		}

		if ( BBN_Settings::get( 'meta_tags' ) ) {
			// Jetpack (always on WordPress.com) already prints Open Graph tags.
			// Fix its title and description instead of printing duplicates.
			add_filter( 'jetpack_open_graph_tags', array( __CLASS__, 'jetpack_og' ), 20 );
			add_action( 'wp_head', array( __CLASS__, 'meta_tags' ), 2 );
		}
	}

	public static function remove_comment_support() {
		foreach ( get_post_types() as $type ) {
			if ( post_type_supports( $type, 'comments' ) ) {
				remove_post_type_support( $type, 'comments' );
				remove_post_type_support( $type, 'trackbacks' );
			}
		}
	}

	public static function enqueue() {
		wp_enqueue_style( 'bbn-site', BBN_URL . 'assets/css/bbn.css', array(), BBN_VERSION );
		wp_add_inline_style( 'bbn-site', self::css_variables() );
	}

	public static function css_variables() {
		$s     = BBN_Settings::all();
		$fonts = array(
			'serif' => 'Georgia, "Iowan Old Style", "Times New Roman", serif',
			'sans'  => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
			'theme' => 'inherit',
		);
		$vars = array(
			'--bbn-primary'       => $s['color_primary'],
			'--bbn-accent'        => $s['color_accent'],
			'--bbn-text'          => $s['color_text'],
			'--bbn-bg'            => $s['color_background'],
			'--bbn-on-primary'    => self::readable_on( $s['color_primary'] ),
			'--bbn-on-accent'     => self::readable_on( $s['color_accent'] ),
			'--bbn-font-headings' => isset( $fonts[ $s['font_headings'] ] ) ? $fonts[ $s['font_headings'] ] : $fonts['serif'],
		);
		$css = ':root{';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . $v . ';';
		}
		$css .= '}';
		if ( $s['hide_template_bits'] ) {
			// Sharing buttons, related posts, comment areas and the WordPress.com footer credit.
			$css .= '.sharedaddy,.sd-sharing-enabled,#jp-relatedposts,.jp-relatedposts,#comments,.comments-area,.wp-block-comments,.wp-block-post-comments-form,.wpcom-actionbar-placeholder,.wp-block-jetpack-sharing-buttons,.powered-by-wordpress,.site-info .imprint,.is-style-wpcom-credit,.wp-block-site-credit{display:none!important}';
		}
		return $css;
	}

	/** Pick black or white text for a background color (WCAG relative luminance). */
	public static function readable_on( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return '#ffffff';
		}
		$lum = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			$lum += $w * $c;
		}
		// Contrast against white vs. against near-black (#111).
		$vs_white = 1.05 / ( $lum + 0.05 );
		$vs_black = ( $lum + 0.05 ) / 0.0556;
		return $vs_white >= $vs_black ? '#ffffff' : '#111111';
	}

	public static function body_class( $classes ) {
		$classes[] = 'bbn-site';
		if ( BBN_Settings::get( 'global_styles' ) ) {
			$classes[] = 'bbn-styled';
		}
		return $classes;
	}

	public static function filter_content( $content ) {
		if ( is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( BBN_Settings::get( 'clean_links' ) ) {
			$content = self::strip_tracking( $content );
		}
		if ( BBN_Settings::get( 'show_reviewed' ) && is_page() && false === strpos( $content, 'bbn-reviewed' ) ) {
			$content .= BBN_Shortcodes::last_reviewed( array(), '', '', get_the_ID() );
		}
		return $content;
	}

	/** Remove fbclid, gclid, mc_eid and utm_* from links in content. */
	public static function strip_tracking( $html ) {
		return preg_replace_callback(
			'/\bhref=(["\'])(.*?)\1/i',
			static function ( $m ) {
				$url = html_entity_decode( $m[2], ENT_QUOTES );
				if ( false === strpos( $url, '?' ) ) {
					return $m[0];
				}
				$parts = explode( '#', $url, 2 );
				$split = explode( '?', $parts[0], 2 );
				parse_str( $split[1], $query );
				$kept = array();
				foreach ( $query as $k => $v ) {
					if ( preg_match( '/^(utm_[a-z]+|fbclid|gclid|mc_eid|mc_cid|igshid)$/i', (string) $k ) ) {
						continue;
					}
					$kept[ $k ] = $v;
				}
				if ( count( $kept ) === count( $query ) ) {
					return $m[0];
				}
				$clean = $split[0] . ( $kept ? '?' . http_build_query( $kept ) : '' ) . ( isset( $parts[1] ) ? '#' . $parts[1] : '' );
				return 'href=' . $m[1] . esc_attr( $clean ) . $m[1];
			},
			$html
		);
	}

	/** The summary for the current page: custom field, then excerpt, then tagline. */
	public static function description() {
		if ( is_singular() ) {
			$id   = get_queried_object_id();
			$desc = get_post_meta( $id, '_bbn_description', true );
			if ( ! $desc ) {
				$post = get_post( $id );
				$desc = $post && $post->post_excerpt ? $post->post_excerpt : '';
			}
			if ( $desc ) {
				return wp_strip_all_tags( $desc );
			}
		}
		$blurb = BBN_Settings::get( 'org_blurb' );
		return $blurb ? $blurb : get_bloginfo( 'description' );
	}

	public static function title() {
		if ( is_front_page() ) {
			$tagline = BBN_Settings::get( 'tagline' );
			return BBN_Settings::get( 'org_name' ) . ( $tagline ? ' — ' . $tagline : '' );
		}
		if ( is_singular() ) {
			$t = single_post_title( '', false );
			return $t ? $t . ' — ' . BBN_Settings::get( 'org_name' ) : BBN_Settings::get( 'org_name' );
		}
		return wp_get_document_title();
	}

	public static function jetpack_og( $tags ) {
		$tags['og:title']            = self::title();
		$tags['og:description']      = self::description();
		$tags['twitter:title']       = self::title();
		$tags['twitter:description'] = self::description();
		$tags['og:site_name']        = BBN_Settings::get( 'org_name' );
		// Drop the generic WordPress.com Facebook publisher tag.
		unset( $tags['article:publisher'] );
		return $tags;
	}

	public static function meta_tags() {
		// Leave SEO to a dedicated plugin if one is active.
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'AIOSEO\\Plugin\\AIOSEO' ) ) {
			return;
		}
		$desc = self::description();
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $desc, 300, '…' ) ) . '">' . "\n";
		}
		if ( has_filter( 'jetpack_open_graph_tags' ) && class_exists( 'Jetpack' ) ) {
			return; // Jetpack prints OG tags; filtered above.
		}
		$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$image = '';
		if ( is_singular() && has_post_thumbnail() ) {
			$image = get_the_post_thumbnail_url( null, 'large' );
		} elseif ( has_site_icon() ) {
			$image = get_site_icon_url( 512 );
		}
		$tags = array(
			'og:type'        => is_front_page() ? 'website' : 'article',
			'og:title'       => self::title(),
			'og:description' => $desc,
			'og:url'         => $url,
			'og:site_name'   => BBN_Settings::get( 'org_name' ),
			'og:image'       => $image,
		);
		foreach ( $tags as $prop => $val ) {
			if ( $val ) {
				echo '<meta property="' . esc_attr( $prop ) . '" content="' . esc_attr( $val ) . '">' . "\n";
			}
		}
		echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	}
}
