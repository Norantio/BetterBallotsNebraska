<?php
/**
 * Native "Join the Movement" sign-ups: storage, public form, spam protection,
 * admin list, CSV export, and WordPress privacy export/erase support.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Signups {

	const RATE_LIMIT     = 5;   // Submissions per IP per hour.
	const MIN_FILL_SECS  = 3;   // Faster than this is almost certainly a bot.

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bbn_signups';
	}

	public static function init() {
		add_action( 'admin_post_nopriv_bbn_signup', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_bbn_signup', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_bbn_export_signups', array( __CLASS__, 'export_csv' ) );
		add_action( 'admin_post_bbn_signup_action', array( __CLASS__, 'handle_admin_action' ) );

		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_text' ) );
	}

	public static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			first_name varchar(100) NOT NULL DEFAULT '',
			last_name varchar(100) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL,
			zip varchar(10) NOT NULL DEFAULT '',
			county varchar(60) NOT NULL DEFAULT '',
			phone varchar(30) NOT NULL DEFAULT '',
			interests text NOT NULL,
			consent tinyint(1) NOT NULL DEFAULT 0,
			source_page bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'new',
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY created_at (created_at)
		) {$charset};";
		dbDelta( $sql );
	}

	/** Nebraska's 93 counties, for the optional county field. */
	public static function counties() {
		return array( 'Adams', 'Antelope', 'Arthur', 'Banner', 'Blaine', 'Boone', 'Box Butte', 'Boyd', 'Brown', 'Buffalo', 'Burt', 'Butler', 'Cass', 'Cedar', 'Chase', 'Cherry', 'Cheyenne', 'Clay', 'Colfax', 'Cuming', 'Custer', 'Dakota', 'Dawes', 'Dawson', 'Deuel', 'Dixon', 'Dodge', 'Douglas', 'Dundy', 'Fillmore', 'Franklin', 'Frontier', 'Furnas', 'Gage', 'Garden', 'Garfield', 'Gosper', 'Grant', 'Greeley', 'Hall', 'Hamilton', 'Harlan', 'Hayes', 'Hitchcock', 'Holt', 'Hooker', 'Howard', 'Jefferson', 'Johnson', 'Kearney', 'Keith', 'Keya Paha', 'Kimball', 'Knox', 'Lancaster', 'Lincoln', 'Logan', 'Loup', 'Madison', 'McPherson', 'Merrick', 'Morrill', 'Nance', 'Nemaha', 'Nuckolls', 'Otoe', 'Pawnee', 'Perkins', 'Phelps', 'Pierce', 'Platte', 'Polk', 'Red Willow', 'Richardson', 'Rock', 'Saline', 'Sarpy', 'Saunders', 'Scotts Bluff', 'Seward', 'Sheridan', 'Sherman', 'Sioux', 'Stanton', 'Thayer', 'Thomas', 'Thurston', 'Valley', 'Washington', 'Wayne', 'Webster', 'Wheeler', 'York' );
	}

	/* ------------------------------------------------------------------ */
	/* Public form                                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Render the sign-up form. Uses a honeypot and a fill-time check instead of
	 * a nonce, because nonces break on cached pages for logged-out visitors.
	 */
	public static function render_form( $atts = array() ) {
		$atts   = shortcode_atts( array( 'heading' => '' ), $atts, 'bbn_signup_form' );
		$s      = BBN_Settings::all();
		$status = isset( $_GET['bbn_signup'] ) ? sanitize_key( $_GET['bbn_signup'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// heading="none" hides it (e.g. when the page title already says it).
		$heading = '' !== $atts['heading'] ? $atts['heading'] : $s['signup_heading'];
		$heading = 'none' === $heading ? '' : $heading;

		ob_start();
		echo '<section class="bbn-signup" id="bbn-signup">';
		if ( $heading ) {
			echo '<h2 class="bbn-signup__heading">' . esc_html( $heading ) . '</h2>';
		}
		if ( 'success' === $status ) {
			echo '<div class="bbn-notice bbn-notice--success" role="status">' . esc_html( $s['signup_success'] ) . '</div></section>';
			return ob_get_clean();
		}
		if ( $s['signup_intro'] ) {
			echo '<p class="bbn-signup__intro">' . esc_html( $s['signup_intro'] ) . '</p>';
		}
		$errors = array(
			'invalid' => __( 'Please enter your first name and a valid email address, and check the consent box.', 'bbn-site' ),
			'limit'   => __( 'Too many sign-ups from this connection. Please try again later.', 'bbn-site' ),
			'error'   => __( 'Something went wrong. Please try again.', 'bbn-site' ),
		);
		if ( isset( $errors[ $status ] ) ) {
			echo '<div class="bbn-notice bbn-notice--error" role="alert">' . esc_html( $errors[ $status ] ) . '</div>';
		}
		?>
		<form class="bbn-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bbn_signup">
			<input type="hidden" name="bbn_source" value="<?php echo esc_attr( (string) get_the_ID() ); ?>">
			<input type="hidden" name="bbn_ts" value="<?php echo esc_attr( (string) time() ); ?>">
			<div class="bbn-form__hp" aria-hidden="true">
				<label>Leave this field empty <input type="text" name="bbn_website" tabindex="-1" autocomplete="off"></label>
			</div>
			<div class="bbn-form__row">
				<p class="bbn-form__field">
					<label for="bbn-first"><?php esc_html_e( 'First name', 'bbn-site' ); ?> <span aria-hidden="true">*</span></label>
					<input id="bbn-first" type="text" name="first_name" required autocomplete="given-name" maxlength="100">
				</p>
				<p class="bbn-form__field">
					<label for="bbn-last"><?php esc_html_e( 'Last name', 'bbn-site' ); ?></label>
					<input id="bbn-last" type="text" name="last_name" autocomplete="family-name" maxlength="100">
				</p>
			</div>
			<div class="bbn-form__row">
				<p class="bbn-form__field">
					<label for="bbn-email"><?php esc_html_e( 'Email', 'bbn-site' ); ?> <span aria-hidden="true">*</span></label>
					<input id="bbn-email" type="email" name="email" required autocomplete="email" maxlength="190">
				</p>
				<p class="bbn-form__field">
					<label for="bbn-zip"><?php esc_html_e( 'ZIP code', 'bbn-site' ); ?></label>
					<input id="bbn-zip" type="text" name="zip" inputmode="numeric" pattern="[0-9]{5}" autocomplete="postal-code" maxlength="5">
				</p>
			</div>
			<?php if ( $s['signup_show_county'] || $s['signup_show_phone'] ) : ?>
			<div class="bbn-form__row">
				<?php if ( $s['signup_show_county'] ) : ?>
				<p class="bbn-form__field">
					<label for="bbn-county"><?php esc_html_e( 'County', 'bbn-site' ); ?></label>
					<select id="bbn-county" name="county">
						<option value=""><?php esc_html_e( 'Choose your county', 'bbn-site' ); ?></option>
						<?php foreach ( self::counties() as $c ) : ?>
							<option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php endif; ?>
				<?php if ( $s['signup_show_phone'] ) : ?>
				<p class="bbn-form__field">
					<label for="bbn-phone"><?php esc_html_e( 'Phone', 'bbn-site' ); ?></label>
					<input id="bbn-phone" type="tel" name="phone" autocomplete="tel" maxlength="30">
				</p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
			<?php $interests = BBN_Settings::interests(); ?>
			<?php if ( $interests ) : ?>
			<fieldset class="bbn-form__interests">
				<legend><?php esc_html_e( 'I’m interested in', 'bbn-site' ); ?></legend>
				<?php foreach ( $interests as $i => $interest ) : ?>
					<label><input type="checkbox" name="interests[]" value="<?php echo esc_attr( $interest ); ?>"> <?php echo esc_html( $interest ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<?php endif; ?>
			<p class="bbn-form__consent">
				<label><input type="checkbox" name="consent" value="1" required> <?php echo esc_html( $s['signup_consent'] ); ?></label>
			</p>
			<?php
			$privacy = get_privacy_policy_url();
			if ( $privacy ) {
				echo '<p class="bbn-form__privacy"><a href="' . esc_url( $privacy ) . '">' . esc_html__( 'How we use your information', 'bbn-site' ) . '</a></p>';
			}
			?>
			<p><button type="submit" class="bbn-button"><?php esc_html_e( 'Sign me up', 'bbn-site' ); ?></button></p>
		</form>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function handle_submit() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form; see render_form().
		$back = wp_get_referer();
		$back = $back ? remove_query_arg( 'bbn_signup', $back ) : home_url( '/' );
		$back = strtok( $back, '#' );

		$redirect = static function ( $code ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'bbn_signup', $code, $back ) . '#bbn-signup' );
			exit;
		};

		// Bots: honeypot filled or submitted too fast. Pretend success.
		$ts = isset( $_POST['bbn_ts'] ) ? absint( $_POST['bbn_ts'] ) : 0;
		if ( ! empty( $_POST['bbn_website'] ) || ! $ts || ( time() - $ts ) < self::MIN_FILL_SECS ) {
			$redirect( 'success' );
		}

		$ip_key = 'bbn_rl_' . md5( wp_salt( 'nonce' ) . self::client_ip() );
		$count  = (int) get_transient( $ip_key );
		if ( $count >= self::RATE_LIMIT ) {
			$redirect( 'limit' );
		}

		$data = self::sanitize_submission( wp_unslash( $_POST ) );
		// phpcs:enable
		if ( is_wp_error( $data ) ) {
			$redirect( 'invalid' );
		}

		$saved = self::upsert( $data );
		if ( ! $saved ) {
			$redirect( 'error' );
		}
		set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );
		self::notify( $data );
		$redirect( 'success' );
	}

	/**
	 * @param array $raw Unslashed POST data.
	 * @return array|WP_Error
	 */
	public static function sanitize_submission( $raw ) {
		$first   = isset( $raw['first_name'] ) ? sanitize_text_field( $raw['first_name'] ) : '';
		$email   = isset( $raw['email'] ) ? sanitize_email( $raw['email'] ) : '';
		$consent = ! empty( $raw['consent'] );
		if ( '' === $first || ! is_email( $email ) || ! $consent ) {
			return new WP_Error( 'invalid' );
		}
		$allowed   = BBN_Settings::interests();
		$interests = isset( $raw['interests'] ) && is_array( $raw['interests'] ) ? array_map( 'sanitize_text_field', $raw['interests'] ) : array();
		$interests = array_values( array_intersect( $interests, $allowed ) );
		$county    = isset( $raw['county'] ) ? sanitize_text_field( $raw['county'] ) : '';
		$county    = in_array( $county, self::counties(), true ) ? $county : '';
		$zip       = isset( $raw['zip'] ) ? preg_replace( '/\D/', '', (string) $raw['zip'] ) : '';

		return array(
			'first_name'  => mb_substr( $first, 0, 100 ),
			'last_name'   => isset( $raw['last_name'] ) ? mb_substr( sanitize_text_field( $raw['last_name'] ), 0, 100 ) : '',
			'email'       => strtolower( $email ),
			'zip'         => substr( $zip, 0, 5 ),
			'county'      => $county,
			'phone'       => isset( $raw['phone'] ) ? mb_substr( sanitize_text_field( $raw['phone'] ), 0, 30 ) : '',
			'interests'   => implode( ', ', $interests ),
			'consent'     => 1,
			'source_page' => isset( $raw['bbn_source'] ) ? absint( $raw['bbn_source'] ) : 0,
		);
	}

	/** Insert, or update the existing row when the email is already signed up. */
	public static function upsert( $data ) {
		global $wpdb;
		$table = self::table();
		$now   = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", $data['email'] ), ARRAY_A );
		if ( $existing ) {
			$id = $existing['id'];
			// A repeat sign-up fills in and adds; it never blanks what we had.
			foreach ( array( 'first_name', 'last_name', 'zip', 'county', 'phone' ) as $f ) {
				if ( '' === $data[ $f ] ) {
					$data[ $f ] = $existing[ $f ];
				}
			}
			$merged            = array_filter( array_map( 'trim', explode( ',', $existing['interests'] . ',' . $data['interests'] ) ) );
			$data['interests'] = implode( ', ', array_unique( $merged ) );
			if ( ! empty( $existing['source_page'] ) ) {
				$data['source_page'] = (int) $existing['source_page'];
			}
			$data['updated_at'] = $now;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return false !== $wpdb->update( $table, $data, array( 'id' => (int) $id ) );
		}
		$data['created_at'] = $now;
		$data['updated_at'] = $now;
		$data['status']     = 'new';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->insert( $table, $data );
	}

	private static function notify( $data ) {
		$to = BBN_Settings::get( 'signup_notify' );
		if ( ! $to ) {
			return;
		}
		$name = trim( $data['first_name'] . ' ' . $data['last_name'] );
		/* translators: %s: person's name */
		$subject = sprintf( __( 'New sign-up: %s', 'bbn-site' ), $name );
		$lines   = array(
			__( 'Name', 'bbn-site' ) . ': ' . $name,
			__( 'Email', 'bbn-site' ) . ': ' . $data['email'],
			__( 'ZIP', 'bbn-site' ) . ': ' . $data['zip'],
			__( 'County', 'bbn-site' ) . ': ' . $data['county'],
			__( 'Interests', 'bbn-site' ) . ': ' . $data['interests'],
			'',
			admin_url( 'admin.php?page=bbn-signups' ),
		);
		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	private static function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	/* ------------------------------------------------------------------ */
	/* Admin                                                               */
	/* ------------------------------------------------------------------ */

	public static function statuses() {
		return array(
			'new'       => __( 'New', 'bbn-site' ),
			'contacted' => __( 'Contacted', 'bbn-site' ),
			'active'    => __( 'Active volunteer', 'bbn-site' ),
		);
	}

	public static function count( $status = '' ) {
		global $wpdb;
		$table = self::table();
		if ( $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", $status ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * @return array{rows: array, total: int}
	 */
	public static function query( $args ) {
		global $wpdb;
		$table  = self::table();
		$where  = array( '1=1' );
		$params = array();
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(first_name LIKE %s OR last_name LIKE %s OR email LIKE %s OR zip LIKE %s OR county LIKE %s)';
			$params   = array_merge( $params, array( $like, $like, $like, $like, $like ) );
		}
		if ( ! empty( $args['status'] ) && isset( self::statuses()[ $args['status'] ] ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		$where_sql = implode( ' AND ', $where );
		$per_page  = isset( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : 20;
		$offset    = isset( $args['page'] ) ? max( 0, ( (int) $args['page'] - 1 ) * $per_page ) : 0;

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$rows_sql  = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d";

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $params, array( $per_page, $offset ) ) ), ARRAY_A );
		// phpcs:enable
		return array( 'rows' => $rows ? $rows : array(), 'total' => $total );
	}

	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$msg    = isset( $_GET['bbn_msg'] ) ? sanitize_key( $_GET['bbn_msg'] ) : '';
		// phpcs:enable
		$per_page = 25;
		$result   = self::query( array( 'search' => $search, 'status' => $status, 'page' => $paged, 'per_page' => $per_page ) );
		$pages    = max( 1, (int) ceil( $result['total'] / $per_page ) );
		$base     = admin_url( 'admin.php?page=bbn-signups' );
		?>
		<div class="wrap bbn-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Sign-ups', 'bbn-site' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bbn_export_signups&status=' . rawurlencode( $status ) . '&s=' . rawurlencode( $search ) ), 'bbn_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'bbn-site' ); ?></a>
			<hr class="wp-header-end">
			<?php if ( 'updated' === $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Sign-ups updated.', 'bbn-site' ); ?></p></div>
			<?php elseif ( 'deleted' === $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Sign-ups deleted.', 'bbn-site' ); ?></p></div>
			<?php endif; ?>

			<ul class="subsubsub">
				<li><a href="<?php echo esc_url( $base ); ?>" class="<?php echo '' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'bbn-site' ); ?> <span class="count">(<?php echo (int) self::count(); ?>)</span></a></li>
				<?php foreach ( self::statuses() as $key => $label ) : ?>
					<li> | <a href="<?php echo esc_url( add_query_arg( 'status', $key, $base ) ); ?>" class="<?php echo $status === $key ? 'current' : ''; ?>"><?php echo esc_html( $label ); ?> <span class="count">(<?php echo (int) self::count( $key ); ?>)</span></a></li>
				<?php endforeach; ?>
			</ul>

			<form method="get" class="search-form">
				<input type="hidden" name="page" value="bbn-signups">
				<?php if ( $status ) : ?><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>"><?php endif; ?>
				<p class="search-box">
					<label class="screen-reader-text" for="bbn-signup-search"><?php esc_html_e( 'Search sign-ups', 'bbn-site' ); ?></label>
					<input type="search" id="bbn-signup-search" name="s" value="<?php echo esc_attr( $search ); ?>">
					<button class="button"><?php esc_html_e( 'Search', 'bbn-site' ); ?></button>
				</p>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bbn_signup_action">
				<?php wp_nonce_field( 'bbn_signup_action' ); ?>
				<div class="tablenav top">
					<div class="alignleft actions">
						<label class="screen-reader-text" for="bbn-bulk"><?php esc_html_e( 'Bulk action', 'bbn-site' ); ?></label>
						<select name="bulk" id="bbn-bulk">
							<option value=""><?php esc_html_e( 'Bulk actions', 'bbn-site' ); ?></option>
							<?php foreach ( self::statuses() as $key => $label ) : ?>
								<?php /* translators: %s: status name */ ?>
								<option value="status_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( sprintf( __( 'Mark as %s', 'bbn-site' ), $label ) ); ?></option>
							<?php endforeach; ?>
							<option value="delete"><?php esc_html_e( 'Delete permanently', 'bbn-site' ); ?></option>
						</select>
						<button class="button action"><?php esc_html_e( 'Apply', 'bbn-site' ); ?></button>
					</div>
					<div class="tablenav-pages">
						<?php
						/* translators: %s: number of sign-ups */
						echo esc_html( sprintf( _n( '%s item', '%s items', $result['total'], 'bbn-site' ), number_format_i18n( $result['total'] ) ) );
						if ( $pages > 1 ) {
							echo ' ' . wp_kses_post(
								paginate_links(
									array(
										'base'    => add_query_arg( 'paged', '%#%' ),
										'format'  => '',
										'current' => $paged,
										'total'   => $pages,
									)
								)
							);
						}
						?>
					</div>
				</div>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column"><input type="checkbox" class="bbn-check-all" aria-label="<?php esc_attr_e( 'Select all', 'bbn-site' ); ?>"></td>
							<th><?php esc_html_e( 'Name', 'bbn-site' ); ?></th>
							<th><?php esc_html_e( 'Email', 'bbn-site' ); ?></th>
							<th><?php esc_html_e( 'ZIP / County', 'bbn-site' ); ?></th>
							<th><?php esc_html_e( 'Interests', 'bbn-site' ); ?></th>
							<th><?php esc_html_e( 'Status', 'bbn-site' ); ?></th>
							<th><?php esc_html_e( 'Signed up', 'bbn-site' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php if ( ! $result['rows'] ) : ?>
						<tr><td colspan="7"><?php echo $search || $status ? esc_html__( 'No sign-ups match this filter.', 'bbn-site' ) : esc_html__( 'No sign-ups yet. Add the [bbn_signup_form] shortcode to a page to start collecting them.', 'bbn-site' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $result['rows'] as $row ) : ?>
						<tr>
							<th scope="row" class="check-column"><input type="checkbox" name="ids[]" value="<?php echo (int) $row['id']; ?>"></th>
							<td><?php echo esc_html( trim( $row['first_name'] . ' ' . $row['last_name'] ) ); ?><?php echo $row['phone'] ? '<br><span class="description">' . esc_html( $row['phone'] ) . '</span>' : ''; ?></td>
							<td><a href="mailto:<?php echo esc_attr( $row['email'] ); ?>"><?php echo esc_html( $row['email'] ); ?></a></td>
							<td><?php echo esc_html( trim( $row['zip'] . ( $row['county'] ? ' · ' . $row['county'] : '' ) ) ); ?></td>
							<td><?php echo esc_html( $row['interests'] ); ?></td>
							<td><?php $st = self::statuses(); echo esc_html( isset( $st[ $row['status'] ] ) ? $st[ $row['status'] ] : $row['status'] ); ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $row['created_at'] . ' UTC' ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</form>
		</div>
		<?php
	}

	public static function handle_admin_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'bbn-site' ), 403 );
		}
		check_admin_referer( 'bbn_signup_action' );
		global $wpdb;
		$table = self::table();
		$ids   = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) $_POST['ids'] ) ) : array();
		$bulk  = isset( $_POST['bulk'] ) ? sanitize_key( $_POST['bulk'] ) : '';
		$msg   = '';
		if ( $ids && $bulk ) {
			$in = implode( ',', $ids ); // Integers only (absint above).
			if ( 'delete' === $bulk ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" );
				$msg = 'deleted';
			} elseif ( 0 === strpos( $bulk, 'status_' ) ) {
				$new = substr( $bulk, 7 );
				if ( isset( self::statuses()[ $new ] ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = %s, updated_at = %s WHERE id IN ({$in})", $new, current_time( 'mysql', true ) ) );
					$msg = 'updated';
				}
			}
		}
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=bbn-signups' );
		wp_safe_redirect( add_query_arg( 'bbn_msg', $msg, remove_query_arg( 'bbn_msg', $back ) ) );
		exit;
	}

	public static function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'bbn-site' ), 403 );
		}
		check_admin_referer( 'bbn_export' );
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$result = self::query( array( 'search' => $search, 'status' => $status, 'page' => 1, 'per_page' => 100000 ) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=bbn-signups-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel reads accents correctly.
		fputcsv( $out, array( 'First name', 'Last name', 'Email', 'ZIP', 'County', 'Phone', 'Interests', 'Status', 'Signed up (UTC)', 'Updated (UTC)' ) );
		foreach ( $result['rows'] as $r ) {
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'csv_safe' ),
					array( $r['first_name'], $r['last_name'], $r['email'], $r['zip'], $r['county'], $r['phone'], $r['interests'], $r['status'], $r['created_at'], $r['updated_at'] )
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/** Stop spreadsheet formula injection from user-entered values. */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/* ------------------------------------------------------------------ */
	/* Privacy tools (Tools → Export / Erase Personal Data)                */
	/* ------------------------------------------------------------------ */

	public static function register_exporter( $exporters ) {
		$exporters['bbn-signups'] = array(
			'exporter_friendly_name' => __( 'Better Ballots sign-ups', 'bbn-site' ),
			'callback'               => array( __CLASS__, 'privacy_export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['bbn-signups'] = array(
			'eraser_friendly_name' => __( 'Better Ballots sign-ups', 'bbn-site' ),
			'callback'             => array( __CLASS__, 'privacy_erase' ),
		);
		return $erasers;
	}

	public static function privacy_export( $email ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", strtolower( $email ) ), ARRAY_A );
		$data = array();
		if ( $row ) {
			$fields = array( 'first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'zip' => 'ZIP', 'county' => 'County', 'phone' => 'Phone', 'interests' => 'Interests', 'created_at' => 'Signed up (UTC)' );
			$item   = array();
			foreach ( $fields as $k => $label ) {
				$item[] = array( 'name' => $label, 'value' => $row[ $k ] );
			}
			$data[] = array(
				'group_id'    => 'bbn-signups',
				'group_label' => __( 'Better Ballots sign-ups', 'bbn-site' ),
				'item_id'     => 'bbn-signup-' . $row['id'],
				'data'        => $item,
			);
		}
		return array( 'data' => $data, 'done' => true );
	}

	public static function privacy_erase( $email ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$deleted = (int) $wpdb->delete( $table, array( 'email' => strtolower( $email ) ) );
		return array(
			'items_removed'  => $deleted > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	public static function privacy_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p>' . __( 'When you sign up through our “Join the Movement” form, we store your name, email address, and any ZIP code, county, phone number and interests you choose to give us. We use this only to contact you about Better Ballots Nebraska’s work. We do not sell or share it. You can ask us to send you a copy of your information or to delete it at any time.', 'bbn-site' ) . '</p>';
		wp_add_privacy_policy_content( 'Better Ballots Nebraska Site', wp_kses_post( $text ) );
	}
}
