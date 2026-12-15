<?php
/**
 * Front-end portal: pages (shortcodes), layout, access control and form handlers.
 *
 * @package PusPortal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Portal.
 */
class PUS_Portal {

	/**
	 * Pages that need a logged-in portal user.
	 *
	 * @var string[]
	 */
	const PROTECTED_PAGES = array( 'dashboard', 'new', 'application', 'archive', 'profile', 'association', 'board' );

	/**
	 * Pages shown with the centred sign-in layout.
	 *
	 * @var string[]
	 */
	const AUTH_PAGES = array( 'login', 'join' );

	/**
	 * True while the plugin's own page template renders (layout comes from the template).
	 *
	 * @var bool
	 */
	public static $in_template = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 1000 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'after_setup_theme', array( __CLASS__, 'register_menu' ) );

		$shortcodes = array(
			'pus_login'           => 'sc_login',
			'pus_dashboard'       => 'sc_dashboard',
			'pus_new_application' => 'sc_new_application',
			'pus_application'     => 'sc_application',
			'pus_archive'         => 'sc_archive',
			'pus_profile'         => 'sc_profile',
			'pus_association'     => 'sc_association',
			'pus_join_request'    => 'sc_join_request',
		);
		foreach ( $shortcodes as $tag => $method ) {
			add_shortcode( $tag, array( __CLASS__, $method ) );
		}

		$actions = array(
			'pus_submit_application' => 'handle_submit_application',
			'pus_supplement'         => 'handle_supplement',
			'pus_archive'            => 'handle_archive',
			'pus_profile'            => 'handle_profile',
			'pus_association'        => 'handle_association',
			'pus_add_member'         => 'handle_add_member',
			'pus_member_action'      => 'handle_member_action',
		);
		foreach ( $actions as $action => $method ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, $method ) );
			add_action( 'admin_post_nopriv_' . $action, array( __CLASS__, 'handle_logged_out' ) );
		}
		add_action( 'admin_post_pus_join_request', array( __CLASS__, 'handle_join_request' ) );
		add_action( 'admin_post_nopriv_pus_join_request', array( __CLASS__, 'handle_join_request' ) );
	}

	/* ------------------------------------------------------------------
	 * URLs and routing
	 * ------------------------------------------------------------------ */

	/**
	 * Page ID for a portal page key.
	 *
	 * @param string $key Page key.
	 * @return int
	 */
	public static function page_id( $key ) {
		$pages = get_option( 'pus_pages', array() );
		return isset( $pages[ $key ] ) ? (int) $pages[ $key ] : 0;
	}

	/**
	 * URL for a portal page.
	 *
	 * @param string $key  Page key.
	 * @param array  $args Query args.
	 * @return string
	 */
	public static function page_url( $key, array $args = array() ) {
		$id  = self::page_id( $key );
		$url = $id ? get_permalink( $id ) : home_url( '/' );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/**
	 * URL to an application's detail page.
	 *
	 * @param int $id Application ID.
	 * @return string
	 */
	public static function application_url( $id ) {
		return self::page_url( 'application', array( 'id' => (int) $id ) );
	}

	/**
	 * Redirect to a portal page and exit.
	 *
	 * @param string $key  Page key.
	 * @param array  $args Query args.
	 */
	public static function redirect( $key, array $args = array() ) {
		wp_safe_redirect( self::page_url( $key, $args ) );
		exit;
	}

	/**
	 * Key of the portal page currently viewed, or ''.
	 *
	 * @return string
	 */
	public static function current_key() {
		if ( ! is_page() ) {
			return '';
		}
		$id    = get_queried_object_id();
		$pages = get_option( 'pus_pages', array() );
		$key   = is_array( $pages ) ? array_search( $id, array_map( 'intval', $pages ), true ) : false;
		return false === $key ? '' : (string) $key;
	}

	/**
	 * App mode (default): portal pages use the plugin's own clean page template.
	 * Theme mode: pages render inside the theme (Divi) layout.
	 *
	 * @return bool
	 */
	public static function app_mode() {
		return 'theme' !== PUS_Mail::settings()['display_mode'];
	}

	/**
	 * Access control and no-cache for portal pages. Runs before output.
	 */
	public static function guard() {
		$key = self::current_key();
		if ( '' === $key ) {
			return;
		}

		// Portal pages must never be cached (one.com cache, plugins, proxies).
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( 'login' === $key && is_user_logged_in() && PUS_Auth::can_use_portal( wp_get_current_user() ) ) {
			self::redirect( 'dashboard' );
		}
		if ( in_array( $key, self::PROTECTED_PAGES, true ) && ! is_user_logged_in() ) {
			self::redirect( 'login' );
		}
		if ( 'board' === $key && ! current_user_can( 'pus_manage' ) ) {
			self::redirect( 'dashboard' );
		}
		// Board members without an association use the board view as their start page.
		if ( 'board' !== $key && in_array( $key, self::PROTECTED_PAGES, true ) && current_user_can( 'pus_manage' ) && ! PUS_Data::user_association_id( get_current_user_id() ) ) {
			wp_safe_redirect( PUS_Board::url() );
			exit;
		}
	}

	/**
	 * Use the plugin's page template in app mode.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public static function template( $template ) {
		if ( '' !== self::current_key() && self::app_mode() ) {
			return PUS_DIR . 'templates/app-page.php';
		}
		return $template;
	}

	/**
	 * Body classes.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( '' !== self::current_key() ) {
			$classes[] = 'pus-body';
			$classes[] = self::app_mode() ? 'pus-body--app' : 'pus-body--theme';
		}
		return $classes;
	}

	/**
	 * Assets on portal pages only. In app mode the theme's styles are removed so the
	 * portal looks the same whatever theme is active.
	 */
	public static function enqueue() {
		if ( '' === self::current_key() ) {
			return;
		}
		if ( self::app_mode() ) {
			global $wp_styles;
			foreach ( (array) $wp_styles->queue as $handle ) {
				$src = isset( $wp_styles->registered[ $handle ] ) ? (string) $wp_styles->registered[ $handle ]->src : '';
				if ( false !== strpos( $src, '/themes/' ) || false !== strpos( $src, '/et-cache/' ) || 0 === strpos( $handle, 'divi' ) || 0 === strpos( $handle, 'et-' ) || 'global-styles' === $handle ) {
					wp_dequeue_style( $handle );
				}
			}
		}
		wp_enqueue_style( 'pus-portal', PUS_URL . 'assets/css/portal.css', array(), PUS_VERSION );
		wp_enqueue_script( 'pus-portal', PUS_URL . 'assets/js/portal.js', array(), PUS_VERSION, true );
	}

	/* ------------------------------------------------------------------
	 * Context and rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Current user context.
	 *
	 * @return array{user:WP_User, association:object|null, is_admin:bool}|null
	 */
	public static function context() {
		if ( ! is_user_logged_in() ) {
			return null;
		}
		$user           = wp_get_current_user();
		$association_id = PUS_Data::user_association_id( $user->ID );
		return array(
			'user'        => $user,
			'association' => $association_id ? PUS_Data::get_association( $association_id ) : null,
			'is_admin'    => PUS_Data::is_assoc_admin( $user->ID ),
		);
	}

	/**
	 * Render a template to a string.
	 *
	 * @param string $name Template name (without .php).
	 * @param array  $args Variables available as $args in the template.
	 * @return string
	 */
	public static function render( $name, array $args = array() ) {
		$file = PUS_DIR . 'templates/' . $name . '.php';
		if ( ! file_exists( $file ) ) {
			return '';
		}
		ob_start();
		include $file;
		return (string) ob_get_clean();
	}

	/**
	 * Initials for an avatar, e.g. "Anna Andersson" → "AA".
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function initials( $name ) {
		$parts = preg_split( '/\s+/', trim( (string) $name ) );
		$out   = '';
		foreach ( array_slice( array_filter( (array) $parts ), 0, 2 ) as $part ) {
			$out .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
		}
		return '' === $out ? '?' : $out;
	}

	/**
	 * First name for greetings.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function first_name( $name ) {
		$parts = preg_split( '/\s+/', trim( (string) $name ) );
		return isset( $parts[0] ) ? $parts[0] : '';
	}

	/**
	 * Status badge markup.
	 *
	 * @param string $status Status key.
	 * @param string $size   '' or 'lg'.
	 * @return string
	 */
	public static function badge( $status, $size = '' ) {
		return sprintf(
			'<span class="pus-badge pus-badge--%1$s%2$s"><span class="pus-badge__dot" aria-hidden="true"></span>%3$s</span>',
			esc_attr( $status ),
			$size ? ' pus-badge--' . esc_attr( $size ) : '',
			esc_html( PUS_Statuses::label( $status ) )
		);
	}

	/**
	 * Filter group for a status (overview tabs).
	 *
	 * @param string $status Status key.
	 * @return string action|progress|decided
	 */
	public static function status_group( $status ) {
		if ( PUS_Statuses::SUPPLEMENT === $status ) {
			return 'action';
		}
		if ( in_array( $status, array( PUS_Statuses::SUBMITTED, PUS_Statuses::REVIEW ), true ) ) {
			return 'progress';
		}
		return 'decided';
	}

	/**
	 * Active navigation key for a page key.
	 *
	 * @param string $key Page key.
	 * @return string
	 */
	public static function nav_key( $key ) {
		if ( 'board' === $key ) {
			return PUS_Board::nav_key();
		}
		if ( 'application' === $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			$app = isset( $_GET['id'] ) ? PUS_Data::get_application( absint( $_GET['id'] ) ) : null;
			return ( $app && $app->archived ) ? 'archive' : 'dashboard';
		}
		return $key;
	}

	/**
	 * Wrap content in the full layout (app shell or sign-in layout).
	 *
	 * @param string $key         Page key.
	 * @param string $content     Inner HTML.
	 * @param bool   $site_header Add the site header (app mode, own page template).
	 * @return string
	 */
	public static function layout( $key, $content, $site_header = false ) {
		$ctx    = self::context();
		$header = $site_header ? self::render(
			'partials/site-header',
			array(
				'ctx' => $ctx,
				'key' => $key,
			)
		) : '';
		if ( in_array( $key, self::AUTH_PAGES, true ) || ! $ctx ) {
			return $header . self::render(
				'layout-auth',
				array(
					'content' => $content,
					'site'    => $site_header,
				)
			);
		}
		return $header . self::render(
			'layout-app',
			array(
				'content' => $content,
				'active'  => self::nav_key( $key ),
				'ctx'     => $ctx,
				'site'    => $site_header,
				'board'   => 'board' === $key && current_user_can( 'pus_manage' ),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Site header (app mode)
	 * ------------------------------------------------------------------ */

	/**
	 * Menu location for the site header, edited under Appearance → Menus.
	 */
	public static function register_menu() {
		register_nav_menus( array( 'pus_site_menu' => 'Portalens sidhuvud' ) );
	}

	/**
	 * Address of the main website (logo link and default menu).
	 *
	 * @return string
	 */
	public static function main_site_url() {
		$url = (string) PUS_Mail::settings()['main_site_url'];
		return '' !== $url ? trailingslashit( $url ) : home_url( '/' );
	}

	/**
	 * Site header menu: the menu assigned to "Portalens sidhuvud", or a default.
	 *
	 * @param string $class List class.
	 * @return string
	 */
	public static function site_menu( $class ) {
		$html = wp_nav_menu(
			array(
				'theme_location' => 'pus_site_menu',
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 2,
				'echo'           => false,
				'fallback_cb'    => array( __CLASS__, 'default_site_menu' ),
			)
		);
		return (string) $html;
	}

	/**
	 * Default menu, used until a menu is assigned to the location. Mirrors the main site.
	 *
	 * @param array $args wp_nav_menu() arguments.
	 * @return string
	 */
	public static function default_site_menu( $args ) {
		$items = array(
			array( 'Sök bidrag', self::page_url( 'new' ) ),
			array( 'Riktlinjer', self::main_site_url() . 'riktlinjer/' ),
		);
		$html  = '<ul class="' . esc_attr( $args['menu_class'] ) . '">';
		foreach ( $items as $item ) {
			$html .= '<li class="menu-item"><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
		}
		$html .= '</ul>';
		if ( ! empty( $args['echo'] ) ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			return '';
		}
		return $html;
	}

	/**
	 * Shortcode output: inner content only inside the plugin template, full layout inside a theme.
	 *
	 * @param string $key     Page key.
	 * @param string $content Inner HTML.
	 * @return string
	 */
	public static function shell( $key, $content ) {
		return self::$in_template ? $content : '<div class="pus-embedded">' . self::layout( $key, $content ) . '</div>';
	}

	/**
	 * Context for protected shortcodes, or sets $html to a message when the user has no association.
	 *
	 * @param string $key  Page key.
	 * @param string $html Output when null is returned.
	 * @return array|null
	 */
	private static function require_member( $key, &$html ) {
		$ctx = self::context();
		if ( ! $ctx ) {
			$html = self::shell( 'login', '<div class="pus-card pus-card--pad"><p>Du behöver <a href="' . esc_url( self::page_url( 'login' ) ) . '">logga in</a>.</p></div>' );
			return null;
		}
		if ( ! $ctx['association'] ) {
			$inner = '<div class="pus-empty">' . PUS_Icons::get( 'users', 'pus-empty__icon' ) . '<h2>Inget föreningskonto</h2><p>Ditt konto är inte kopplat till någon förening.</p>';
			if ( current_user_can( 'pus_manage' ) ) {
				$inner .= '<p><a class="pus-btn pus-btn--primary" href="' . esc_url( PUS_Board::url() ) . '">Till styrelsens vy</a></p>';
			}
			$inner .= '</div>';
			$html   = self::shell( $key, $inner );
			return null;
		}
		return $ctx;
	}

	/* ------------------------------------------------------------------
	 * Notices (flash messages)
	 * ------------------------------------------------------------------ */

	/**
	 * Fixed messages addressed by code in the URL.
	 *
	 * @return array<string, array{0:string, 1:string}> code => [type, text]
	 */
	private static function messages() {
		return array(
			'invalid_email'     => array( 'error', 'Ange en giltig mejladress.' ),
			'rate_limited'      => array( 'error', 'För många försök. Vänta en stund och försök igen.' ),
			'code_wrong'        => array( 'error', 'Koden stämmer inte. Kontrollera och försök igen.' ),
			'code_expired'      => array( 'error', 'Koden har gått ut eller använts för många gånger. Begär en ny kod.' ),
			'logged_out'        => array( 'success', 'Du är utloggad.' ),
			'submitted'         => array( 'success', 'Tack! Ansökan är inskickad. Du får ett mejl när något händer.' ),
			'supplemented'      => array( 'success', 'Kompletteringen är inskickad. Styrelsen går igenom den.' ),
			'archived'          => array( 'success', 'Ansökan är arkiverad.' ),
			'profile_saved'     => array( 'success', 'Profilen är sparad.' ),
			'association_saved' => array( 'success', 'Föreningens uppgifter är sparade.' ),
			'member_added'      => array( 'success', 'Medlemmen är tillagd och har fått ett mejl.' ),
			'member_updated'    => array( 'success', 'Medlemmen är uppdaterad.' ),
			'member_removed'    => array( 'success', 'Medlemmen är borttagen.' ),
			'join_sent'         => array( 'success', 'Tack! Förfrågan är skickad. Styrelsen hör av sig.' ),
			'not_allowed'       => array( 'error', 'Du har inte behörighet till det.' ),
		);
	}

	/**
	 * Store a one-time message for the current user.
	 *
	 * @param string $type    success|error.
	 * @param string $message Text.
	 */
	public static function flash( $type, $message ) {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}
		$list   = get_transient( 'pus_flash_' . $user_id );
		$list   = is_array( $list ) ? $list : array();
		$list[] = array( $type, $message );
		set_transient( 'pus_flash_' . $user_id, $list, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Render pending notices.
	 *
	 * @return string
	 */
	public static function notices() {
		$items = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$code = isset( $_GET['pus_msg'] ) ? sanitize_key( wp_unslash( $_GET['pus_msg'] ) ) : '';
		$map  = self::messages();
		if ( $code && isset( $map[ $code ] ) ) {
			$items[] = $map[ $code ];
		}
		$user_id = get_current_user_id();
		if ( $user_id ) {
			$flash = get_transient( 'pus_flash_' . $user_id );
			if ( is_array( $flash ) ) {
				$items = array_merge( $items, $flash );
				delete_transient( 'pus_flash_' . $user_id );
			}
		}
		$out = '';
		foreach ( $items as $item ) {
			$out .= sprintf(
				'<div class="pus-alert pus-alert--%1$s" role="%2$s">%3$s<span>%4$s</span></div>',
				esc_attr( $item[0] ),
				'error' === $item[0] ? 'alert' : 'status',
				PUS_Icons::get( 'error' === $item[0] ? 'alert' : 'check' ),
				esc_html( $item[1] )
			);
		}
		return $out ? '<div class="pus-alerts">' . $out . '</div>' : '';
	}

	/* ------------------------------------------------------------------
	 * Shortcodes
	 * ------------------------------------------------------------------ */

	/**
	 * [pus_login]
	 *
	 * @return string
	 */
	public static function sc_login() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$step  = isset( $_GET['step'] ) && 'code' === $_GET['step'] ? 'code' : 'email';
		$email = isset( $_GET['email'] ) ? sanitize_email( rawurldecode( wp_unslash( $_GET['email'] ) ) ) : '';
		// phpcs:enable
		$dev_code = '';
		if ( 'code' === $step && PUS_Auth::dev_mode() && $email ) {
			$dev_code = (string) get_transient( 'pus_dev_code_' . md5( strtolower( $email ) ) );
		}
		return self::shell(
			'login',
			self::render(
				'login',
				array(
					'step'     => $step,
					'email'    => $email,
					'dev_code' => $dev_code,
					'demo'     => PUS_Auth::dev_mode() ? PUS_Demo::accounts() : array(),
				)
			)
		);
	}

	/**
	 * [pus_dashboard]
	 *
	 * @return string
	 */
	public static function sc_dashboard() {
		$html = '';
		$ctx  = self::require_member( 'dashboard', $html );
		if ( ! $ctx ) {
			return $html;
		}
		return self::shell(
			'dashboard',
			self::render(
				'overview',
				array(
					'ctx'   => $ctx,
					'apps'  => PUS_Data::get_association_applications( $ctx['association']->id, false ),
					'stats' => PUS_Data::association_stats( $ctx['association']->id ),
				)
			)
		);
	}

	/**
	 * [pus_archive]
	 *
	 * @return string
	 */
	public static function sc_archive() {
		$html = '';
		$ctx  = self::require_member( 'archive', $html );
		if ( ! $ctx ) {
			return $html;
		}
		return self::shell(
			'archive',
			self::render(
				'archive',
				array(
					'ctx'  => $ctx,
					'apps' => PUS_Data::get_association_applications( $ctx['association']->id, true ),
				)
			)
		);
	}

	/**
	 * [pus_new_application]
	 *
	 * @return string
	 */
	public static function sc_new_application() {
		$html = '';
		$ctx  = self::require_member( 'new', $html );
		if ( ! $ctx ) {
			return $html;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$type = isset( $_GET['type'] ) ? PUS_Types::get( absint( $_GET['type'] ) ) : null;
		if ( $type && 'publish' !== $type->post_status ) {
			$type = null;
		}
		return self::shell(
			'new',
			self::render(
				'new-application',
				array(
					'ctx'   => $ctx,
					'type'  => $type,
					'types' => PUS_Types::get_active(),
					'old'   => self::old_input(),
				)
			)
		);
	}

	/**
	 * [pus_application]
	 *
	 * @return string
	 */
	public static function sc_application() {
		$html = '';
		$ctx  = self::require_member( 'application', $html );
		if ( ! $ctx ) {
			return $html;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$app = isset( $_GET['id'] ) ? PUS_Data::get_application( absint( $_GET['id'] ) ) : null;
		if ( ! $app || (int) $app->association_id !== (int) $ctx['association']->id ) {
			return self::shell(
				'application',
				'<div class="pus-empty">' . PUS_Icons::get( 'search', 'pus-empty__icon' ) . '<h2>Ansökan hittades inte</h2><p>Ansökan finns inte eller tillhör en annan förening.</p><p><a class="pus-btn pus-btn--secondary" href="' . esc_url( self::page_url( 'dashboard' ) ) . '">Till översikten</a></p></div>'
			);
		}
		return self::shell(
			'application',
			self::render(
				'application',
				array(
					'ctx'         => $ctx,
					'app'         => $app,
					'history'     => PUS_Data::get_history( $app->id ),
					'attachments' => PUS_Data::get_attachments( $app->id ),
				)
			)
		);
	}

	/**
	 * [pus_profile]
	 *
	 * @return string
	 */
	public static function sc_profile() {
		$html = '';
		$ctx  = self::require_member( 'profile', $html );
		if ( ! $ctx ) {
			return $html;
		}
		return self::shell( 'profile', self::render( 'profile', array( 'ctx' => $ctx ) ) );
	}

	/**
	 * [pus_association]
	 *
	 * @return string
	 */
	public static function sc_association() {
		$html = '';
		$ctx  = self::require_member( 'association', $html );
		if ( ! $ctx ) {
			return $html;
		}
		if ( ! $ctx['is_admin'] ) {
			return self::shell( 'association', '<div class="pus-empty">' . PUS_Icons::get( 'shield', 'pus-empty__icon' ) . '<h2>Bara för föreningens admin</h2><p>Det är föreningens admin som ändrar föreningens uppgifter och medlemmar.</p></div>' );
		}
		return self::shell(
			'association',
			self::render(
				'association',
				array(
					'ctx'     => $ctx,
					'members' => PUS_Data::get_members( $ctx['association']->id ),
				)
			)
		);
	}

	/**
	 * [pus_join_request]
	 *
	 * @return string
	 */
	public static function sc_join_request() {
		return self::shell( 'join', self::render( 'join-request', array( 'settings' => PUS_Mail::settings() ) ) );
	}

	/* ------------------------------------------------------------------
	 * Form handlers (admin-post.php)
	 * ------------------------------------------------------------------ */

	/**
	 * Any portal action without a session.
	 */
	public static function handle_logged_out() {
		self::redirect( 'login' );
	}

	/**
	 * Context for a handler or redirect away.
	 *
	 * @param bool $admin_only Require association admin.
	 * @return array
	 */
	private static function handler_context( $admin_only = false ) {
		$ctx = self::context();
		if ( ! $ctx || ! $ctx['association'] ) {
			self::redirect( 'login' );
		}
		if ( $admin_only && ! $ctx['is_admin'] ) {
			self::redirect( 'dashboard', array( 'pus_msg' => 'not_allowed' ) );
		}
		return $ctx;
	}

	/**
	 * Keep submitted values for re-display after a validation error.
	 *
	 * @param array $values Values.
	 */
	private static function remember_input( array $values ) {
		set_transient( 'pus_old_' . get_current_user_id(), $values, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * Previously submitted values (once).
	 *
	 * @return array
	 */
	private static function old_input() {
		$key = 'pus_old_' . get_current_user_id();
		$old = get_transient( $key );
		delete_transient( $key );
		return is_array( $old ) ? $old : array();
	}

	/**
	 * Text field from POST.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function post_text( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by callers.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Textarea from POST.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function post_textarea( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked by callers.
		return isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Snapshot of applicant and association details at submission.
	 *
	 * @param array $ctx Context.
	 * @return array
	 */
	public static function snapshot( array $ctx ) {
		return array(
			array(
				'label' => 'Förening',
				'value' => $ctx['association']->name,
			),
			array(
				'label' => 'Bankgiro/postgiro',
				'value' => $ctx['association']->bank_account,
			),
			array(
				'label' => 'Sökande',
				'value' => $ctx['user']->display_name,
			),
			array(
				'label' => 'E-post',
				'value' => $ctx['user']->user_email,
			),
			array(
				'label' => 'Telefon',
				'value' => (string) get_user_meta( $ctx['user']->ID, 'pus_phone', true ),
			),
		);
	}

	/**
	 * Built-in application form.
	 */
	public static function handle_submit_application() {
		check_admin_referer( 'pus_submit_application' );
		$ctx  = self::handler_context();
		$type = PUS_Types::get( absint( isset( $_POST['type_id'] ) ? $_POST['type_id'] : 0 ) );
		if ( ! $type || 'publish' !== $type->post_status ) {
			self::redirect( 'new' );
		}

		$values = array(
			'title'        => self::post_text( 'title' ),
			'period'       => self::post_text( 'period' ),
			'description'  => self::post_textarea( 'description' ),
			'total_cost'   => self::post_text( 'total_cost' ),
			'amount'       => self::post_text( 'amount' ),
			'other_grants' => self::post_textarea( 'other_grants' ),
		);
		$errors = array();
		if ( '' === $values['title'] ) {
			$errors[] = 'Ange ett namn på ansökan.';
		}
		if ( '' === $values['description'] ) {
			$errors[] = 'Beskriv vad ni söker bidrag för.';
		}
		if ( PUS_Data::parse_amount( $values['total_cost'] ) <= 0 ) {
			$errors[] = 'Ange total kostnad i kronor.';
		}
		if ( PUS_Data::parse_amount( $values['amount'] ) <= 0 ) {
			$errors[] = 'Ange sökt belopp i kronor.';
		}
		if ( empty( $_POST['confirm'] ) ) {
			$errors[] = 'Du behöver intyga att uppgifterna stämmer.';
		}
		if ( $errors ) {
			foreach ( $errors as $error ) {
				self::flash( 'error', $error );
			}
			self::remember_input( $values );
			self::redirect( 'new', array( 'type' => $type->ID ) );
		}

		$amount = PUS_Data::parse_amount( $values['amount'] );
		$fields = array(
			array(
				'label' => 'Namn på ansökan',
				'value' => $values['title'],
			),
			array(
				'label' => 'När',
				'value' => $values['period'],
			),
			array(
				'label' => 'Beskrivning',
				'value' => $values['description'],
			),
			array(
				'label' => 'Total kostnad',
				'value' => PUS_Data::format_amount( PUS_Data::parse_amount( $values['total_cost'] ) ),
			),
			array(
				'label' => 'Sökt belopp',
				'value' => PUS_Data::format_amount( $amount ),
			),
			array(
				'label' => 'Eventuellt annat bidrag',
				'value' => $values['other_grants'],
			),
			array(
				'label' => 'Intyg',
				'value' => 'Sökande har intygat att uppgifterna stämmer.',
			),
		);

		$app_id = PUS_Data::create_application(
			array(
				'association_id' => $ctx['association']->id,
				'type_id'        => $type->ID,
				'user_id'        => $ctx['user']->ID,
				'title'          => $values['title'],
				'amount'         => $amount,
				'data'           => array(
					'fields'   => $fields,
					'snapshot' => self::snapshot( $ctx ),
				),
				'source'         => 'builtin',
			)
		);

		$upload = PUS_Files::handle_uploads( 'files', $app_id, $ctx['user']->ID );
		foreach ( $upload['errors'] as $error ) {
			self::flash( 'error', $error . ' Du kan skicka filen som komplettering senare eller kontakta styrelsen.' );
		}

		$app = PUS_Data::get_application( $app_id );
		PUS_Mail::status_changed( $app, PUS_Statuses::SUBMITTED );
		PUS_Mail::board_notice( $app, 'new' );

		wp_safe_redirect( add_query_arg( 'pus_msg', 'submitted', self::application_url( $app_id ) ) );
		exit;
	}

	/**
	 * Supplement: message + files. Moves status back to "Väntar på review".
	 */
	public static function handle_supplement() {
		check_admin_referer( 'pus_supplement' );
		$ctx = self::handler_context();
		$app = PUS_Data::get_application( absint( isset( $_POST['application_id'] ) ? $_POST['application_id'] : 0 ) );
		if ( ! $app || (int) $app->association_id !== (int) $ctx['association']->id || $app->archived || PUS_Statuses::SUPPLEMENT !== $app->status ) {
			self::redirect( 'dashboard', array( 'pus_msg' => 'not_allowed' ) );
		}
		$message   = self::post_textarea( 'message' );
		$has_files = ! empty( $_FILES['files']['name'][0] );
		if ( '' === $message && ! $has_files ) {
			self::flash( 'error', 'Skriv ett meddelande eller bifoga en fil.' );
			wp_safe_redirect( self::application_url( $app->id ) );
			exit;
		}

		$history_id = PUS_Data::add_history( $app->id, $ctx['user']->ID, 'supplement', $app->status, $message );
		$upload     = PUS_Files::handle_uploads( 'files', $app->id, $ctx['user']->ID, $history_id );
		foreach ( $upload['errors'] as $error ) {
			self::flash( 'error', $error );
		}
		PUS_Data::set_status( $app->id, PUS_Statuses::REVIEW, '', 0 );

		$app = PUS_Data::get_application( $app->id );
		PUS_Mail::board_notice( $app, 'supplement' );

		wp_safe_redirect( add_query_arg( 'pus_msg', 'supplemented', self::application_url( $app->id ) ) );
		exit;
	}

	/**
	 * Archive (only Betald or Avslag).
	 */
	public static function handle_archive() {
		check_admin_referer( 'pus_archive' );
		$ctx = self::handler_context();
		$app = PUS_Data::get_application( absint( isset( $_POST['application_id'] ) ? $_POST['application_id'] : 0 ) );
		if ( ! $app || (int) $app->association_id !== (int) $ctx['association']->id || ! in_array( $app->status, PUS_Statuses::archivable(), true ) ) {
			self::redirect( 'dashboard', array( 'pus_msg' => 'not_allowed' ) );
		}
		PUS_Data::archive( $app->id, $ctx['user']->ID );
		self::redirect( 'archive', array( 'pus_msg' => 'archived' ) );
	}

	/**
	 * Save own profile.
	 */
	public static function handle_profile() {
		check_admin_referer( 'pus_profile' );
		$ctx  = self::handler_context();
		$name = self::post_text( 'name' );
		if ( '' === $name ) {
			self::flash( 'error', 'Namn får inte vara tomt.' );
			self::redirect( 'profile' );
		}
		wp_update_user(
			array(
				'ID'           => $ctx['user']->ID,
				'display_name' => $name,
				'first_name'   => $name,
			)
		);
		update_user_meta( $ctx['user']->ID, 'pus_phone', self::post_text( 'phone' ) );
		update_user_meta( $ctx['user']->ID, 'pus_role_title', self::post_text( 'role_title' ) );
		self::redirect( 'profile', array( 'pus_msg' => 'profile_saved' ) );
	}

	/**
	 * Save association name and bank account (admin only). Warning mail if bank account changes.
	 */
	public static function handle_association() {
		check_admin_referer( 'pus_association' );
		$ctx  = self::handler_context( true );
		$name = self::post_text( 'name' );
		$bank = self::post_text( 'bank_account' );
		if ( '' === $name ) {
			self::flash( 'error', 'Föreningens namn får inte vara tomt.' );
			self::redirect( 'association' );
		}
		if ( '' !== $bank && ! preg_match( '/^[0-9\s\-]{5,20}$/', $bank ) ) {
			self::flash( 'error', 'Bankgiro/postgiro får bara innehålla siffror, mellanslag och bindestreck.' );
			self::redirect( 'association' );
		}
		$changed = $bank !== $ctx['association']->bank_account;
		PUS_Data::update_association( $ctx['association']->id, $name, $bank );
		if ( $changed ) {
			PUS_Mail::bank_changed( $ctx['association']->id );
		}
		self::redirect( 'association', array( 'pus_msg' => 'association_saved' ) );
	}

	/**
	 * Add member (admin only).
	 */
	public static function handle_add_member() {
		check_admin_referer( 'pus_add_member' );
		$ctx    = self::handler_context( true );
		$result = PUS_Data::add_member(
			$ctx['association']->id,
			self::post_text( 'name' ),
			self::post_text( 'email' ),
			self::post_text( 'phone' ),
			! empty( $_POST['is_admin'] )
		);
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', $result->get_error_message() );
			self::redirect( 'association' );
		}
		PUS_Mail::new_member( $result );
		self::redirect( 'association', array( 'pus_msg' => 'member_added' ) );
	}

	/**
	 * Remove member or change admin flag (admin only).
	 */
	public static function handle_member_action() {
		check_admin_referer( 'pus_member_action' );
		$ctx     = self::handler_context( true );
		$user_id = absint( isset( $_POST['user_id'] ) ? $_POST['user_id'] : 0 );
		$do      = self::post_text( 'do' );
		if ( PUS_Data::user_association_id( $user_id ) !== (int) $ctx['association']->id ) {
			self::redirect( 'association', array( 'pus_msg' => 'not_allowed' ) );
		}
		if ( 'remove' === $do ) {
			$result = PUS_Data::remove_member( $user_id );
			$msg    = 'member_removed';
		} else {
			$result = PUS_Data::set_admin( $user_id, 'make_admin' === $do );
			$msg    = 'member_updated';
		}
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', $result->get_error_message() );
			self::redirect( 'association' );
		}
		if ( 'remove' === $do && $user_id === $ctx['user']->ID ) {
			wp_logout();
			self::redirect( 'login' );
		}
		self::redirect( 'association', array( 'pus_msg' => $msg ) );
	}

	/**
	 * Request from a new association (public form).
	 */
	public static function handle_join_request() {
		check_admin_referer( 'pus_join_request' );
		// Honeypot: bots fill hidden fields.
		if ( '' !== self::post_text( 'website' ) ) {
			self::redirect( 'join', array( 'pus_msg' => 'join_sent' ) );
		}
		$ip_key = 'pus_join_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$count  = (int) get_transient( $ip_key );
		if ( $count >= 5 ) {
			self::redirect( 'join', array( 'pus_msg' => 'rate_limited' ) );
		}
		$data = array(
			'name'         => self::post_text( 'name' ),
			'email'        => sanitize_email( self::post_text( 'email' ) ),
			'phone'        => self::post_text( 'phone' ),
			'congregation' => self::post_text( 'congregation' ),
			'message'      => self::post_textarea( 'message' ),
		);
		if ( '' === $data['name'] || ! is_email( $data['email'] ) || '' === $data['congregation'] ) {
			wp_safe_redirect( add_query_arg( 'pus_err', 'missing', self::page_url( 'join' ) ) );
			exit;
		}
		set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );
		PUS_Data::create_join_request( $data );
		PUS_Mail::join_request();
		self::redirect( 'join', array( 'pus_msg' => 'join_sent' ) );
	}
}
