<?php
/**
 * Homepage content: one option holding every section's words, links,
 * on/off switch and order, plus the Better Ballots → Homepage editing screen.
 *
 * Written for editors with no WordPress experience: every field is labeled
 * in plain words, nothing can be left in a broken state, and any section
 * can be reset to its original wording.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Home {

	const OPTION = 'bbn_home';

	/** @var array|null */
	private static $cache = null;

	public static function init() {
		add_action( 'admin_post_bbn_save_home', array( __CLASS__, 'save' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Sections and fields                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Section definitions: title, help, and fields. Each field: label, type
	 * (text|textarea|url|select|image|date|number|category), default, help?, options?
	 */
	public static function sections() {
		return array(
			'hero'        => array(
				'title'  => __( 'Top of the page', 'bbn-site' ),
				'help'   => __( 'The first thing visitors see: your logo on the left, three ballot-style lines on the right.', 'bbn-site' ),
				'fields' => array(
					'logo_id'   => array( 'label' => __( 'Logo', 'bbn-site' ), 'type' => 'image', 'default' => 0, 'help' => __( 'Leave empty to use the Better Ballots Nebraska logo that comes with the plugin.', 'bbn-site' ) ),
					'eyebrow'   => array( 'label' => __( 'Small label above the lines', 'bbn-site' ), 'type' => 'text', 'default' => 'Nonpartisan · Volunteer-run · Nebraska' ),
					'line1'     => array( 'label' => __( 'Line 1', 'bbn-site' ), 'type' => 'text', 'default' => 'Better choices.' ),
					'line2'     => array( 'label' => __( 'Line 2', 'bbn-site' ), 'type' => 'text', 'default' => 'Better candidates.' ),
					'line3'     => array( 'label' => __( 'Line 3', 'bbn-site' ), 'type' => 'text', 'default' => 'Better ideas.' ),
					'red_line'  => array( 'label' => __( 'Which line is red?', 'bbn-site' ), 'type' => 'select', 'default' => '2', 'options' => array( '0' => __( 'None', 'bbn-site' ), '1' => __( 'Line 1', 'bbn-site' ), '2' => __( 'Line 2', 'bbn-site' ), '3' => __( 'Line 3', 'bbn-site' ) ) ),
					'intro'     => array( 'label' => __( 'Sentence under the lines', 'bbn-site' ), 'type' => 'textarea', 'default' => 'We’re Nebraska voters working for election reform, and helping every Nebraskan vote with confidence.' ),
					'btn1_text' => array( 'label' => __( 'Main button text', 'bbn-site' ), 'type' => 'text', 'default' => 'Get ready to vote' ),
					'btn1_url'  => array( 'label' => __( 'Main button link', 'bbn-site' ), 'type' => 'url', 'default' => '#guide' ),
					'btn2_text' => array( 'label' => __( 'Second button text', 'bbn-site' ), 'type' => 'text', 'default' => 'What we stand for', 'help' => __( 'Leave empty to hide the second button.', 'bbn-site' ) ),
					'btn2_url'  => array( 'label' => __( 'Second button link', 'bbn-site' ), 'type' => 'url', 'default' => '#reforms' ),
				),
			),
			'reforms'     => array(
				'title'  => __( 'What we stand for', 'bbn-site' ),
				'help'   => __( 'The list comes from Better Ballots → Reforms: “Working on it” reforms are listed, and “Now law” ones get a stamped card.', 'bbn-site' ),
				'fields' => array(
					'eyebrow' => array( 'label' => __( 'Small label', 'bbn-site' ), 'type' => 'text', 'default' => 'What we stand for' ),
					'style'   => array( 'label' => __( 'Background color', 'bbn-site' ), 'type' => 'select', 'default' => 'sky', 'options' => array( 'sky' => __( 'Sky blue', 'bbn-site' ), 'light' => __( 'Light (same as the page)', 'bbn-site' ), 'red' => __( 'Red', 'bbn-site' ) ), 'help' => __( 'Pick a color different from the sections above and below it.', 'bbn-site' ) ),
				),
			),
			'initiatives' => array(
				'title'  => __( 'Current initiatives', 'bbn-site' ),
				'help'   => __( 'Cards come from Better Ballots → Current Initiatives. This section hides itself when there are none.', 'bbn-site' ),
				'fields' => array(
					'eyebrow' => array( 'label' => __( 'Small label', 'bbn-site' ), 'type' => 'text', 'default' => 'Current initiatives' ),
					'heading' => array( 'label' => __( 'Heading', 'bbn-site' ), 'type' => 'text', 'default' => 'What we’re working on now' ),
					'intro'   => array( 'label' => __( 'Intro', 'bbn-site' ), 'type' => 'textarea', 'default' => 'Bills, petitions and local efforts we’re tracking, and the one thing you can do for each.' ),
					'count'   => array( 'label' => __( 'How many cards to show', 'bbn-site' ), 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6 ),
				),
			),
			'news'        => array(
				'title'  => __( 'Stay informed (news)', 'bbn-site' ),
				'help'   => __( 'Shows your newest posts. Mark a post “Sticky” (in the post’s settings) to make it the big featured post; otherwise the newest one is featured.', 'bbn-site' ),
				'fields' => array(
					'eyebrow'  => array( 'label' => __( 'Small label', 'bbn-site' ), 'type' => 'text', 'default' => 'News & updates' ),
					'heading'  => array( 'label' => __( 'Heading', 'bbn-site' ), 'type' => 'text', 'default' => 'Stay informed' ),
					'cat_red'  => array( 'label' => __( 'Topic with a red dot', 'bbn-site' ), 'type' => 'category', 'default' => '', 'help' => __( 'Suggested: Initiative updates.', 'bbn-site' ) ),
					'cat_sky'  => array( 'label' => __( 'Topic with a blue dot', 'bbn-site' ), 'type' => 'category', 'default' => '', 'help' => __( 'Suggested: Explainers.', 'bbn-site' ) ),
					'cat_navy' => array( 'label' => __( 'Topic with a navy dot', 'bbn-site' ), 'type' => 'category', 'default' => '', 'help' => __( 'Suggested: In the news.', 'bbn-site' ) ),
					'count'    => array( 'label' => __( 'Posts in the list beside the featured one', 'bbn-site' ), 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 6 ),
					'all_text' => array( 'label' => __( 'Link to all posts', 'bbn-site' ), 'type' => 'text', 'default' => 'See all news →' ),
				),
			),
			'steps'       => array(
				'title'  => __( 'Voter steps (three big panels)', 'bbn-site' ),
				'help'   => __( 'Leave a panel’s heading empty to hide that panel.', 'bbn-site' ),
				'fields' => self::panel_fields(),
			),
			'join'        => array(
				'title'  => __( 'Join the movement (red band)', 'bbn-site' ),
				'help'   => __( 'Usually the last section. The button goes to your sign-up page.', 'bbn-site' ),
				'fields' => array(
					'heading'  => array( 'label' => __( 'Big words', 'bbn-site' ), 'type' => 'textarea', 'default' => "Show up.\nSign up.", 'help' => __( 'Press Enter to start a new line.', 'bbn-site' ) ),
					'text'     => array( 'label' => __( 'Sentence', 'bbn-site' ), 'type' => 'textarea', 'default' => 'We’re all volunteers. Get updates on our work and the easiest ways to help.' ),
					'btn_text' => array( 'label' => __( 'Button text', 'bbn-site' ), 'type' => 'text', 'default' => 'Join the movement' ),
					'btn_url'  => array( 'label' => __( 'Button link', 'bbn-site' ), 'type' => 'url', 'default' => '', 'help' => __( 'Leave empty to use the Join page chosen in Settings.', 'bbn-site' ) ),
				),
			),
		);
	}

	private static function panel_fields() {
		$defaults = array(
			1 => array( 'Get registered', 'Check your registration and polling place in a minute, or sign up online with a Nebraska driver’s license or state ID.', 'Check my registration', 'https://www.votercheck.necvr.ne.gov/voterview', 'red' ),
			2 => array( 'Bring your ID', 'A photo ID is required at every election. It can be expired. Don’t have one? The DMV issues a state ID free for voting.', 'What counts as ID', 'https://sos.nebraska.gov/voter-id', 'light' ),
			3 => array( 'Vote your way', 'Early in person, by mail with no excuse needed, or on Election Day. Mail ballots must arrive by 8 p.m.', 'Plan my vote', 'https://sos.nebraska.gov/elections/early-voting', 'navy' ),
		);
		$styles = array( 'red' => __( 'Red', 'bbn-site' ), 'light' => __( 'Light', 'bbn-site' ), 'navy' => __( 'Navy', 'bbn-site' ) );
		$out    = array();
		foreach ( $defaults as $n => $d ) {
			/* translators: %d: panel number */
			$p                       = sprintf( __( 'Panel %d', 'bbn-site' ), $n );
			$out[ "p{$n}_heading" ]  = array( 'label' => $p . ' — ' . __( 'heading', 'bbn-site' ), 'type' => 'text', 'default' => $d[0], 'group' => $p );
			$out[ "p{$n}_text" ]     = array( 'label' => $p . ' — ' . __( 'text', 'bbn-site' ), 'type' => 'textarea', 'default' => $d[1], 'group' => $p );
			$out[ "p{$n}_btn_text" ] = array( 'label' => $p . ' — ' . __( 'button text', 'bbn-site' ), 'type' => 'text', 'default' => $d[2], 'group' => $p );
			$out[ "p{$n}_btn_url" ]  = array( 'label' => $p . ' — ' . __( 'button link', 'bbn-site' ), 'type' => 'url', 'default' => $d[3], 'group' => $p );
			$out[ "p{$n}_style" ]    = array( 'label' => $p . ' — ' . __( 'color', 'bbn-site' ), 'type' => 'select', 'default' => $d[4], 'options' => $styles, 'group' => $p );
		}
		return $out;
	}

	public static function default_order() {
		return array( 'hero', 'reforms', 'initiatives', 'news', 'steps', 'join' );
	}

	public static function defaults() {
		$out = array( 'order' => self::default_order() );
		foreach ( self::sections() as $key => $section ) {
			$out[ $key ] = array( 'show' => 1 );
			foreach ( $section['fields'] as $f => $def ) {
				$out[ $key ][ $f ] = $def['default'];
			}
		}
		return $out;
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved = get_option( self::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();
			$data  = self::defaults();
			foreach ( $data as $key => $value ) {
				if ( 'order' === $key ) {
					continue;
				}
				if ( isset( $saved[ $key ] ) && is_array( $saved[ $key ] ) ) {
					$data[ $key ] = array_merge( $value, $saved[ $key ] );
				}
			}
			// Order: saved order first, then any new sections added in later versions.
			$order = isset( $saved['order'] ) && is_array( $saved['order'] ) ? array_values( array_intersect( $saved['order'], self::default_order() ) ) : array();
			foreach ( self::default_order() as $k ) {
				if ( ! in_array( $k, $order, true ) ) {
					$order[] = $k;
				}
			}
			$data['order'] = $order;
			self::$cache   = $data;
		}
		return self::$cache;
	}

	public static function get( $section, $field = null ) {
		$all = self::all();
		if ( ! isset( $all[ $section ] ) ) {
			return null;
		}
		if ( null === $field ) {
			return $all[ $section ];
		}
		return isset( $all[ $section ][ $field ] ) ? $all[ $section ][ $field ] : null;
	}

	/* ------------------------------------------------------------------ */
	/* Saving                                                              */
	/* ------------------------------------------------------------------ */

	public static function save() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'bbn-site' ), 403 );
		}
		check_admin_referer( 'bbn_save_home' );
		$input    = isset( $_POST['bbn_home'] ) && is_array( $_POST['bbn_home'] ) ? wp_unslash( $_POST['bbn_home'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
		$current  = self::all();
		$sections = self::sections();
		$reset    = isset( $_POST['bbn_reset'] ) ? sanitize_key( wp_unslash( $_POST['bbn_reset'] ) ) : '';

		$out = array();
		foreach ( $sections as $key => $section ) {
			if ( $reset === $key ) {
				$out[ $key ] = self::defaults()[ $key ];
				continue;
			}
			$in          = isset( $input[ $key ] ) && is_array( $input[ $key ] ) ? $input[ $key ] : array();
			$out[ $key ] = array( 'show' => empty( $in['show'] ) ? 0 : 1 );
			foreach ( $section['fields'] as $f => $def ) {
				$raw = isset( $in[ $f ] ) ? $in[ $f ] : '';
				switch ( $def['type'] ) {
					case 'textarea':
						$val = sanitize_textarea_field( $raw );
						break;
					case 'url':
						$raw = trim( (string) $raw );
						// Allow on-page anchors like #guide as well as full links.
						$val = ( '' !== $raw && '#' === $raw[0] ) ? '#' . sanitize_title( substr( $raw, 1 ) ) : esc_url_raw( $raw );
						break;
					case 'select':
						$val = array_key_exists( (string) $raw, $def['options'] ) ? (string) $raw : (string) $def['default'];
						break;
					case 'image':
					case 'category':
						$val = absint( $raw );
						$val = $val ? $val : '';
						if ( 'image' === $def['type'] ) {
							$val = (int) $val;
						}
						break;
					case 'number':
						$val = max( isset( $def['min'] ) ? $def['min'] : 0, min( isset( $def['max'] ) ? $def['max'] : 99, absint( $raw ) ) );
						break;
					default:
						$val = sanitize_text_field( $raw );
				}
				$out[ $key ][ $f ] = $val;
			}
		}

		$order = isset( $_POST['bbn_order'] ) ? array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['bbn_order'] ) ) ) ) : $current['order'];
		$order = array_values( array_intersect( $order, self::default_order() ) );
		if ( count( $order ) !== count( self::default_order() ) ) {
			$order = $current['order'];
		}
		$out['order'] = $order;

		update_option( self::OPTION, $out, false );
		self::$cache = null;
		wp_safe_redirect( add_query_arg( array( 'page' => 'bbn-home', 'bbn_msg' => $reset ? 'reset' : 'saved' ), admin_url( 'admin.php' ) ) . ( $reset ? '#bbn-sec-' . $reset : '' ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Editing screen                                                      */
	/* ------------------------------------------------------------------ */

	public static function render_admin() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return;
		}
		$data     = self::all();
		$sections = self::sections();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['bbn_msg'] ) ? sanitize_key( $_GET['bbn_msg'] ) : '';
		?>
		<div class="wrap bbn-admin bbn-home-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Homepage', 'bbn-site' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View homepage', 'bbn-site' ); ?></a>
			<hr class="wp-header-end">
			<?php if ( 'saved' === $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Homepage saved. Changes are live now.', 'bbn-site' ); ?></p></div>
			<?php elseif ( 'reset' === $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'That section is back to its original wording.', 'bbn-site' ); ?></p></div>
			<?php endif; ?>

			<p class="bbn-lead"><?php esc_html_e( 'Each box below is one section of the homepage, in the order visitors see them. Open a box to change its words or links. Drag a box by its handle to move the section. Untick “Show this section” to hide it. Click “Save homepage” when you’re done.', 'bbn-site' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="bbn-home-form">
				<input type="hidden" name="action" value="bbn_save_home">
				<input type="hidden" name="bbn_order" id="bbn-order" value="<?php echo esc_attr( implode( ',', $data['order'] ) ); ?>">
				<?php wp_nonce_field( 'bbn_save_home' ); ?>

				<div id="bbn-sections" class="bbn-sections">
				<?php foreach ( $data['order'] as $key ) : ?>
					<?php
					$section = $sections[ $key ];
					$vals    = $data[ $key ];
					?>
					<details class="bbn-section<?php echo $vals['show'] ? '' : ' is-hidden'; ?>" id="bbn-sec-<?php echo esc_attr( $key ); ?>" data-key="<?php echo esc_attr( $key ); ?>">
						<summary>
							<span class="bbn-handle dashicons dashicons-move" aria-hidden="true" title="<?php esc_attr_e( 'Drag to move', 'bbn-site' ); ?>"></span>
							<span class="bbn-section__title"><?php echo esc_html( $section['title'] ); ?></span>
							<span class="bbn-section__state"><?php echo $vals['show'] ? esc_html__( 'Showing', 'bbn-site' ) : esc_html__( 'Hidden', 'bbn-site' ); ?></span>
							<span class="bbn-move">
								<button type="button" class="button-link bbn-up" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: section */ __( 'Move %s up', 'bbn-site' ), $section['title'] ) ); ?>">↑</button>
								<button type="button" class="button-link bbn-down" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: section */ __( 'Move %s down', 'bbn-site' ), $section['title'] ) ); ?>">↓</button>
							</span>
						</summary>
						<div class="bbn-section__body">
							<p class="description"><?php echo esc_html( $section['help'] ); ?></p>
							<p><label class="bbn-show"><input type="checkbox" name="bbn_home[<?php echo esc_attr( $key ); ?>][show]" value="1" <?php checked( $vals['show'] ); ?>> <?php esc_html_e( 'Show this section', 'bbn-site' ); ?></label></p>
							<?php self::render_fields( $key, $section['fields'], $vals ); ?>
							<p class="bbn-section__actions">
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Save homepage', 'bbn-site' ); ?></button>
								<button type="submit" class="button-link bbn-reset" name="bbn_reset" value="<?php echo esc_attr( $key ); ?>" data-confirm="<?php esc_attr_e( 'Put this section back to its original wording? Your changes to this section will be lost.', 'bbn-site' ); ?>"><?php esc_html_e( 'Reset this section', 'bbn-site' ); ?></button>
							</p>
						</div>
					</details>
				<?php endforeach; ?>
				</div>

				<p class="bbn-savebar"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save homepage', 'bbn-site' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	private static function render_fields( $key, $fields, $vals ) {
		$group = '';
		foreach ( $fields as $f => $def ) {
			if ( ! empty( $def['group'] ) && $def['group'] !== $group ) {
				if ( $group ) {
					echo '</fieldset>';
				}
				$group = $def['group'];
				echo '<fieldset class="bbn-group"><legend>' . esc_html( $group ) . '</legend>';
			}
			$name  = 'bbn_home[' . $key . '][' . $f . ']';
			$id    = 'bbn-' . $key . '-' . $f;
			$val   = isset( $vals[ $f ] ) ? $vals[ $f ] : $def['default'];
			$label = ! empty( $def['group'] ) ? preg_replace( '/^.*? — /u', '', $def['label'] ) : $def['label'];
			echo '<div class="bbn-field bbn-field--' . esc_attr( $def['type'] ) . '">';
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( ucfirst( $label ) ) . '</label>';
			switch ( $def['type'] ) {
				case 'textarea':
					echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" class="large-text">' . esc_textarea( $val ) . '</textarea>';
					break;
				case 'select':
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
					foreach ( $def['options'] as $opt => $text ) {
						echo '<option value="' . esc_attr( $opt ) . '" ' . selected( (string) $val, (string) $opt, false ) . '>' . esc_html( $text ) . '</option>';
					}
					echo '</select>';
					break;
				case 'category':
					wp_dropdown_categories(
						array(
							'name'              => $name,
							'id'                => $id,
							'selected'          => absint( $val ),
							'show_option_none'  => __( '— None —', 'bbn-site' ),
							'option_none_value' => '',
							'hide_empty'        => 0,
							'hierarchical'      => 1,
						)
					);
					break;
				case 'image':
					$src = $val ? wp_get_attachment_image_url( (int) $val, 'medium' ) : '';
					echo '<div class="bbn-image" data-empty="' . esc_attr__( 'Using the plugin’s logo', 'bbn-site' ) . '">';
					echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ? $val : '' ) . '">';
					echo '<span class="bbn-image__preview">' . ( $src ? '<img src="' . esc_url( $src ) . '" alt="">' : '<img src="' . esc_url( BBN_URL . 'assets/img/bbn-logo.png' ) . '" alt="">' ) . '</span>';
					echo '<button type="button" class="button bbn-image__pick">' . esc_html__( 'Choose image', 'bbn-site' ) . '</button> ';
					echo '<button type="button" class="button-link bbn-image__clear">' . esc_html__( 'Use the plugin’s logo', 'bbn-site' ) . '</button>';
					echo '</div>';
					break;
				case 'number':
					echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" min="' . esc_attr( isset( $def['min'] ) ? $def['min'] : 0 ) . '" max="' . esc_attr( isset( $def['max'] ) ? $def['max'] : 99 ) . '" class="small-text">';
					break;
				default:
					echo '<input type="' . esc_attr( 'url' === $def['type'] ? 'text' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="large-text"' . ( 'url' === $def['type'] ? ' placeholder="https://… ' . esc_attr__( 'or #section-name', 'bbn-site' ) . '" inputmode="url"' : '' ) . '>';
			}
			if ( ! empty( $def['help'] ) ) {
				echo '<p class="description">' . esc_html( $def['help'] ) . '</p>';
			}
			echo '</div>';
		}
		if ( $group ) {
			echo '</fieldset>';
		}
	}
}
