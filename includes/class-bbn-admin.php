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

			<div class="bbn-stats">
				<?php
				$stats = array(
					array( __( 'Sign-ups', 'bbn-site' ), BBN_Signups::count(), current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=bbn-signups' ) : '' ),
					array( __( 'New sign-ups', 'bbn-site' ), BBN_Signups::count( 'new' ), current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=bbn-signups&status=new' ) : '' ),
					array( __( 'Initiatives', 'bbn-site' ), (int) wp_count_posts( 'bbn_initiative' )->publish, admin_url( 'edit.php?post_type=bbn_initiative' ) ),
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
			<p><?php esc_html_e( 'Adds the three reform initiatives, two recent wins now in law, existing podcast resources, and draft Voter Guide pages written from Nebraska Secretary of State information. Pages are created as drafts. Running it again skips anything already created.', 'bbn-site' ); ?></p>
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
			'appearance'   => __( 'Appearance', 'bbn-site' ),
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
						self::color_row( 'color_primary', __( 'Primary color', 'bbn-site' ) );
						self::color_row( 'color_accent', __( 'Accent color', 'bbn-site' ) );
						self::color_row( 'color_text', __( 'Text color', 'bbn-site' ) );
						self::color_row( 'color_background', __( 'Background color', 'bbn-site' ) );
						echo '<tr><th scope="row"><label for="bbn-font_headings">' . esc_html__( 'Heading font', 'bbn-site' ) . '</label></th><td><select id="bbn-font_headings" name="' . esc_attr( self::field_name( 'font_headings' ) ) . '">';
						foreach ( array( 'serif' => __( 'Serif (Georgia)', 'bbn-site' ), 'sans' => __( 'Sans-serif (system)', 'bbn-site' ), 'theme' => __( 'Use the theme’s font', 'bbn-site' ) ) as $v => $label ) {
							echo '<option value="' . esc_attr( $v ) . '" ' . selected( BBN_Settings::get( 'font_headings' ), $v, false ) . '>' . esc_html( $label ) . '</option>';
						}
						echo '</select></td></tr>';
						self::checkbox_row( 'global_styles', __( 'Site-wide styling', 'bbn-site' ), __( 'Apply the colors and fonts to headings, links, buttons and page width across the whole site, not just plugin content.', 'bbn-site' ) );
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
		?>
		<div class="wrap bbn-admin">
			<h1><?php esc_html_e( 'Help & shortcodes', 'bbn-site' ); ?></h1>
			<p><?php esc_html_e( 'Add any of these to a page with the Shortcode block. Content comes from the Better Ballots menu, so you update it in one place.', 'bbn-site' ); ?></p>
			<table class="widefat striped bbn-help-table">
				<thead><tr><th><?php esc_html_e( 'Shortcode', 'bbn-site' ); ?></th><th><?php esc_html_e( 'What it shows', 'bbn-site' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( BBN_Shortcodes::reference() as $code => $desc ) : ?>
					<tr><td><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h2><?php esc_html_e( 'Voter link keys', 'bbn-site' ); ?></h2>
			<p><code><?php echo esc_html( implode( ', ', array_keys( BBN_Settings::get( 'links' ) ) ) ); ?></code></p>
			<h2><?php esc_html_e( 'Keeping the site current', 'bbn-site' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Each election cycle, add the key dates from the Secretary of State’s official calendar, with a source link on each.', 'bbn-site' ); ?></li>
				<li><?php esc_html_e( 'When you confirm a page’s facts, click “Mark reviewed today” in the page editor sidebar.', 'bbn-site' ); ?></li>
				<li><?php esc_html_e( 'When a bill passes or dies, update its initiative’s status and bill fields.', 'bbn-site' ); ?></li>
				<li><?php esc_html_e( 'Work through the Dashboard’s content-health list until it is clear.', 'bbn-site' ); ?></li>
			</ol>
		</div>
		<?php
	}
}
