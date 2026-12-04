<?php
/**
 * Activation, database upgrades, and optional starter content.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

class BBN_Install {

	public static function activate() {
		BBN_Signups::create_table();
		update_option( 'bbn_db_version', BBN_DB_VERSION );
		if ( false === get_option( BBN_Settings::OPTION ) ) {
			$defaults                  = BBN_Settings::defaults();
			$defaults['signup_notify'] = get_option( 'admin_email' );
			add_option( BBN_Settings::OPTION, $defaults );
		}
		// Make sure post types exist before rewrite rules are rebuilt.
		BBN_Content_Types::register();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public static function maybe_upgrade() {
		if ( get_option( 'bbn_db_version' ) !== BBN_DB_VERSION ) {
			BBN_Signups::create_table();
			update_option( 'bbn_db_version', BBN_DB_VERSION );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Starter content                                                     */
	/* ------------------------------------------------------------------ */

	/** Create a post once, keyed by a stable starter id stored in post meta. */
	private static function create_once( $starter_id, $postarr, $meta = array() ) {
		$existing = get_posts(
			array(
				'post_type'   => $postarr['post_type'],
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_bbn_starter_id', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $starter_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $existing ) {
			return (int) $existing[0];
		}
		$id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_bbn_starter_id', $starter_id );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		return $id;
	}

	private static function p( $text ) {
		return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->\n\n";
	}

	private static function h( $text ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->\n\n";
	}

	private static function sc( $code ) {
		return "<!-- wp:shortcode -->\n" . $code . "\n<!-- /wp:shortcode -->\n\n";
	}

	private static function ul( $items ) {
		$out = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";
		foreach ( $items as $i ) {
			$out .= "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->";
		}
		return $out . "</ul>\n<!-- /wp:list -->\n\n";
	}

	private static function source_line() {
		return self::p( '<em>Source: <a href="https://sos.nebraska.gov/elections">Nebraska Secretary of State</a>. Rules can change; confirm with your county election office.</em>' );
	}

	public static function starter_content() {
		self::starter_topics();
		self::starter_initiatives();
		self::starter_resources();
		self::starter_pages();
	}

	/** The three news topics, wired to the homepage's colored tags if none are chosen yet. */
	private static function starter_topics() {
		$topics = array(
			'cat_red'  => array( 'Initiative updates', 'News on the bills, petitions and local efforts we’re working on.' ),
			'cat_sky'  => array( 'Explainers', 'How ranked choice voting, open primaries and voting in Nebraska work.' ),
			'cat_navy' => array( 'In the news', 'Coverage, op-eds and interviews about our work.' ),
		);
		$home = get_option( BBN_Home::OPTION, array() );
		$home = is_array( $home ) ? $home : array();
		foreach ( $topics as $key => $t ) {
			$term = term_exists( $t[0], 'category' );
			if ( ! $term ) {
				$term = wp_insert_term( $t[0], 'category', array( 'description' => $t[1] ) );
			}
			if ( is_wp_error( $term ) ) {
				continue;
			}
			$id = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			if ( empty( $home['news'][ $key ] ) ) {
				$home['news'][ $key ] = $id;
			}
		}
		update_option( BBN_Home::OPTION, $home, false );
	}

	private static function starter_initiatives() {
		$items = array(
			array(
				'id'    => 'init-open-primaries',
				'title' => 'Open primaries',
				'text'  => 'More than a third of Nebraska voters are not registered with a party. Open primaries would let every voter help choose the candidates on the general-election ballot.',
				'order' => 10,
				'meta'  => array( '_bbn_status' => 'active' ),
			),
			array(
				'id'    => 'init-rcv',
				'title' => 'Ranked choice voting',
				'text'  => 'Voters rank candidates in order of preference. If your first choice can’t win, your vote counts for your next choice, so winners need broad support.',
				'order' => 20,
				'meta'  => array( '_bbn_status' => 'active' ),
			),
			array(
				'id'    => 'init-access',
				'title' => 'Voting access',
				'text'  => 'Keep early and mail voting strong, especially for rural voters who live far from polling places and election offices.',
				'order' => 30,
				'meta'  => array( '_bbn_status' => 'active' ),
			),
			array(
				'id'    => 'init-free-id',
				'title' => 'Free state ID for voting',
				'text'  => 'Nebraska now issues a state ID card free of charge when it is used for voting.',
				'order' => 40,
				'meta'  => array(
					'_bbn_status'        => 'won',
					'_bbn_status_note'   => 'Part of LB 514, signed June 1, 2023.',
					'_bbn_achieved_date' => '2023-06-01',
					'_bbn_learn_more_url' => 'https://dmv.nebraska.gov/dl/state-identification-card',
				),
			),
			array(
				'id'    => 'init-rights-restored',
				'title' => 'Voting rights restored after a sentence',
				'text'  => 'Nebraskans with a felony conviction can vote again as soon as they complete their sentence, with no two-year wait.',
				'order' => 50,
				'meta'  => array(
					'_bbn_status'         => 'won',
					'_bbn_status_note'    => 'LB 20 took effect July 18, 2024.',
					'_bbn_achieved_date'  => '2024-07-18',
					'_bbn_learn_more_url' => 'https://sos.nebraska.gov/elections/felon-voting-rights',
				),
			),
		);
		foreach ( $items as $i ) {
			self::create_once(
				$i['id'],
				array(
					'post_type'    => 'bbn_initiative',
					'post_status'  => 'publish',
					'post_title'   => $i['title'],
					'post_excerpt' => $i['text'],
					'menu_order'   => $i['order'],
				),
				$i['meta']
			);
		}
	}

	private static function starter_resources() {
		// The resources listed on the old Research and Resources page. Dates are
		// left blank on purpose so the dashboard asks someone to fill them in.
		$items = array(
			array( 'res-good-life', 'The Good Life (podcast)', 'https://spoti.fi/3neDMdI', 'podcast', 'Spotify', 'Erica Schauer and Wes Dodge talk about ways to improve the political system.' ),
			array( 'res-good-life-ep1', 'The Good Life, If You Can Keep It — first episode', 'https://open.spotify.com/episode/1myHR7aXZRV0UFFxamkBLI', 'podcast', 'Spotify', 'The first episode, on ranked choice voting.' ),
			array( 'res-midwest-misfits', 'Midwest Misfits Ep. 40: Rank the Vote Nebraska', 'https://midwestmisfits.com/ep-40-rank-the-vote-nebraska-erica-schauer-and-ben-mazur/', 'podcast', 'Midwest Misfits', 'Erica Schauer and Ben Mazur on ranked voting in Nebraska.' ),
			array( 'res-beckas-beat', 'Becka’s Beat: Rank choice voting', 'https://fox42kptm.com/features/beckas-beat/beckas-beat-rank-choice-voting-its-time-to-try-something-new', 'video', 'Fox 42 KPTM', 'A local TV segment explaining ranked choice voting.' ),
		);
		foreach ( $items as $n => $r ) {
			self::create_once(
				$r[0],
				array(
					'post_type'    => 'bbn_resource',
					'post_status'  => 'publish',
					'post_title'   => $r[1],
					'post_excerpt' => $r[5],
					'menu_order'   => ( $n + 1 ) * 10,
				),
				array(
					'_bbn_url'         => $r[2],
					'_bbn_type'        => $r[3],
					'_bbn_source_name' => $r[4],
				)
			);
		}
	}

	private static function starter_pages() {
		$guide = self::create_once(
			'page-voter-guide',
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => 'Voter Guide',
				'post_name'    => 'voter-guide',
				'post_excerpt' => '',
				'post_content' =>
					self::p( 'Everything you need to vote in Nebraska, in one place. All information comes from the Nebraska Secretary of State.' )
					. self::sc( '[bbn_voter_links keys="voter_lookup,register_online,voter_id,early_voting,county_offices"]' )
					. self::h( 'Coming up' )
					. self::sc( '[bbn_key_dates limit="5"]' )
					. self::source_line(),
			),
			array( '_bbn_description' => 'How to register, what ID to bring, and how to vote early or by mail in Nebraska, with key election dates.' )
		);

		$children = array(
			array(
				'page-register',
				'Register to Vote',
				'register-to-vote',
				self::p( 'Check whether you are already registered, and see your polling place, with the state’s voter lookup.' )
				. self::sc( '[bbn_voter_links keys="voter_lookup,register_online,register_paper,county_offices"]' )
				. self::h( 'Good to know' )
				. self::ul(
					array(
						'You can register online if you have a Nebraska driver’s license or state ID. Otherwise, use the paper form.',
						'If you move to a different Nebraska county, you need to register again in your new county.',
						'If you register by mail for the first time in Nebraska, include a copy of a photo ID or a document showing your name and address.',
					)
				)
				. self::h( 'Registration deadlines' )
				. self::sc( '[bbn_key_dates category="registration"]' )
				. self::source_line(),
				'How to check your registration and register to vote in Nebraska.',
			),
			array(
				'page-voter-id',
				'Voter ID',
				'voter-id',
				self::p( 'Nebraska requires a photo ID to vote. This started with the May 14, 2024 primary and applies to every election since.' )
				. self::h( 'Accepted IDs' )
				. self::p( 'Your ID must show your name and photo. <strong>It can be expired.</strong>' )
				. self::ul(
					array(
						'Nebraska driver’s license or state ID',
						'U.S. passport',
						'Military ID',
						'Tribal ID',
						'Nebraska college or university ID',
						'ID from a Nebraska city, county, school or other political subdivision',
						'Hospital, assisted-living or nursing home record with your name and photo',
					)
				)
				. self::h( 'No ID? Get one free' )
				. self::p( 'The Nebraska DMV issues a state ID free of charge when you need it for voting.' )
				. self::sc( '[bbn_voter_links keys="state_id,voter_id"]' )
				. self::h( 'Voting by mail' )
				. self::p( 'On your early-voting application, write your Nebraska driver’s license or state ID number, or include a photocopy of an accepted ID.' )
				. self::h( 'If you can’t show ID' )
				. self::p( 'At the polls you can vote a provisional ballot. If you have a reasonable impediment to getting a photo ID, you can fill out a reasonable impediment certification.' )
				. self::source_line(),
				'What photo ID you need to vote in Nebraska, and how to get a free state ID.',
			),
			array(
				'page-vote-early',
				'Vote Early or by Mail',
				'vote-early',
				self::p( 'Any registered Nebraska voter can vote early. You don’t need a reason.' )
				. self::h( 'By mail' )
				. self::ul(
					array(
						'Request a ballot with the early-voting application. It must be physically signed. You can mail it, fax it, or email a photo or scan to your county election office.',
						'Requests are accepted starting 120 days before an election.',
						'The deadline to request a mailed ballot is close of business on the second Friday before the election.',
						'Return your ballot by mail, at your county election office, or in an official drop box. It must arrive by 8 p.m. on Election Day.',
					)
				)
				. self::h( 'In person' )
				. self::p( 'Early voting in person happens at your county election office, starting about 30 days before the election.' )
				. self::sc( '[bbn_voter_links keys="early_voting,county_offices"]' )
				. self::h( 'Dates for the next election' )
				. self::sc( '[bbn_key_dates category="mail,early"]' )
				. self::source_line(),
				'How to request a mail ballot or vote early in person in Nebraska.',
			),
			array(
				'page-election-day',
				'Election Day',
				'election-day',
				self::ul(
					array(
						'Find your polling place and sample ballot with the state’s voter lookup.',
						'Bring an accepted photo ID. Without one, you can vote a provisional ballot.',
						'If you have an early ballot you haven’t mailed, drop it off at your county election office or an official drop box by 8 p.m.',
					)
				)
				. self::sc( '[bbn_voter_links keys="voter_lookup,voter_id,county_offices"]' )
				. self::sc( '[bbn_key_dates category="election"]' )
				. self::source_line(),
				'Find your polling place and know what to bring on Election Day in Nebraska.',
			),
			array(
				'page-rights-restored',
				'Voting After a Felony Conviction',
				'voting-rights-restored',
				self::p( 'If you were convicted of a felony in Nebraska or anywhere else, your right to vote comes back as soon as you finish your sentence, including any probation or parole. There is no longer a two-year wait (LB 20, in effect since July 18, 2024).' )
				. self::ul(
					array(
						'You need to submit a new voter registration application.',
						'A treason conviction is the exception: you must apply to have your civil rights restored first.',
						'Being charged with a felony, without a conviction, does not affect your right to vote.',
					)
				)
				. self::sc( '[bbn_voter_links keys="rights_restored,register_online,county_offices"]' )
				. self::source_line(),
				'When Nebraskans with a felony conviction can vote again, and how to re-register.',
			),
			array(
				'page-key-dates',
				'Key Dates',
				'key-dates',
				self::p( 'Upcoming deadlines and election dates for Nebraska voters.' )
				. self::sc( '[bbn_key_dates]' )
				. self::source_line(),
				'Upcoming Nebraska voter registration deadlines, early-voting dates and election days.',
			),
		);
		$order = 10;
		foreach ( $children as $c ) {
			self::create_once(
				$c[0],
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $c[1],
					'post_name'    => $c[2],
					'post_parent'  => $guide,
					'menu_order'   => $order,
					'post_content' => $c[3],
				),
				array( '_bbn_description' => $c[4] )
			);
			$order += 10;
		}

		$join = self::create_once(
			'page-join',
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => 'Join the Movement',
				'post_name'    => 'join',
				'post_content' =>
					self::p( 'Better Ballots Nebraska is run by volunteers. Sign up to hear about our work and ways to help.' )
					. self::sc( '[bbn_signup_form heading="none"]' )
					. self::h( 'Contact your state senator' )
					. self::p( 'Senators on the Government, Military and Veterans Affairs Committee handle election bills, but any senator can hear from you. A short, personal message works best.' )
					. self::sc( '[bbn_voter_links keys="find_senator" style="list"]' ),
			),
			array( '_bbn_description' => 'Sign up to support election reform in Nebraska and find out how to help.' )
		);
		if ( $join && ! BBN_Settings::get( 'join_page_id' ) ) {
			$all                 = get_option( BBN_Settings::OPTION, array() );
			$all                 = is_array( $all ) ? $all : array();
			$all['join_page_id'] = $join;
			update_option( BBN_Settings::OPTION, $all );
			BBN_Settings::flush_cache();
		}
	}
}
