<?php
/**
 * The "Better Ballots" admin menu: dashboard with content-health checks,
 * settings tabs, sign-ups, help, and the starter-content tool.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu_parent' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'menu_children' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_bbn_starter_content', array( __CLASS__, 'starter_content' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BBN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu_parent() {
		add_menu_page(
			__( 'Better Ballots', 'bbn-site' ),
			__( 'Better Ballots', 'bbn-site' ),
			'edit_pages',
			'bbn',
			array( __CLASS__, 'render_dashboard' ),
			'dashicons-yes-alt',
			3
		);
		add_submenu_page( 'bbn', __( 'Dashboard', 'bbn-site' ), __( 'Dashboard', 'bbn-site' ), 'edit_pages', 'bbn', array( __CLASS__, 'render_dashboard' ) );
		add_submenu_page( 'bbn', __( 'Homepage', 'bbn-site' ), __( 'Homepage', 'bbn-site' ), 'edit_pages', 'bbn-home', array( 'BBN_Home', 'render_admin' ) );
	}

	public static function menu_children() {
		$new = BBN_Signups::count( 'new' );
		$label = __( 'Sign-ups', 'bbn-site' );
		if ( $new ) {
			$label .= ' <span class="awaiting-mod">' . (int) $new . '</span>';
		}
		add_submenu_page( 'bbn', __( 'Sign-ups', 'bbn-site' ), $label, 'manage_options', 'bbn-signups', array( 'BBN_Signups', 'render_admin_page' ) );
		add_submenu_page( 'bbn', __( 'Settings', 'bbn-site' ), __( 'Settings', 'bbn-site' ), 'manage_options', 'bbn-settings', array( __CLASS__, 'render_settings' ) );
		add_submenu_page( 'bbn', __( 'Help & shortcodes', 'bbn-site' ), __( 'Help', 'bbn-site' ), 'edit_pages', 'bbn-help', array( __CLASS__, 'render_help' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=bbn-settings' ) ) . '">' . esc_html__( 'Settings', 'bbn-site' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		$ours   = false !== strpos( (string) $hook, 'bbn' ) || ( $screen && ( 0 === strpos( (string) $screen->post_type, 'bbn_' ) || 'page' === $screen->post_type ) );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'bbn-admin', BBN_URL . 'assets/css/admin.css', array(), BBN_VERSION );
		wp_enqueue_script( 'bbn-admin', BBN_URL . 'assets/js/admin.js', array(), BBN_VERSION, true );
		wp_localize_script( 'bbn-admin', 'bbnAdmin', array( 'today' => BBN_Content_Types::today() ) );
		if ( false !== strpos( (string) $hook, 'bbn-home' ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'bbn-admin-home', BBN_URL . 'assets/js/admin-home.js', array( 'jquery', 'jquery-ui-sortable' ), BBN_VERSION, true );
			wp_localize_script(
				'bbn-admin-home',
				'bbnHome',
				array(
					'pickTitle'  => __( 'Choose a logo', 'bbn-site' ),
					'pickButton' => __( 'Use this image', 'bbn-site' ),
					'pluginLogo' => BBN_URL . 'assets/img/bbn-logo.png',
					'showing'    => __( 'Showing', 'bbn-site' ),
					'hidden'     => __( 'Hidden', 'bbn-site' ),
					'unsaved'    => __( 'You have changes that aren’t saved yet.', 'bbn-site' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Content-health checks. Each item: level (warn|info|ok), text, link?, link_text?
	 */
	public static function checks() {
		$checks = array();
		$s      = BBN_Settings::all();
		$today  = BBN_Content_Types::today();

		// Pages due for review.
		$cutoff = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS * (int) $s['review_days'] );
		$pages  = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		$stale  = array();
		foreach ( $pages as $p ) {
			$r = get_post_meta( $p->ID, '_bbn_last_reviewed', true );
			if ( ! $r || $r < $cutoff ) {
				$stale[] = $p;
			}
		}
		if ( $stale ) {
			$list = array();
			foreach ( array_slice( $stale, 0, 12 ) as $p ) {
				$r      = get_post_meta( $p->ID, '_bbn_last_reviewed', true );
				$list[] = '<a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> <span class="description">(' . ( $r ? esc_html( BBN_Content_Types::format_date( $r ) ) : esc_html__( 'never reviewed', 'bbn-site' ) ) . ')</span>';
			}
			$checks[] = array(
				'level' => 'warn',
				/* translators: 1: number of pages, 2: number of days */
				'text'  => sprintf( _n( '%1$d published page has not been reviewed in the last %2$d days:', '%1$d published pages have not been reviewed in the last %2$d days:', count( $stale ), 'bbn-site' ), count( $stale ), (int) $s['review_days'] ),
				'list'  => $list,
			);
		} elseif ( $pages ) {
			$checks[] = array( 'level' => 'ok', 'text' => __( 'Every published page has been reviewed recently.', 'bbn-site' ) );
		}

		// Key dates.
		$upcoming = new WP_Query(
			array(
				'post_type'      => 'bbn_key_date',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'meta_query'     => array( array( 'key' => '_bbn_date', 'value' => $today, 'compare' => '>=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
			)
		);
		if ( ! $upcoming->found_posts ) {
			$checks[] = array(
				'level'     => 'warn',
				'text'      => __( 'No upcoming election dates are published. Add them from the Secretary of State’s official election calendar.', 'bbn-site' ),
				'link'      => admin_url( 'post-new.php?post_type=bbn_key_date' ),
				'link_text' => __( 'Add a key date', 'bbn-site' ),
			);
		} else {
			$checks[] = array(
				'level' => 'ok',
				/* translators: %d: number of dates */
				'text'  => sprintf( _n( '%d upcoming key date is published.', '%d upcoming key dates are published.', $upcoming->found_posts, 'bbn-site' ), $upcoming->found_posts ),
			);
		}
		$no_source = get_posts(
			array(
				'post_type'   => 'bbn_key_date',
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => array( array( 'key' => '_bbn_source_url', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $no_source ) {
			$checks[] = array(
				'level'     => 'warn',
				/* translators: %d: number of dates */
				'text'      => sprintf( _n( '%d key date has no official source link.', '%d key dates have no official source link.', count( $no_source ), 'bbn-site' ), count( $no_source ) ),
				'link'      => admin_url( 'edit.php?post_type=bbn_key_date' ),
				'link_text' => __( 'Review dates', 'bbn-site' ),
			);
		}

		// Initiatives that name a bill: bills die, so remind someone to check.
		$with_bills = get_posts(
			array(
				'post_type'   => 'bbn_initiative',
				'post_status' => 'publish',
				'numberposts' => -1,
				'meta_query'  => array( array( 'key' => '_bbn_bill_number', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $with_bills ) {
			$list = array();
			foreach ( $with_bills as $p ) {
				$list[] = '<a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> — ' . esc_html( get_post_meta( $p->ID, '_bbn_bill_number', true ) );
			}
			$checks[] = array(
				'level' => 'info',
				'text'  => __( 'These initiatives name a bill. Confirm each bill is still alive in the current session:', 'bbn-site' ),
				'list'  => $list,
			);
		}

		// Homepage sections that hide themselves when empty.
		if ( ! (int) wp_count_posts( 'bbn_campaign' )->publish ) {
			$checks[] = array(
				'level'     => 'info',
				'text'      => __( 'The “Current initiatives” section is hidden on the homepage until you publish at least one current initiative.', 'bbn-site' ),
				'link'      => admin_url( 'post-new.php?post_type=bbn_campaign' ),
				'link_text' => __( 'Add one', 'bbn-site' ),
			);
		}
		if ( ! (int) wp_count_posts( 'bbn_initiative' )->publish ) {
			$checks[] = array(
				'level'     => 'warn',
				'text'      => __( 'The “What we stand for” section is hidden on the homepage because no reforms are published. “Add starter content” below adds them.', 'bbn-site' ),
				'link'      => admin_url( 'edit.php?post_type=bbn_initiative' ),
				'link_text' => __( 'Open Reforms', 'bbn-site' ),
			);
		}
		if ( ! BBN_Home::get( 'news', 'cat_red' ) && ! BBN_Home::get( 'news', 'cat_sky' ) && ! BBN_Home::get( 'news', 'cat_navy' ) ) {
			$checks[] = array(
				'level'     => 'info',
				'text'      => __( 'Pick up to three news topics (categories) so posts get colored tags and topic buttons.', 'bbn-site' ),
				'link'      => admin_url( 'admin.php?page=bbn-home#bbn-sec-news' ),
				'link_text' => __( 'Choose topics', 'bbn-site' ),
			);
		}

		// Resources.
		$old_check = wp_date( 'Y-m-d', time() - YEAR_IN_SECONDS );
		$res       = get_posts( array( 'post_type' => 'bbn_resource', 'post_status' => 'publish', 'numberposts' => -1 ) );
		$res_bad   = 0;
		foreach ( $res as $p ) {
			$c = get_post_meta( $p->ID, '_bbn_last_checked', true );
			if ( ! get_post_meta( $p->ID, '_bbn_published', true ) || ! $c || $c < $old_check ) {
				++$res_bad;
			}
		}
		if ( $res_bad ) {
			$checks[] = array(
				'level'     => 'warn',
				/* translators: %d: number of resources */
				'text'      => sprintf( _n( '%d resource is missing a published date or a link check from the past year.', '%d resources are missing a published date or a link check from the past year.', $res_bad, 'bbn-site' ), $res_bad ),
				'link'      => admin_url( 'edit.php?post_type=bbn_resource' ),
				'link_text' => __( 'Review resources', 'bbn-site' ),
			);
		}

		// Images without alt text.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$no_alt = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attachment_image_alt'
			 WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%' AND ( m.meta_value IS NULL OR m.meta_value = '' )"
		);
		if ( $no_alt ) {
			$checks[] = array(
				'level'     => 'warn',
				/* translators: %d: number of images */
				'text'      => sprintf( _n( '%d image in the Media Library has no alt text, which screen-reader users need.', '%d images in the Media Library have no alt text, which screen-reader users need.', $no_alt, 'bbn-site' ), $no_alt ),
				'link'      => admin_url( 'upload.php?mode=list' ),
				'link_text' => __( 'Open Media Library', 'bbn-site' ),
			);
		}

		// Default "Hello world!" post.
		$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( $hello && 'publish' === $hello->post_status ) {
			$checks[] = array(
				'level'     => 'warn',
				'text'      => __( 'The default WordPress “Hello world!” sample post is still published.', 'bbn-site' ),
				'link'      => get_delete_post_link( $hello->ID ),
				'link_text' => __( 'Move it to the trash', 'bbn-site' ),
			);
		}

		// Settings gaps.
		$gaps = array();
		if ( ! $s['contact_email'] ) {
			$gaps[] = __( 'a public contact email', 'bbn-site' );
		}
		if ( ! BBN_Settings::join_url() ) {
			$gaps[] = __( 'a published Join page', 'bbn-site' );
		}
		if ( ! $s['signup_notify'] ) {
			$gaps[] = __( 'an email address for sign-up alerts', 'bbn-site' );
		}
		if ( ! get_privacy_policy_url() ) {
			$gaps[] = __( 'a privacy policy page (Settings → Privacy)', 'bbn-site' );
		}
		if ( $gaps ) {
			$checks[] = array(
				'level'     => 'warn',
				'text'      => __( 'Still missing:', 'bbn-site' ) . ' ' . implode( ', ', $gaps ) . '.',
				'link'      => admin_url( 'admin.php?page=bbn-settings' ),
				'link_text' => __( 'Open settings', 'bbn-site' ),
			);
		}

		return $checks;
	}

	public static function render_dashboard() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg    = isset( $_GET['bbn_msg'] ) ? sanitize_key( $_GET['bbn_msg'] ) : '';
		$checks = self::checks();
		$warn   = count(
			array_filter(
				$checks,
				static function ( $c ) {
					return 'warn' === $c['level'];
				}
			)
		);
		?>
		<div class="wrap bbn-admin">
			<h1><?php esc_html_e( 'Better Ballots', 'bbn-site' ); ?></h1>
			<?php if ( 'starter' === $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Starter content added. New pages were saved as drafts so you can review them before publishing.', 'bbn-site' ); ?></p></div>
			<?php endif; ?>

			<h2 class="screen-reader-text"><?php esc_html_e( 'Quick actions', 'bbn-site' ); ?></h2>
			<div class="bbn-quick">
				<?php
				$quick = array(
					array( 'dashicons-admin-home', __( 'Edit the homepage', 'bbn-site' ), admin_url( 'admin.php?page=bbn-home' ) ),
					array( 'dashicons-megaphone', __( 'Write a news post', 'bbn-site' ), admin_url( 'post-new.php' ) ),
					array( 'dashicons-flag', __( 'Add a current initiative', 'bbn-site' ), admin_url( 'post-new.php?post_type=bbn_campaign' ) ),
					array( 'dashicons-calendar-alt', __( 'Add an election date', 'bbn-site' ), admin_url( 'post-new.php?post_type=bbn_key_date' ) ),
					array( 'dashicons-groups', __( 'See sign-ups', 'bbn-site' ), current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=bbn-signups' ) : '' ),
					array( 'dashicons-external', __( 'View the website', 'bbn-site' ), home_url( '/' ) ),
				);
				foreach ( $quick as $q ) {
					if ( $q[2] ) {
						printf( '<a class="bbn-quick__item" href="%1$s"><span class="dashicons %2$s" aria-hidden="true"></span>%3$s</a>', esc_url( $q[2] ), esc_attr( $q[0] ), esc_html( $q[1] ) );
					}
				}
				?>
			</div>

			<div class="bbn-stats">
				<?php
				$stats = array(
					array( __( 'Sign-ups', 'bbn-site' ), BBN_Signups::count(), current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=bbn-signups' ) : '' ),
					array( __( 'New sign-ups', 'bbn-site' ), BBN_Signups::count( 'new' ), current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=bbn-signups&status=new' ) : '' ),
					array( __( 'Current initiatives', 'bbn-site' ), (int) wp_count_posts( 'bbn_campaign' )->publish, admin_url( 'edit.php?post_type=bbn_campaign' ) ),
					array( __( 'Reforms', 'bbn-site' ), (int) wp_count_posts( 'bbn_initiative' )->publish, admin_url( 'edit.php?post_type=bbn_initiative' ) ),
					array( __( 'Key dates', 'bbn-site' ), (int) wp_count_posts( 'bbn_key_date' )->publish, admin_url( 'edit.php?post_type=bbn_key_date' ) ),
					array( __( 'Resources', 'bbn-site' ), (int) wp_count_posts( 'bbn_resource' )->publish, admin_url( 'edit.php?post_type=bbn_resource' ) ),
				);
				foreach ( $stats as $stat ) {
					$inner = '<span class="bbn-stat__num">' . esc_html( number_format_i18n( $stat[1] ) ) . '</span><span class="bbn-stat__label">' . esc_html( $stat[0] ) . '</span>';
					echo $stat[2] ? '<a class="bbn-stat" href="' . esc_url( $stat[2] ) . '">' . $inner . '</a>' : '<div class="bbn-stat">' . $inner . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
				}
				?>
			</div>

			<h2><?php esc_html_e( 'Content health', 'bbn-site' ); ?>
				<?php if ( $warn ) : ?>
					<?php /* translators: %d: number of issues */ ?>
					<span class="bbn-badge bbn-badge--warn"><?php echo esc_html( sprintf( _n( '%d to fix', '%d to fix', $warn, 'bbn-site' ), $warn ) ); ?></span>
				<?php endif; ?>
			</h2>
			<ul class="bbn-checks">
				<?php foreach ( $checks as $c ) : ?>
					<li class="bbn-check bbn-check--<?php echo esc_attr( $c['level'] ); ?>">
						<span class="bbn-check__icon dashicons <?php echo esc_attr( 'ok' === $c['level'] ? 'dashicons-yes' : ( 'warn' === $c['level'] ? 'dashicons-warning' : 'dashicons-info-outline' ) ); ?>" aria-hidden="true"></span>
						<div>
							<?php echo esc_html( $c['text'] ); ?>
							<?php if ( ! empty( $c['link'] ) ) : ?>
								<a href="<?php echo esc_url( $c['link'] ); ?>"><?php echo esc_html( $c['link_text'] ); ?></a>
							<?php endif; ?>
							<?php if ( ! empty( $c['list'] ) ) : ?>
								<ul><li><?php echo wp_kses_post( implode( '</li><li>', $c['list'] ) ); ?></li></ul>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<h2><?php esc_html_e( 'Starter content', 'bbn-site' ); ?></h2>
			<p><?php esc_html_e( 'Adds the three news topics (Initiative updates, Explainers, In the news), the three reforms and two that are now law, the existing podcast resources, and draft Voter Guide pages written from Nebraska Secretary of State information. Pages are created as drafts. Running it again skips anything already created.', 'bbn-site' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bbn_starter_content">
				<?php wp_nonce_field( 'bbn_starter_content' ); ?>
				<button class="button"><?php esc_html_e( 'Add starter content', 'bbn-site' ); ?></button>
			</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function starter_content() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'bbn-site' ), 403 );
		}
		check_admin_referer( 'bbn_starter_content' );
		BBN_Install::starter_content();
		wp_safe_redirect( admin_url( 'admin.php?page=bbn&bbn_msg=starter' ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	public static function tabs() {
		return array(
			'organization' => __( 'Organization', 'bbn-site' ),
			'links'        => __( 'Voter links', 'bbn-site' ),
			'signups'      => __( 'Sign-ups', 'bbn-site' ),
			'appearance'   => __( 'Look & layout', 'bbn-site' ),
			'cleanup'      => __( 'Cleanup & quality', 'bbn-site' ),
		);
	}

	private static function field_name( $key ) {
		return BBN_Settings::OPTION . '[' . $key . ']';
	}

	private static function text_row( $key, $label, $type = 'text', $help = '' ) {
		$val = BBN_Settings::get( $key );
		printf(
			'<tr><th scope="row"><label for="bbn-%1$s">%2$s</label></th><td><input type="%3$s" id="bbn-%1$s" name="%4$s" value="%5$s" class="regular-text">%6$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( self::field_name( $key ) ),
			esc_attr( (string) $val ),
			$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	}

	private static function textarea_row( $key, $label, $help = '' ) {
		printf(
			'<tr><th scope="row"><label for="bbn-%1$s">%2$s</label></th><td><textarea id="bbn-%1$s" name="%3$s" rows="4" class="large-text">%4$s</textarea>%5$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( self::field_name( $key ) ),
			esc_textarea( (string) BBN_Settings::get( $key ) ),
			$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	}

	private static function checkbox_row( $key, $label, $help = '' ) {
		printf(
			'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s" value="1" %3$s> %4$s</label></td></tr>',
			esc_html( $label ),
			esc_attr( self::field_name( $key ) ),
			checked( (bool) BBN_Settings::get( $key ), true, false ),
			esc_html( $help )
		);
	}

	private static function color_row( $key, $label ) {
		printf(
			'<tr><th scope="row"><label for="bbn-%1$s">%2$s</label></th><td><input type="color" id="bbn-%1$s" name="%3$s" value="%4$s"> <code>%4$s</code></td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( self::field_name( $key ) ),
			esc_attr( (string) BBN_Settings::get( $key ) )
		);
	}

	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'organization';
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'organization';
		?>
		<div class="wrap bbn-admin">
			<h1><?php esc_html_e( 'Better Ballots Settings', 'bbn-site' ); ?></h1>
			<?php settings_errors(); ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=bbn-settings&tab=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form method="post" action="options.php">
				<?php settings_fields( 'bbn_settings_group' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::field_name( '_tab' ) ); ?>" value="<?php echo esc_attr( $tab ); ?>">
				<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( admin_url( 'admin.php?page=bbn-settings&tab=' . $tab ) ); ?>">
				<table class="form-table" role="presentation">
				<?php
				switch ( $tab ) {
					case 'organization':
						self::text_row( 'org_name', __( 'Organization name', 'bbn-site' ) );
						self::text_row( 'tagline', __( 'Tagline', 'bbn-site' ) );
						self::textarea_row( 'org_blurb', __( 'Short description', 'bbn-site' ), __( 'Used as the default search and social summary.', 'bbn-site' ) );
						self::text_row( 'contact_email', __( 'Public contact email', 'bbn-site' ), 'email', __( 'Shown by [bbn_contact]. Protected from spam bots.', 'bbn-site' ) );
						self::text_row( 'facebook_url', 'Facebook', 'url' );
						self::text_row( 'instagram_url', 'Instagram', 'url' );
						self::text_row( 'x_url', 'X (Twitter)', 'url' );
						self::text_row( 'youtube_url', 'YouTube', 'url' );
						echo '<tr><th scope="row"><label for="bbn-join_page_id">' . esc_html__( 'Join page', 'bbn-site' ) . '</label></th><td>';
						wp_dropdown_pages(
							array(
								'name'              => self::field_name( 'join_page_id' ),
								'id'                => 'bbn-join_page_id',
								'selected'          => absint( BBN_Settings::get( 'join_page_id' ) ),
								'show_option_none'  => esc_html__( '— Choose a page —', 'bbn-site' ),
								'option_none_value' => '0',
								'post_status'       => array( 'publish', 'draft' ),
							)
						);
						echo '<p class="description">' . esc_html__( 'The page with the sign-up form. [bbn_join_button] links here once it is published.', 'bbn-site' ) . '</p></td></tr>';
						break;

					case 'links':
						echo '<tr><td colspan="2"><p>' . esc_html__( 'Official links used by [bbn_voter_links]. Check them each election cycle; state agencies sometimes move pages.', 'bbn-site' ) . '</p></td></tr>';
						foreach ( BBN_Settings::get( 'links' ) as $key => $l ) {
							$base = self::field_name( 'links' ) . '[' . $key . ']';
							printf(
								'<tr><th scope="row"><code>%1$s</code></th><td class="bbn-link-row">
									<label>%2$s<input type="text" name="%3$s[label]" value="%4$s" class="regular-text"></label>
									<label>%5$s<input type="url" name="%3$s[url]" value="%6$s" class="large-text"></label>
									<label>%7$s<input type="text" name="%3$s[note]" value="%8$s" class="large-text"></label>
									%9$s
								</td></tr>',
								esc_html( $key ),
								esc_html__( 'Label', 'bbn-site' ),
								esc_attr( $base ),
								esc_attr( $l['label'] ),
								esc_html__( 'URL', 'bbn-site' ),
								esc_attr( $l['url'] ),
								esc_html__( 'Note', 'bbn-site' ),
								esc_attr( $l['note'] ),
								$l['url'] ? '<a href="' . esc_url( $l['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Test link', 'bbn-site' ) . '</a>' : ''
							);
						}
						break;

					case 'signups':
						self::text_row( 'signup_notify', __( 'Email new sign-ups to', 'bbn-site' ), 'email', __( 'Leave blank for no email alerts.', 'bbn-site' ) );
						self::text_row( 'signup_heading', __( 'Form heading', 'bbn-site' ) );
						self::textarea_row( 'signup_intro', __( 'Intro text', 'bbn-site' ) );
						self::textarea_row( 'signup_interests', __( 'Interest choices', 'bbn-site' ), __( 'One per line. Leave empty to hide the interests section.', 'bbn-site' ) );
						self::textarea_row( 'signup_consent', __( 'Consent text', 'bbn-site' ) );
						self::text_row( 'signup_success', __( 'Thank-you message', 'bbn-site' ) );
						self::checkbox_row( 'signup_show_county', __( 'County field', 'bbn-site' ), __( 'Ask for Nebraska county', 'bbn-site' ) );
						self::checkbox_row( 'signup_show_phone', __( 'Phone field', 'bbn-site' ), __( 'Ask for a phone number', 'bbn-site' ) );
						break;

					case 'appearance':
						echo '<tr><th scope="row"><label for="bbn-layout_scope">' . esc_html__( 'Use the Better Ballots design on', 'bbn-site' ) . '</label></th><td><select id="bbn-layout_scope" name="' . esc_attr( self::field_name( 'layout_scope' ) ) . '">';
						foreach ( array( 'site' => __( 'The whole site (recommended)', 'bbn-site' ), 'home' => __( 'The homepage only', 'bbn-site' ), 'off' => __( 'Nowhere — use the theme’s design', 'bbn-site' ) ) as $v => $label ) {
							echo '<option value="' . esc_attr( $v ) . '" ' . selected( BBN_Settings::get( 'layout_scope' ), $v, false ) . '>' . esc_html( $label ) . '</option>';
						}
						echo '</select><p class="description">' . esc_html__( 'The design brings its own header, menu and footer. The menu links come from Appearance → Menus (“Better Ballots: top menu”); until you set one up, sensible links are shown.', 'bbn-site' ) . '</p></td></tr>';
						self::color_row( 'color_navy', __( 'Navy (text and dark bands)', 'bbn-site' ) );
						self::color_row( 'color_red', __( 'Red (buttons and highlights)', 'bbn-site' ) );
						self::color_row( 'color_sky', __( 'Sky blue (small accents)', 'bbn-site' ) );
						echo '<tr><td colspan="2"><p class="description">' . esc_html__( 'These are the logo’s colors. Change them only if the brand colors change.', 'bbn-site' ) . '</p></td></tr>';
						self::checkbox_row( 'theme_switch', __( 'Display switch', 'bbn-site' ), __( 'Show “Display: Light · Dark · High contrast” in the footer', 'bbn-site' ) );
						self::text_row( 'footer_note', __( 'Footer note', 'bbn-site' ), 'text', __( 'Small print at the very bottom, such as a “paid for by” line. Leave empty to hide.', 'bbn-site' ) );
						self::checkbox_row( 'global_styles', __( 'Theme pages', 'bbn-site' ), __( 'When the Better Ballots design is off for a page, still apply the brand colors and fonts to it', 'bbn-site' ) );
						break;

					case 'cleanup':
						self::checkbox_row( 'disable_comments', __( 'Comments', 'bbn-site' ), __( 'Turn off comments and pingbacks everywhere', 'bbn-site' ) );
						self::checkbox_row( 'hide_template_bits', __( 'Template leftovers', 'bbn-site' ), __( 'Hide share buttons, related posts and the WordPress.com footer credit', 'bbn-site' ) );
						self::checkbox_row( 'clean_links', __( 'Tracking links', 'bbn-site' ), __( 'Strip fbclid, utm_ and similar tracking parameters from links in page content', 'bbn-site' ) );
						self::checkbox_row( 'meta_tags', __( 'Search & social previews', 'bbn-site' ), __( 'Set page titles and descriptions for search results and link previews', 'bbn-site' ) );
						self::checkbox_row( 'show_reviewed', __( 'Last reviewed date', 'bbn-site' ), __( 'Show “Last reviewed” at the bottom of pages that have a review date', 'bbn-site' ) );
						self::text_row( 'review_days', __( 'Review pages every (days)', 'bbn-site' ), 'number', __( 'The dashboard flags pages not reviewed within this many days.', 'bbn-site' ) );
						break;
				}
				?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Help                                                                */
	/* ------------------------------------------------------------------ */

	public static function render_help() {
		$faq = array(
			array(
				__( 'Change words or buttons on the homepage', 'bbn-site' ),
				__( 'Go to Better Ballots → Homepage. Click a section’s name to open it, change the text, then click “Save homepage”. Changes show on the site straight away. If something goes wrong, “Reset this section” puts back the original wording.', 'bbn-site' ),
			),
			array(
				__( 'Hide a homepage section or change the order', 'bbn-site' ),
				__( 'In Better Ballots → Homepage, untick “Show this section” to hide it. To move a section, drag its box by the handle on the left, or use the ↑ and ↓ arrows. Then save.', 'bbn-site' ),
			),
			array(
				__( 'Add or update a current initiative (bill, petition, local effort)', 'bbn-site' ),
				__( 'Go to Better Ballots → Current Initiatives → Add New. Give it a name and a one- or two-sentence summary in the Excerpt box. In “Card details”, pick what kind of effort it is and where it is now; the card’s progress dots update from that. Add a button so visitors know what to do. When it moves forward, just change “Where is it now?”. When it’s over, untick it from the homepage or move it to the trash.', 'bbn-site' ),
			),
			array(
				__( 'Show the newest post about an initiative on its card', 'bbn-site' ),
				__( 'Give the initiative its own news category (Posts → Categories), choose that category in the initiative’s “News category” box, and put posts about it in that category. The card always links to the newest one.', 'bbn-site' ),
			),
			array(
				__( 'Write a news post', 'bbn-site' ),
				__( 'Go to Posts → Add New. Write the post, choose one of your topics under Categories, and set a featured image if you have one. The homepage’s “Stay informed” section picks it up automatically. To keep a post in the big featured spot, tick “Stick to the top of the blog” in the post’s settings.', 'bbn-site' ),
			),
			array(
				__( 'Add election dates', 'bbn-site' ),
				__( 'Go to Better Ballots → Key Dates → Add New. Enter the date, choose a category and paste the link to the Secretary of State’s calendar as the source. Past dates disappear from the site by themselves.', 'bbn-site' ),
			),
			array(
				__( 'Mark a reform as passed', 'bbn-site' ),
				__( 'Go to Better Ballots → Reforms, open the reform, set Status to “Now law” and write a short note such as “LB 20 · 2024”. It moves from the list to a stamped card.', 'bbn-site' ),
			),
			array(
				__( 'Change the menu at the top', 'bbn-site' ),
				__( 'Go to Appearance → Menus. Create a menu, add the pages you want, and tick “Better Ballots: top menu” under Menu Settings. Do the same with “Better Ballots: footer menu” for the footer. Until you do, the site shows a sensible set of links.', 'bbn-site' ),
			),
			array(
				__( 'See who signed up', 'bbn-site' ),
				__( 'Better Ballots → Sign-ups. Use “Export CSV” to open the list in Excel or Google Sheets. Mark people as Contacted or Active volunteer to keep track.', 'bbn-site' ),
			),
			array(
				__( 'Keep the voter information correct', 'bbn-site' ),
				__( 'Each election cycle, update the key dates and check the official links in Settings → Voter links. When you’ve checked a page, open it and click “Mark reviewed today”. The Dashboard lists anything overdue.', 'bbn-site' ),
			),
		);
		?>
		<div class="wrap bbn-admin bbn-help">
			<h1><?php esc_html_e( 'Help: how do I…', 'bbn-site' ); ?></h1>
			<p class="bbn-lead"><?php esc_html_e( 'Short answers to the things you’ll do most. Nothing here can break the site: you can always undo a change by editing it again.', 'bbn-site' ); ?></p>
			<div class="bbn-faq">
				<?php foreach ( $faq as $i => $item ) : ?>
					<details <?php echo 0 === $i ? 'open' : ''; ?>>
						<summary><?php echo esc_html( $item[0] ); ?></summary>
						<p><?php echo esc_html( $item[1] ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>

			<h2><?php esc_html_e( 'For whoever maintains the site: shortcodes', 'bbn-site' ); ?></h2>
			<p><?php esc_html_e( 'Add these to any page with the Shortcode block. Content comes from the Better Ballots menu, so you update it in one place.', 'bbn-site' ); ?></p>
			<table class="widefat striped bbn-help-table">
				<thead><tr><th><?php esc_html_e( 'Shortcode', 'bbn-site' ); ?></th><th><?php esc_html_e( 'What it shows', 'bbn-site' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( BBN_Shortcodes::reference() as $code => $desc ) : ?>
					<tr><td><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><?php esc_html_e( 'Voter link keys:', 'bbn-site' ); ?> <code><?php echo esc_html( implode( ', ', array_keys( BBN_Settings::get( 'links' ) ) ) ); ?></code></p>
		</div>
		<?php
	}
}
