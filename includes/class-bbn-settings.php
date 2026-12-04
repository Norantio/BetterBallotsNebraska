<?php
/**
 * Plugin settings: organization info, official voter links, sign-up options,
 * appearance and site cleanup. Stored in one option, `bbn_settings`.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Settings {

	const OPTION = 'bbn_settings';

	/** @var array|null */
	private static $cache = null;

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Official voter links. Keys are stable; labels and URLs are editable.
	 * Sources: Nebraska Secretary of State, Nebraska DMV, Nebraska Legislature.
	 */
	public static function default_links() {
		return array(
			'register_online' => array(
				'label' => __( 'Register to vote online', 'bbn-site' ),
				'url'   => 'https://www.nebraska.gov/apps-sos-voter-registration/',
				'note'  => __( 'Needs a Nebraska driver’s license or state ID.', 'bbn-site' ),
			),
			'register_paper'  => array(
				'label' => __( 'Paper registration form (PDF)', 'bbn-site' ),
				'url'   => 'https://sos.nebraska.gov/sites/sos.nebraska.gov/files/doc/elections/vr-fillable.pdf',
				'note'  => __( 'Print, sign and mail to your county election office.', 'bbn-site' ),
			),
			'voter_lookup'    => array(
				'label' => __( 'Check your registration and polling place', 'bbn-site' ),
				'url'   => 'https://www.votercheck.necvr.ne.gov/voterview',
				'note'  => __( 'Also shows your sample ballot and mail-ballot status.', 'bbn-site' ),
			),
			'voter_id'        => array(
				'label' => __( 'Voter ID rules', 'bbn-site' ),
				'url'   => 'https://sos.nebraska.gov/voter-id',
				'note'  => __( 'Photo ID is required to vote in Nebraska.', 'bbn-site' ),
			),
			'state_id'        => array(
				'label' => __( 'Get a free state ID for voting', 'bbn-site' ),
				'url'   => 'https://dmv.nebraska.gov/dl/state-identification-card',
				'note'  => __( 'Free from the Nebraska DMV when used for voting.', 'bbn-site' ),
			),
			'early_voting'    => array(
				'label' => __( 'Vote early or by mail', 'bbn-site' ),
				'url'   => 'https://sos.nebraska.gov/elections/early-voting',
				'note'  => __( 'Any registered voter can vote early. No excuse needed.', 'bbn-site' ),
			),
			'county_offices'  => array(
				'label' => __( 'Find your county election office', 'bbn-site' ),
				'url'   => 'https://sos.nebraska.gov/elections/election-officials-contact-information',
				'note'  => '',
			),
			'rights_restored' => array(
				'label' => __( 'Voting after a felony conviction', 'bbn-site' ),
				'url'   => 'https://sos.nebraska.gov/elections/felon-voting-rights',
				'note'  => __( 'Rights are restored once a sentence is complete.', 'bbn-site' ),
			),
			'voter_info'      => array(
				'label' => __( 'General voter information', 'bbn-site' ),
				'url'   => 'https://sos.nebraska.gov/elections/general-voter-information',
				'note'  => '',
			),
			'find_senator'    => array(
				'label' => __( 'Find your state senator', 'bbn-site' ),
				'url'   => 'https://nebraskalegislature.gov/senators/senator_find.php',
				'note'  => '',
			),
		);
	}

	public static function defaults() {
		return array(
			// Organization.
			'org_name'           => 'Better Ballots Nebraska',
			'tagline'            => 'Better choices, better candidates, better ideas',
			'org_blurb'          => 'Better Ballots Nebraska is a nonpartisan, volunteer-run group of Nebraska voters working for election reform.',
			'contact_email'      => '',
			'facebook_url'       => '',
			'instagram_url'      => '',
			'x_url'              => '',
			'youtube_url'        => '',
			'join_page_id'       => 0,
			// Voter links.
			'links'              => self::default_links(),
			// Sign-ups.
			'signup_notify'      => '',
			'signup_heading'     => 'Join the Movement',
			'signup_intro'       => 'Get updates on election reform in Nebraska and ways to help.',
			'signup_success'     => 'Thanks for signing up! We’ll be in touch.',
			'signup_interests'   => "Volunteer\nContact my state senator\nHost or attend an event\nElection reminders\nDonate",
			'signup_show_phone'  => 0,
			'signup_show_county' => 1,
			'signup_consent'     => 'I agree to receive emails from Better Ballots Nebraska. I can unsubscribe at any time.',
			// Layout and appearance.
			'layout_scope'       => 'site',
			'theme_switch'       => 1,
			'footer_note'        => 'Paid for by Better Ballots Nebraska.',
			'color_navy'         => '#002a86',
			'color_red'          => '#e41c38',
			'color_sky'          => '#04abec',
			'global_styles'      => 1,
			// Cleanup and quality.
			'disable_comments'   => 1,
			'hide_template_bits' => 1,
			'clean_links'        => 1,
			'meta_tags'          => 1,
			'show_reviewed'      => 1,
			'review_days'        => 180,
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved = get_option( self::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();
			$merged = array_merge( self::defaults(), $saved );
			// Make sure new default links appear even if older settings were saved.
			$merged['links'] = array_merge( self::default_links(), is_array( $merged['links'] ) ? $merged['links'] : array() );
			self::$cache = $merged;
		}
		return self::$cache;
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function link( $key ) {
		$links = self::get( 'links' );
		return isset( $links[ $key ] ) ? $links[ $key ] : null;
	}

	public static function join_url() {
		$id = absint( self::get( 'join_page_id' ) );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return get_permalink( $id );
		}
		return '';
	}

	public static function register() {
		register_setting(
			'bbn_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Settings are saved one tab at a time, so merge the submitted tab over the
	 * stored values instead of replacing everything.
	 */
	public static function sanitize( $input ) {
		$current = self::all();
		$input   = is_array( $input ) ? $input : array();
		$out     = $current;

		$text_fields = array( 'org_name', 'tagline', 'signup_heading', 'signup_success', 'footer_note' );
		foreach ( $text_fields as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$out[ $f ] = sanitize_text_field( wp_unslash( $input[ $f ] ) );
			}
		}
		$area_fields = array( 'org_blurb', 'signup_intro', 'signup_interests', 'signup_consent' );
		foreach ( $area_fields as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$out[ $f ] = sanitize_textarea_field( wp_unslash( $input[ $f ] ) );
			}
		}
		foreach ( array( 'contact_email', 'signup_notify' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$out[ $f ] = sanitize_email( wp_unslash( $input[ $f ] ) );
			}
		}
		foreach ( array( 'facebook_url', 'instagram_url', 'x_url', 'youtube_url' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$out[ $f ] = esc_url_raw( wp_unslash( $input[ $f ] ) );
			}
		}
		foreach ( array( 'color_navy', 'color_red', 'color_sky' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$color     = sanitize_hex_color( wp_unslash( $input[ $f ] ) );
				$out[ $f ] = $color ? $color : self::defaults()[ $f ];
			}
		}
		if ( isset( $input['layout_scope'] ) ) {
			$scope               = sanitize_key( $input['layout_scope'] );
			$out['layout_scope'] = in_array( $scope, array( 'site', 'home', 'off' ), true ) ? $scope : 'site';
		}
		foreach ( array( 'join_page_id', 'review_days' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$out[ $f ] = absint( $input[ $f ] );
			}
		}
		if ( isset( $input['review_days'] ) && $out['review_days'] < 30 ) {
			$out['review_days'] = 30;
		}

		// Checkboxes: only touch the ones belonging to the tab that was submitted.
		$tab_checkboxes = array(
			'signups'    => array( 'signup_show_phone', 'signup_show_county' ),
			'appearance' => array( 'global_styles', 'theme_switch' ),
			'cleanup'    => array( 'disable_comments', 'hide_template_bits', 'clean_links', 'meta_tags', 'show_reviewed' ),
		);
		$tab = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		if ( isset( $tab_checkboxes[ $tab ] ) ) {
			foreach ( $tab_checkboxes[ $tab ] as $f ) {
				$out[ $f ] = empty( $input[ $f ] ) ? 0 : 1;
			}
		}

		if ( isset( $input['links'] ) && is_array( $input['links'] ) ) {
			$links = array();
			foreach ( self::default_links() as $key => $default ) {
				$row           = isset( $input['links'][ $key ] ) ? (array) $input['links'][ $key ] : array();
				$links[ $key ] = array(
					'label' => isset( $row['label'] ) ? sanitize_text_field( wp_unslash( $row['label'] ) ) : $default['label'],
					'url'   => isset( $row['url'] ) ? esc_url_raw( wp_unslash( $row['url'] ) ) : $default['url'],
					'note'  => isset( $row['note'] ) ? sanitize_text_field( wp_unslash( $row['note'] ) ) : $default['note'],
				);
			}
			$out['links'] = $links;
		}

		unset( $out['_tab'] );
		self::$cache = null;
		return $out;
	}

	/** Interests list as an array of trimmed, non-empty lines. */
	public static function interests() {
		$lines = preg_split( '/\r\n|\r|\n/', (string) self::get( 'signup_interests' ) );
		return array_values( array_filter( array_map( 'trim', $lines ) ) );
	}
}
