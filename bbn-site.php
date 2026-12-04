<?php
/**
 * Plugin Name:       Better Ballots Nebraska Site
 * Plugin URI:        https://betterballotsnebraska.org/
 * Description:       The Better Ballots Nebraska website: its design, homepage, voter guide, current initiatives, news, election dates and sign-ups, all edited from one Better Ballots menu.
 * Version:           2.0.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Better Ballots Nebraska
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bbn-site
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

define( 'BBN_VERSION', '2.0.1' );
define( 'BBN_DB_VERSION', '1' );
define( 'BBN_FILE', __FILE__ );
define( 'BBN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BBN_URL', plugin_dir_url( __FILE__ ) );

require_once BBN_DIR . 'includes/class-bbn-settings.php';
require_once BBN_DIR . 'includes/class-bbn-content-types.php';
require_once BBN_DIR . 'includes/class-bbn-home.php';
require_once BBN_DIR . 'includes/class-bbn-layout.php';
require_once BBN_DIR . 'includes/class-bbn-signups.php';
require_once BBN_DIR . 'includes/class-bbn-shortcodes.php';
require_once BBN_DIR . 'includes/class-bbn-frontend.php';
require_once BBN_DIR . 'includes/class-bbn-admin.php';
require_once BBN_DIR . 'includes/class-bbn-install.php';

register_activation_hook( __FILE__, array( 'BBN_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BBN_Install', 'deactivate' ) );

// Boot on `init` (priority 0) so translations are available when settings
// defaults are built; everything below hooks `init` at a later priority or later actions.
add_action(
	'init',
	static function () {
		BBN_Install::maybe_upgrade();
		BBN_Settings::init();
		BBN_Content_Types::init();
		BBN_Home::init();
		BBN_Layout::init();
		BBN_Signups::init();
		BBN_Shortcodes::init();
		BBN_Frontend::init();
		if ( is_admin() ) {
			BBN_Admin::init();
		}
	},
	0
);
