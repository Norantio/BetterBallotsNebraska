<?php
/**
 * Site-wide layout: the plugin's own templates for the homepage, pages,
 * posts and news listings, with a shared header, menu and footer.
 *
 * Works the same whatever theme is active. Turn it off, or limit it to the
 * homepage, in Better Ballots → Settings → Layout.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Layout {

	public static function init() {
		self::menus(); // Called during init; register_nav_menus works any time before the menu screen loads.
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_head', array( __CLASS__, 'early_theme_script' ), 0 );
	}

	public static function menus() {
		register_nav_menus(
			array(
				'bbn_primary' => __( 'Better Ballots: top menu', 'bbn-site' ),
				'bbn_footer'  => __( 'Better Ballots: footer menu', 'bbn-site' ),
			)
		);
	}

	public static function scope() {
		$scope = BBN_Settings::get( 'layout_scope' );
		return in_array( $scope, array( 'site', 'home', 'off' ), true ) ? $scope : 'site';
	}

	/** Which of our templates should render this request, if any. */
	public static function which() {
		$scope = self::scope();
		if ( 'off' === $scope ) {
			return '';
		}
		if ( is_front_page() ) {
			return 'front';
		}
		if ( 'home' === $scope ) {
			return '';
		}
		if ( is_singular( 'post' ) ) {
			return 'single';
		}
		if ( is_page() || is_attachment() ) {
			return 'page';
		}
		if ( is_home() || is_archive() || is_search() ) {
			return 'archive';
		}
		if ( is_404() ) {
			return '404';
		}
		return '';
	}

	public static function template( $template ) {
		$which = self::which();
		if ( $which ) {
			$file = BBN_DIR . 'templates/' . $which . '.php';
			if ( file_exists( $file ) ) {
				return $file;
			}
		}
		return $template;
	}

	public static function body_class( $classes ) {
		if ( self::which() ) {
			$classes[] = 'bbn-layout';
			$classes[] = 'bbn-layout--' . self::which();
		}
		return $classes;
	}

	/** Apply a visitor's saved color mode before the page paints, so there's no flash. */
	public static function early_theme_script() {
		if ( ! self::which() || ! BBN_Settings::get( 'theme_switch' ) ) {
			return;
		}
		echo "<script>try{var t=localStorage.getItem('bbn-theme');if(t==='dark'||t==='contrast'){document.documentElement.setAttribute('data-bbn-theme',t)}}catch(e){}</script>\n";
	}

	/* ------------------------------------------------------------------ */
	/* Page shell                                                          */
	/* ------------------------------------------------------------------ */

	public static function open() {
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="bbn-skip" href="#bbn-main"><?php esc_html_e( 'Skip to content', 'bbn-site' ); ?></a>
		<?php
		self::header();
		echo '<main id="bbn-main" class="bbn-main">';
	}

	public static function close() {
		echo '</main>';
		self::footer();
		wp_footer();
		echo "\n</body>\n</html>\n";
	}

	public static function logo_url() {
		$id  = absint( BBN_Home::get( 'hero', 'logo_id' ) );
		$url = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
		return $url ? $url : BBN_URL . 'assets/img/bbn-logo.png';
	}

	public static function header() {
		$is_front = is_front_page();
		?>
		<header class="bbn-header">
			<div class="bbn-wrap bbn-header__inner<?php echo $is_front ? ' is-front' : ''; ?>">
				<?php if ( ! $is_front ) : ?>
					<a class="bbn-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( self::logo_url() ); ?>" alt="<?php echo esc_attr( BBN_Settings::get( 'org_name' ) ); ?> — <?php esc_attr_e( 'home', 'bbn-site' ); ?>" width="150" height="72"></a>
				<?php endif; ?>
				<button type="button" class="bbn-menu-toggle" aria-expanded="false" aria-controls="bbn-nav"><span aria-hidden="true">☰</span> <?php esc_html_e( 'Menu', 'bbn-site' ); ?></button>
				<nav id="bbn-nav" class="bbn-nav" aria-label="<?php esc_attr_e( 'Main', 'bbn-site' ); ?>">
					<?php self::menu( 'bbn_primary' ); ?>
				</nav>
			</div>
		</header>
		<?php
	}

	/** A registered menu if one is assigned, otherwise sensible default links. */
	public static function menu( $location ) {
		if ( has_nav_menu( $location ) ) {
			wp_nav_menu(
				array(
					'theme_location' => $location,
					'container'      => false,
					'menu_class'     => 'bbn-menu',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			return;
		}
		$links = self::default_links( 'bbn_footer' === $location );
		echo '<ul class="bbn-menu">';
		foreach ( $links as $l ) {
			printf( '<li class="%3$s"><a href="%1$s">%2$s</a></li>', esc_url( $l[1] ), esc_html( $l[0] ), esc_attr( isset( $l[2] ) ? $l[2] : '' ) );
		}
		echo '</ul>';
	}

	public static function page_url( $slugs, $fallback ) {
		foreach ( (array) $slugs as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p && 'publish' === $p->post_status ) {
				return get_permalink( $p );
			}
		}
		return $fallback;
	}

	public static function news_url() {
		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page ) {
			return get_permalink( $posts_page );
		}
		return home_url( '/?post_type=post' );
	}

	public static function default_links( $footer = false ) {
		$home  = home_url( '/' );
		$links = array(
			array( __( 'Voter Guide', 'bbn-site' ), self::page_url( array( 'voter-guide', 'voting-rights' ), $home . '#guide' ) ),
			array( __( 'Our Reforms', 'bbn-site' ), self::page_url( array( 'our-reforms', 'ranked-choice-voting' ), $home . '#reforms' ) ),
			array( __( 'News', 'bbn-site' ), self::news_url() ),
			array( __( 'About', 'bbn-site' ), self::page_url( array( 'about', 'home/about-better-ballots-nebraska' ), $home ) ),
		);
		$join = BBN_Settings::join_url();
		if ( $footer ) {
			if ( get_privacy_policy_url() ) {
				$links[] = array( __( 'Privacy', 'bbn-site' ), get_privacy_policy_url() );
			}
		} else {
			$links[] = array( __( 'Join', 'bbn-site' ), $join ? $join : $home . '#join', 'bbn-menu__cta' );
		}
		return $links;
	}

	public static function footer() {
		$s = BBN_Settings::all();
		?>
		<footer class="bbn-footer">
			<div class="bbn-wrap bbn-footer__inner">
				<div class="bbn-footer__about">
					<p class="bbn-footer__name"><?php echo esc_html( $s['org_name'] ); ?></p>
					<?php if ( $s['org_blurb'] ) : ?><p><?php echo esc_html( $s['org_blurb'] ); ?></p><?php endif; ?>
					<?php echo BBN_Shortcodes::contact(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				</div>
				<nav class="bbn-footer__nav" aria-label="<?php esc_attr_e( 'Footer', 'bbn-site' ); ?>"><?php self::menu( 'bbn_footer' ); ?></nav>
				<?php if ( $s['theme_switch'] ) : ?>
				<div class="bbn-display" role="group" aria-label="<?php esc_attr_e( 'Display', 'bbn-site' ); ?>">
					<span class="bbn-display__label"><?php esc_html_e( 'Display', 'bbn-site' ); ?></span>
					<button type="button" data-bbn-set="light" aria-pressed="true"><?php esc_html_e( 'Light', 'bbn-site' ); ?></button>
					<button type="button" data-bbn-set="dark" aria-pressed="false"><?php esc_html_e( 'Dark', 'bbn-site' ); ?></button>
					<button type="button" data-bbn-set="contrast" aria-pressed="false"><?php esc_html_e( 'High contrast', 'bbn-site' ); ?></button>
				</div>
				<?php endif; ?>
			</div>
			<div class="bbn-wrap bbn-footer__fine">
				<span>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . $s['org_name'] ); ?></span>
				<?php if ( $s['footer_note'] ) : ?><span><?php echo esc_html( $s['footer_note'] ); ?></span><?php endif; ?>
			</div>
		</footer>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Pieces                                                              */
	/* ------------------------------------------------------------------ */

	/** A hand-marked ballot oval. Three different scribbles so no two match. */
	public static function pen_oval( $variant = 0 ) {
		$scribbles = array(
			'M4.9 6.4 Q5.3 14.2 7.4 21.1 Q6.8 11.8 10.1 3.8 Q12.5 13.2 13.2 21.5 Q13.0 11.4 16.4 3.3 Q18.0 14.0 19.6 24.0 Q19.1 13.4 22.8 3.1 Q23.1 12.3 25.4 23.5 Q24.9 12.7 27.3 3.0 Q29.0 12.1 31.0 23.0 Q33.6 14.6 35.2 4.4 Q36.3 11.4 35.8 20.4 Q37.9 14.3 38.7 7.5',
			'M5.0 19.2 Q5.5 13.9 7.4 6.3 Q7.2 15.5 10.3 22.4 Q12.8 13.7 11.7 4.1 Q11.1 13.6 14.4 23.2 Q17.1 11.4 18.2 1.4 Q19.0 11.9 21.5 24.4 Q24.0 14.1 23.5 1.8 Q27.3 13.8 27.5 24.6 Q28.1 13.1 28.2 3.6 Q30.6 13.6 33.2 22.3 Q35.2 12.6 35.0 5.3 Q33.4 11.6 36.1 20.0',
			'M4.8 16.5 Q7.7 12.4 7.3 7.5 Q8.1 14.6 10.2 19.8 Q13.4 12.8 13.7 3.6 Q15.8 13.2 16.4 23.1 Q17.8 13.3 20.5 2.9 Q20.1 13.9 22.6 23.8 Q25.0 14.5 25.5 3.5 Q25.5 12.8 27.9 21.7 Q30.4 13.7 32.5 5.3 Q33.7 11.7 35.7 20.5',
		);
		$second    = array(
			'M5.5 17.9 Q7.3 11.9 8.8 6.2 Q8.2 12.4 11.7 19.3 Q12.0 12.3 13.8 6.0 Q16.5 13.6 18.4 21.7 Q18.8 12.6 21.0 4.5 Q24.0 12.7 22.9 21.4 Q27.8 12.1 28.5 4.4 Q30.4 12.4 30.9 20.2 Q34.1 12.9 35.4 5.6',
			'M8.0 7.0 Q7.9 13.7 10.5 19.0 Q12.1 12.2 14.3 6.6 Q17.6 13.8 17.7 19.1 Q20.5 12.0 20.2 5.7 Q23.1 13.1 22.3 19.2 Q26.4 13.1 26.3 5.9 Q29.6 13.3 28.5 20.7 Q31.4 14.7 32.1 7.2',
			'M8.6 18.3 Q10.1 13.2 11.9 5.8 Q12.3 13.1 14.7 21.3 Q15.4 14.0 18.4 5.5 Q18.2 13.8 21.4 22.3 Q23.6 13.9 23.3 4.4 Q24.7 11.9 27.7 21.1 Q30.2 14.3 29.8 5.9 Q32.7 13.2 34.3 20.0 Q33.4 13.6 35.9 8.0',
		);
		$v = absint( $variant ) % 3;
		return '<svg class="bbn-pen" aria-hidden="true" viewBox="0 0 44 26" focusable="false">'
			. '<ellipse cx="22" cy="13" rx="19.5" ry="10.8"/>'
			. '<path class="bbn-pen__a" pathLength="1" d="' . $scribbles[ $v ] . '"/>'
			. '<path class="bbn-pen__b" pathLength="1" d="' . $second[ $v ] . '"/>'
			. '</svg>';
	}

	private static function btn( $text, $url, $class = 'bbn-btn' ) {
		if ( '' === trim( (string) $text ) || '' === trim( (string) $url ) ) {
			return '';
		}
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/** Which configured topic a post belongs to: [label, css modifier]. */
	public static function post_topic( $post_id ) {
		$map = array(
			'red'  => absint( BBN_Home::get( 'news', 'cat_red' ) ),
			'sky'  => absint( BBN_Home::get( 'news', 'cat_sky' ) ),
			'navy' => absint( BBN_Home::get( 'news', 'cat_navy' ) ),
		);
		foreach ( $map as $color => $term_id ) {
			if ( $term_id && has_term( $term_id, 'category', $post_id ) ) {
				$t = get_term( $term_id );
				return array( $t ? $t->name : '', $color );
			}
		}
		$cats = get_the_category( $post_id );
		$cat  = $cats ? $cats[0] : null;
		if ( $cat && 'uncategorized' !== $cat->slug ) {
			return array( $cat->name, 'navy' );
		}
		return array( __( 'Update', 'bbn-site' ), 'navy' );
	}

	public static function topic_tag( $post_id ) {
		list( $label, $color ) = self::post_topic( $post_id );
		return '<span class="bbn-topic bbn-topic--' . esc_attr( $color ) . '"><svg aria-hidden="true" viewBox="0 0 22 14" focusable="false"><ellipse cx="11" cy="7" rx="9" ry="5.5"/></svg>' . esc_html( $label ) . '</span>';
	}

	public static function topic_chips( $active = 0 ) {
		$out  = '<nav class="bbn-chips" aria-label="' . esc_attr__( 'News topics', 'bbn-site' ) . '">';
		$out .= '<a href="' . esc_url( self::news_url() ) . '"' . ( ! $active ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'All', 'bbn-site' ) . '</a>';
		foreach ( array( 'cat_red', 'cat_sky', 'cat_navy' ) as $k ) {
			$id = absint( BBN_Home::get( 'news', $k ) );
			$t  = $id ? get_term( $id, 'category' ) : null;
			if ( $t && ! is_wp_error( $t ) ) {
				$out .= '<a href="' . esc_url( get_term_link( $t ) ) . '"' . ( $active === $t->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $t->name ) . '</a>';
			}
		}
		return $out . '</nav>';
	}

	/* ------------------------------------------------------------------ */
	/* Homepage sections                                                   */
	/* ------------------------------------------------------------------ */

	public static function render_home() {
		$home = BBN_Home::all();
		foreach ( $home['order'] as $key ) {
			if ( empty( $home[ $key ]['show'] ) ) {
				continue;
			}
			$method = 'section_' . $key;
			if ( method_exists( __CLASS__, $method ) ) {
				echo self::$method( $home[ $key ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each section escapes its own output.
			}
		}
	}

	/**
	 * Shown instead of an empty section, and only to people who can edit the site,
	 * so editors understand why a section isn't on the page. Visitors see nothing.
	 */
	public static function editor_note( $section, $message, $link, $link_text ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return '';
		}
		return '<aside class="bbn-editor-note" aria-label="' . esc_attr__( 'Note for editors', 'bbn-site' ) . '"><div class="bbn-wrap"><p><strong>'
			/* translators: %s: section name */
			. esc_html( sprintf( __( '%s · only editors see this note', 'bbn-site' ), $section ) ) . '</strong>' . esc_html( $message ) . '</p>'
			. '<a class="bbn-btn bbn-btn--solid" href="' . esc_url( $link ) . '">' . esc_html( $link_text ) . '</a></div></aside>';
	}

	public static function section_hero( $d ) {
		$lines = array( $d['line1'], $d['line2'], $d['line3'] );
		$h1    = '';
		foreach ( $lines as $i => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$red = ( (string) ( $i + 1 ) === (string) $d['red_line'] ) ? ' is-red' : '';
			$h1 .= '<span class="bbn-hero__line' . $red . '">' . self::pen_oval( $i ) . '<span class="bbn-stretch">' . esc_html( $line ) . '</span></span>';
		}
		ob_start();
		?>
		<section id="top" class="bbn-hero">
			<div class="bbn-wrap bbn-hero__grid">
				<div class="bbn-hero__logo"><img src="<?php echo esc_url( self::logo_url() ); ?>" alt="<?php echo esc_attr( BBN_Settings::get( 'org_name' ) ); ?>" width="512" height="246"></div>
				<div class="bbn-hero__text">
					<?php if ( $d['eyebrow'] ) : ?><p class="bbn-eyebrow"><?php echo esc_html( $d['eyebrow'] ); ?></p><?php endif; ?>
					<h1 class="bbn-hero__title"><?php echo $h1; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?></h1>
					<?php if ( $d['intro'] ) : ?><p class="bbn-hero__intro"><?php echo esc_html( $d['intro'] ); ?></p><?php endif; ?>
					<div class="bbn-actions">
						<?php echo self::btn( $d['btn1_text'], $d['btn1_url'], 'bbn-btn bbn-btn--solid' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php echo self::btn( $d['btn2_text'], $d['btn2_url'], 'bbn-btn bbn-btn--outline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function section_initiatives( $d ) {
		$q = new WP_Query(
			array(
				'post_type'      => 'bbn_campaign',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, (int) $d['count'] ),
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array( 'key' => '_bbn_hide_home', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_bbn_hide_home', 'value' => '1', 'compare' => '!=' ),
				),
				'no_found_rows'  => true,
			)
		);
		if ( ! $q->have_posts() ) {
			return self::editor_note( __( 'Current initiatives', 'bbn-site' ), __( 'This section is hidden from visitors until you publish a current initiative.', 'bbn-site' ), admin_url( 'post-new.php?post_type=bbn_campaign' ), __( 'Add a current initiative', 'bbn-site' ) );
		}
		ob_start();
		?>
		<section id="initiatives" class="bbn-band bbn-initiatives">
			<div class="bbn-wrap">
				<div class="bbn-sechead bbn-in">
					<div>
						<?php if ( $d['eyebrow'] ) : ?><p class="bbn-eyebrow bbn-eyebrow--hi"><?php echo esc_html( $d['eyebrow'] ); ?></p><?php endif; ?>
						<h2 class="bbn-h2"><?php echo esc_html( $d['heading'] ); ?></h2>
					</div>
					<?php if ( $d['intro'] ) : ?><p class="bbn-sechead__intro"><?php echo esc_html( $d['intro'] ); ?></p><?php endif; ?>
				</div>
				<div class="bbn-grid3">
					<?php foreach ( $q->posts as $p ) : ?>
						<?php echo self::campaign_card( $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function campaign_card( $p ) {
		$kind   = get_post_meta( $p->ID, '_bbn_kind', true );
		$stage  = min( 4, max( 0, (int) get_post_meta( $p->ID, '_bbn_stage', true ) ) );
		$stages = BBN_Content_Types::campaign_stages( $kind );
		$badge  = get_post_meta( $p->ID, '_bbn_badge', true );
		$label  = get_post_meta( $p->ID, '_bbn_label', true );
		$btn_t  = get_post_meta( $p->ID, '_bbn_btn_text', true );
		$btn_u  = get_post_meta( $p->ID, '_bbn_btn_url', true );
		$cat    = absint( get_post_meta( $p->ID, '_bbn_news_cat', true ) );

		$track = '<ol class="bbn-track" aria-label="' . esc_attr( sprintf( /* translators: %s: stage */ __( 'Progress: %s', 'bbn-site' ), $stages[ $stage ] ) ) . '">';
		foreach ( $stages as $i => $name ) {
			$state  = $i < $stage ? 'done' : ( $i === $stage ? 'now' : 'todo' );
			$track .= '<li class="is-' . $state . '"><svg aria-hidden="true" viewBox="0 0 22 14" focusable="false"><ellipse cx="11" cy="7" rx="9" ry="5.5"/></svg><span>' . esc_html( $name ) . '</span></li>';
		}
		$track .= '</ol>';

		$update = '';
		if ( $cat ) {
			$latest = get_posts( array( 'category' => $cat, 'numberposts' => 1, 'post_status' => 'publish' ) );
			if ( $latest ) {
				$update = '<p class="bbn-card__update"><span>' . esc_html( sprintf( /* translators: %s: date */ __( 'Latest update · %s', 'bbn-site' ), get_the_date( 'M j', $latest[0] ) ) ) . '</span><a href="' . esc_url( get_permalink( $latest[0] ) ) . '">' . esc_html( get_the_title( $latest[0] ) ) . ' →</a></p>';
			}
		}

		$out  = '<article class="bbn-card bbn-card--dark bbn-in">';
		$out .= '<div class="bbn-card__top">' . ( $badge ? '<span class="bbn-badge">' . esc_html( $badge ) . '</span>' : '<span></span>' ) . ( $label ? '<span class="bbn-card__label">' . esc_html( $label ) . '</span>' : '' ) . '</div>';
		$out .= '<h3 class="bbn-card__title">' . esc_html( get_the_title( $p ) ) . '</h3>';
		if ( $p->post_excerpt ) {
			$out .= '<p class="bbn-card__text">' . esc_html( $p->post_excerpt ) . '</p>';
		}
		$out .= $track . $update;
		$out .= self::btn( $btn_t, $btn_u, 'bbn-btn bbn-btn--red bbn-btn--sm' );
		return $out . '</article>';
	}

	public static function section_news( $d ) {
		$sticky   = get_option( 'sticky_posts' );
		$featured = null;
		if ( $sticky ) {
			$f        = get_posts( array( 'post__in' => $sticky, 'numberposts' => 1, 'post_status' => 'publish', 'ignore_sticky_posts' => true ) );
			$featured = $f ? $f[0] : null;
		}
		$exclude = $featured ? array( $featured->ID ) : array();
		$recent  = get_posts( array( 'numberposts' => (int) $d['count'] + ( $featured ? 0 : 1 ), 'post_status' => 'publish', 'post__not_in' => $exclude, 'ignore_sticky_posts' => true ) );
		if ( ! $featured && $recent ) {
			$featured = array_shift( $recent );
		}
		if ( ! $featured ) {
			return self::editor_note( __( 'Stay informed', 'bbn-site' ), __( 'This section is hidden from visitors until you publish a news post.', 'bbn-site' ), admin_url( 'post-new.php' ), __( 'Write a news post', 'bbn-site' ) );
		}
		ob_start();
		?>
		<section id="news" class="bbn-news">
			<div class="bbn-wrap">
				<div class="bbn-sechead bbn-in">
					<div>
						<?php if ( $d['eyebrow'] ) : ?><p class="bbn-eyebrow bbn-eyebrow--red"><?php echo esc_html( $d['eyebrow'] ); ?></p><?php endif; ?>
						<h2 class="bbn-h2"><?php echo esc_html( $d['heading'] ); ?></h2>
					</div>
					<?php echo self::topic_chips(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="bbn-news__grid">
					<?php echo self::featured_post( $featured ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="bbn-news__list">
						<?php foreach ( $recent as $p ) : ?>
							<?php echo self::post_row( $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endforeach; ?>
						<a class="bbn-textlink" href="<?php echo esc_url( self::news_url() ); ?>"><?php echo esc_html( $d['all_text'] ); ?></a>
					</div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function excerpt( $p, $words = 28 ) {
		$text = $p->post_excerpt ? $p->post_excerpt : wp_strip_all_tags( strip_shortcodes( $p->post_content ) );
		return wp_trim_words( $text, $words );
	}

	public static function featured_post( $p ) {
		$out = '<article class="bbn-featured bbn-in">';
		if ( has_post_thumbnail( $p ) ) {
			$out .= '<a class="bbn-featured__img" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $p, 'large', array( 'alt' => '' ) ) . '</a>';
		}
		$out .= '<div class="bbn-meta">' . self::topic_tag( $p->ID ) . '<time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time></div>';
		$out .= '<h3 class="bbn-featured__title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>';
		$out .= '<p class="bbn-featured__text">' . esc_html( self::excerpt( $p, 36 ) ) . '</p>';
		$out .= '<a class="bbn-btn bbn-btn--solid" href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html__( 'Read the update', 'bbn-site' ) . '<span class="screen-reader-text">: ' . esc_html( get_the_title( $p ) ) . '</span></a>';
		return $out . '</article>';
	}

	public static function post_row( $p ) {
		return '<article class="bbn-postrow bbn-in"><div class="bbn-meta">' . self::topic_tag( $p->ID ) . '<time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( 'M j, Y', $p ) ) . '</time></div>'
			. '<h3 class="bbn-postrow__title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>'
			. '<p class="bbn-postrow__text">' . esc_html( self::excerpt( $p, 20 ) ) . '</p></article>';
	}

	public static function section_steps( $d ) {
		$panels = '';
		foreach ( array( 1, 2, 3 ) as $n ) {
			// Each panel is its own landmark-free block; headings carry the meaning.
			$h = isset( $d[ "p{$n}_heading" ] ) ? trim( $d[ "p{$n}_heading" ] ) : '';
			if ( '' === $h ) {
				continue;
			}
			$style   = in_array( $d[ "p{$n}_style" ], array( 'red', 'light', 'navy' ), true ) ? $d[ "p{$n}_style" ] : 'light';
			$btn     = 'red' === $style ? 'bbn-btn bbn-btn--navy' : ( 'navy' === $style ? 'bbn-btn bbn-btn--inverse' : 'bbn-btn bbn-btn--red' );
			$panels .= '<section class="bbn-panel bbn-slide bbn-panel--' . $style . '"><div class="bbn-wrap bbn-panel__grid">'
				. '<h2 class="bbn-panel__title">' . esc_html( $h ) . '</h2>'
				. '<div><p class="bbn-panel__text">' . esc_html( $d[ "p{$n}_text" ] ) . '</p>' . self::btn( $d[ "p{$n}_btn_text" ], $d[ "p{$n}_btn_url" ], $btn ) . '</div>'
				. '</div></section>';
		}
		// Panels are output side by side with the other homepage sections (no wrapper),
		// so each one, and the join band after them, can slide over the one before.
		return $panels ? '<span id="guide" class="bbn-anchor"></span>' . $panels : '';
	}

	public static function section_reforms( $d ) {
		$active = get_posts( array( 'post_type' => 'bbn_initiative', 'post_status' => 'publish', 'numberposts' => 10, 'orderby' => 'menu_order', 'order' => 'ASC', 'meta_query' => array( array( 'key' => '_bbn_status', 'value' => array( 'active', 'watching' ), 'compare' => 'IN' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$won    = get_posts( array( 'post_type' => 'bbn_initiative', 'post_status' => 'publish', 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC', 'meta_query' => array( array( 'key' => '_bbn_status', 'value' => 'won' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $active && ! $won ) {
			return self::editor_note( __( 'What we stand for', 'bbn-site' ), __( 'This section is hidden from visitors until you publish a reform. “Add starter content” on the Better Ballots Dashboard adds the three reforms and two that are now law.', 'bbn-site' ), admin_url( 'admin.php?page=bbn' ), __( 'Go to the Dashboard', 'bbn-site' ) );
		}
		$style = isset( $d['style'] ) && in_array( $d['style'], array( 'sky', 'light', 'red' ), true ) ? $d['style'] : 'sky';
		$out   = '<section id="reforms" class="bbn-reforms bbn-reforms--' . $style . '"><div class="bbn-wrap">';
		if ( $d['eyebrow'] ) {
			$out .= '<p class="bbn-eyebrow bbn-eyebrow--red bbn-fade">' . esc_html( $d['eyebrow'] ) . '</p>';
		}
		if ( $active ) {
			$out .= '<div class="bbn-reforms__list">';
			foreach ( $active as $p ) {
				$url  = get_post_meta( $p->ID, '_bbn_learn_more_url', true );
				$text = $p->post_excerpt ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( $p->post_content ), 24 );
				$tag  = $url ? 'a' : 'div';
				$out .= '<' . $tag . ' class="bbn-reform bbn-in"' . ( $url ? ' href="' . esc_url( $url ) . '"' : '' ) . '><span class="bbn-reform__title">' . esc_html( get_the_title( $p ) ) . '</span><span class="bbn-reform__text">' . esc_html( $text ) . '</span></' . $tag . '>';
			}
			$out .= '</div>';
		}
		if ( $won ) {
			$out .= '<div class="bbn-laws">';
			foreach ( $won as $p ) {
				$note = get_post_meta( $p->ID, '_bbn_status_note', true );
				$out .= '<div class="bbn-law bbn-in"><p class="bbn-law__note">' . esc_html( $note ) . '</p><p class="bbn-law__title">' . esc_html( get_the_title( $p ) ) . '</p><span class="bbn-stamp" aria-hidden="true">' . esc_html__( 'Now law', 'bbn-site' ) . '</span><span class="screen-reader-text">' . esc_html__( 'Now law', 'bbn-site' ) . '</span></div>';
			}
			$out .= '</div>';
		}
		return $out . '</div></section>';
	}

	public static function section_join( $d ) {
		$url = $d['btn_url'] ? $d['btn_url'] : BBN_Settings::join_url();
		$h   = implode( '<br>', array_map( 'esc_html', preg_split( '/\r\n|\r|\n/', (string) $d['heading'] ) ) );
		return '<section id="join" class="bbn-join bbn-slide"><div class="bbn-wrap bbn-in">'
			. '<h2 class="bbn-join__title">' . $h . '</h2>'
			. '<div class="bbn-join__row"><p>' . esc_html( $d['text'] ) . '</p>' . self::btn( $d['btn_text'], $url ? $url : '#', 'bbn-btn bbn-btn--navy bbn-btn--lg' ) . '</div>'
			. '</div></section>';
	}
}
