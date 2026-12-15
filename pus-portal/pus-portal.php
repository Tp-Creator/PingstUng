<?php
/**
 * Plugin Name:       Pingst Ung Stockholm – Ansökningsportal
 * Description:       Inloggad portal där föreningar ansöker om bidrag, följer status, kompletterar och arkiverar.
 * Version:           0.4.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Pingst Ung Stockholm
 * Text Domain:       pus-portal
 * License:           GPL-2.0-or-later
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

define( 'PUS_VERSION', '0.4.0' );
define( 'PUS_DB_VERSION', '2' );
define( 'PUS_FILE', __FILE__ );
define( 'PUS_DIR', plugin_dir_path( __FILE__ ) );
define( 'PUS_URL', plugin_dir_url( __FILE__ ) );

require_once PUS_DIR . 'includes/class-pus-statuses.php';
require_once PUS_DIR . 'includes/class-pus-icons.php';
require_once PUS_DIR . 'includes/class-pus-install.php';
require_once PUS_DIR . 'includes/class-pus-data.php';
require_once PUS_DIR . 'includes/class-pus-types.php';
require_once PUS_DIR . 'includes/class-pus-files.php';
require_once PUS_DIR . 'includes/class-pus-mail.php';
require_once PUS_DIR . 'includes/class-pus-auth.php';
require_once PUS_DIR . 'includes/class-pus-portal.php';
require_once PUS_DIR . 'includes/class-pus-board.php';
require_once PUS_DIR . 'includes/class-pus-forminator.php';
require_once PUS_DIR . 'includes/class-pus-admin.php';
require_once PUS_DIR . 'includes/class-pus-demo.php';

register_activation_hook( __FILE__, array( 'PUS_Install', 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		PUS_Install::maybe_upgrade();
		PUS_Types::init();
		PUS_Files::init();
		PUS_Auth::init();
		PUS_Portal::init();
		PUS_Board::init();
		PUS_Forminator::init();
		PUS_Demo::init();
		if ( is_admin() ) {
			PUS_Admin::init();
		}
	}
);
