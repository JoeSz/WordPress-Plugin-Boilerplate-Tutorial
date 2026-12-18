<?php
/**
 * GitHub access tokens for the updates from private repositories.
 *
 * @link       http://example.com
 * @since      20261210
 *
 * @package    Plugin_Name
 * @subpackage Plugin_Name/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * One token per plugin (repository), from wp-config.php or entered on the plugin list
 * ("pencil" in the plugin's row) or on "Settings > Exopite Updates"; stored encrypted.
 *
 * Order: EXOPITE_GITHUB_TOKENS['owner/repo' or 'plugin-folder'] in wp-config.php, then the saved
 * token of the repository, then EXOPITE_GITHUB_TOKEN (one token for all, wp-config.php).
 *
 * Every Exopite plugin brings a copy of this class under its own name. The shared parts (settings
 * page, save handler, notices, forms) are registered only once, by the first plugin that loads.
 *
 * Pattern: Shared registry (global "exopite_github_updaters"). Why: plugins with their own class
 * copies have to find each other for the common page, notice and forms.
 */
class Plugin_Name_GitHub_Token {

	const OPTION        = 'exopite_github_tokens';
	const STATUS_OPTION = 'exopite_github_update_status';
	const DISMISS_META  = 'exopite_github_notice_dismissed';
	const PAGE          = 'exopite-github-updates';
	const ACTION        = 'exopite_github_token_save';
	const DISMISS       = 'exopite_github_notice_dismiss';
	const CIPHER        = 'aes-256-gcm';
	const PREFIX        = 'v1:';

	/**
	 * Version of the shared parts. When several Exopite plugins bring different copies, the
	 * newest one runs the shared page, save handler, notices and forms.
	 */
	const VERSION = 4;

	/**
	 * Check results that need the admin's attention.
	 */
	const PROBLEMS = array( 'bad_token', 'forbidden', 'not_found' );

	/**
	 * Text domain of the texts of this class and of the updater.
	 */
	const TEXT_DOMAIN = 'plugin-name';

	/**
	 * Adds an updater to the shared list and registers the shared parts once.
	 *
	 * @param object $updater Updater with get_label(), get_repository(), get_basename(), get_status(), clear_cache().
	 */
	public static function register( $updater ) {
		add_filter( 'gettext_' . self::TEXT_DOMAIN, array( __CLASS__, 'translate_text' ), 10, 2 );
		add_filter( 'ngettext_' . self::TEXT_DOMAIN, array( __CLASS__, 'translate_plural' ), 10, 4 );

		$GLOBALS['exopite_github_updaters'][ $updater->get_repository() ] = $updater;

		add_action( 'after_plugin_row_' . $updater->get_basename(), array( __CLASS__, 'plugin_row' ), 20, 1 );

		$owner = isset( $GLOBALS['exopite_github_token_shared'] ) ? $GLOBALS['exopite_github_token_shared'] : '';
		if ( '' !== $owner ) {
			$owner_version = defined( $owner . '::VERSION' ) ? (int) constant( $owner . '::VERSION' ) : 1;
			if ( $owner_version >= self::VERSION ) {
				return;
			}
			self::shared_hooks( $owner, false );
		}
		$GLOBALS['exopite_github_token_shared'] = __CLASS__;
		self::shared_hooks( __CLASS__, true );
	}

	/**
	 * Adds or removes the shared hooks of a token class copy.
	 *
	 * @param string $class_name Class name.
	 * @param bool   $add        True to add, false to remove.
	 */
	private static function shared_hooks( $class_name, $add ) {
		$hooks = array(
			array( 'admin_menu', 'add_page' ),
			array( 'admin_post_' . self::ACTION, 'save' ),
			array( 'admin_post_' . self::DISMISS, 'dismiss_notice' ),
			array( 'admin_notices', 'admin_notice' ),
			array( 'admin_notices', 'plugin_list_result' ),
			array( 'admin_footer-plugins.php', 'plugin_list_forms' ),
		);
		foreach ( $hooks as $hook ) {
			if ( $add ) {
				add_action( $hook[0], array( $class_name, $hook[1] ) );
			} else {
				remove_action( $hook[0], array( $class_name, $hook[1] ) );
			}
		}
	}

	/**
	 * The token of a repository, or an empty string.
	 *
	 * @param string $repository GitHub "owner/repository".
	 * @param string $slug       Plugin folder name.
	 * @return string
	 */
	public static function get( $repository, $slug = '' ) {
		$source = self::source( $repository, $slug );

		if ( 'constant' === $source ) {
			$tokens = constant( 'EXOPITE_GITHUB_TOKENS' );
			return ( isset( $tokens[ $repository ] ) && is_string( $tokens[ $repository ] ) && '' !== $tokens[ $repository ] ) ? $tokens[ $repository ] : $tokens[ $slug ];
		}
		if ( 'saved' === $source ) {
			$saved = self::saved();
			return self::decrypt( $saved[ $repository ] );
		}
		if ( 'constant_all' === $source ) {
			return constant( 'EXOPITE_GITHUB_TOKEN' );
		}

		return '';
	}

	/**
	 * Where the token of a repository comes from.
	 *
	 * @param string $repository GitHub "owner/repository".
	 * @param string $slug       Plugin folder name.
	 * @return string constant (EXOPITE_GITHUB_TOKENS), saved, constant_all (EXOPITE_GITHUB_TOKEN) or '' (none).
	 */
	public static function source( $repository, $slug = '' ) {
		if ( defined( 'EXOPITE_GITHUB_TOKENS' ) && is_array( constant( 'EXOPITE_GITHUB_TOKENS' ) ) ) {
			$tokens = constant( 'EXOPITE_GITHUB_TOKENS' );
			foreach ( array( $repository, $slug ) as $key ) {
				if ( '' !== $key && isset( $tokens[ $key ] ) && is_string( $tokens[ $key ] ) && '' !== $tokens[ $key ] ) {
					return 'constant';
				}
			}
		}

		$saved = self::saved();
		if ( isset( $saved[ $repository ] ) && '' !== self::decrypt( $saved[ $repository ] ) ) {
			return 'saved';
		}

		if ( defined( 'EXOPITE_GITHUB_TOKEN' ) && is_string( constant( 'EXOPITE_GITHUB_TOKEN' ) ) && '' !== constant( 'EXOPITE_GITHUB_TOKEN' ) ) {
			return 'constant_all';
		}

		return '';
	}

	/**
	 * Writes the check result into the shared status list (read by other plugins, e.g. a site
	 * monitor). Only codes, times and repository names, never a token.
	 *
	 * @param object $updater Updater.
	 * @param array  $status  Keys code and time.
	 */
	public static function store_status( $updater, $status ) {
		$all = get_site_option( self::STATUS_OPTION, array() );
		$all = is_array( $all ) ? $all : array();

		$all[ $updater->get_basename() ] = array(
			'repository' => $updater->get_repository(),
			'code'       => $status['code'],
			'time'       => $status['time'],
			'token'      => '' !== self::source( $updater->get_repository(), dirname( $updater->get_basename() ) ),
		);

		update_site_option( self::STATUS_OPTION, $all );
	}

	/**
	 * Adds "Settings > Exopite Updates".
	 */
	public static function add_page() {
		add_options_page(
			__( 'Exopite Updates', 'plugin-name' ),
			__( 'Exopite Updates', 'plugin-name' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Saves or deletes the token of one repository (admin-post.php), then goes back.
	 */
	public static function save() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage options for this site.', 'plugin-name' ), '', array( 'response' => 403 ) );
		}

		$repository = isset( $_POST['exopite_github_repository'] ) ? sanitize_text_field( wp_unslash( $_POST['exopite_github_repository'] ) ) : '';
		$updaters   = self::updaters();
		$message    = 'unchanged';

		if ( ! isset( $updaters[ $repository ] ) ) {
			$message = 'unknown';
		} elseif ( ! empty( $_POST['exopite_github_token_delete'] ) ) {
			self::store_token( $repository, '' );
			$message = 'deleted';
		} else {
			$token = isset( $_POST['exopite_github_token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['exopite_github_token'] ) ) ) : '';
			if ( '' !== $token ) {
				if ( ! preg_match( '/^[A-Za-z0-9_]{20,255}$/', $token ) ) {
					$message = 'invalid';
				} elseif ( ! self::store_token( $repository, $token ) ) {
					$message = 'no_openssl';
				} else {
					$message = 'saved';
				}
			}
		}

		// A changed token: ask GitHub again at the next update check.
		if ( in_array( $message, array( 'saved', 'deleted' ), true ) ) {
			$updaters[ $repository ]->clear_cache();
			delete_site_transient( 'update_plugins' );
		}

		$back = ( isset( $_POST['exopite_github_back'] ) && 'plugins' === $_POST['exopite_github_back'] ) ? admin_url( 'plugins.php' ) : admin_url( 'options-general.php?page=' . self::PAGE );
		wp_safe_redirect( add_query_arg( 'exopite-github-token', $message, $back ) );
		exit;
	}

	/**
	 * Hides the admin notice for the current user for good (the plugin list still shows the problem).
	 */
	public static function dismiss_notice() {
		check_admin_referer( self::DISMISS );
		if ( current_user_can( 'manage_options' ) ) {
			update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		}
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/**
	 * Short notice on the plugin list and the update page if a token does not work (not on the
	 * dashboard: the details are in the plugin's row and on "Settings > Exopite Updates").
	 */
	public static function admin_notice() {
		if ( ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), self::DISMISS_META, true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'update-core', 'plugins-network', 'update-core-network' ), true ) ) {
			return;
		}

		$count = 0;
		foreach ( self::updaters() as $updater ) {
			if ( self::has_problem( $updater ) ) {
				++$count;
			}
		}
		if ( 0 === $count ) {
			return;
		}

		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DISMISS ), self::DISMISS );

		echo '<div class="notice notice-warning"><p>';
		/* translators: %d: number of plugins. */
		echo esc_html( sprintf( _n( 'The GitHub update does not work for %d plugin.', 'The GitHub update does not work for %d plugins.', $count, 'plugin-name' ), $count ) ) . ' ';
		echo '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Details', 'plugin-name' ) . '</a> | ';
		echo '<a href="' . esc_url( $dismiss ) . '" title="' . esc_attr__( 'The plugin list still shows it in the plugin\'s row.', 'plugin-name' ) . '">' . esc_html__( 'Do not show again', 'plugin-name' ) . '</a></p></div>';
	}

	/**
	 * Row under the plugin on the plugin list: where the updates come from, the token state and the
	 * "pencil" to enter a token. The form fields belong to a form printed in the footer (the plugin
	 * list is a form itself, forms can not be nested).
	 *
	 * @param string $basename Plugin basename.
	 */
	public static function plugin_row( $basename ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$updater = self::updater_by_basename( $basename );
		if ( ! $updater ) {
			return;
		}

		$repository = $updater->get_repository();
		$source     = self::source( $repository, dirname( $basename ) );
		$status     = $updater->get_status();
		$problem    = self::has_problem( $updater );

		// Public repository that works: nothing to say.
		if ( '' === $source && ! $problem ) {
			return;
		}

		$form_id = 'exopite-github-form-' . md5( $repository );
		$columns = isset( $GLOBALS['wp_list_table'] ) && is_object( $GLOBALS['wp_list_table'] ) ? $GLOBALS['wp_list_table']->get_column_count() : 4;
		$details = $repository . ': ' . self::status_text( $status );

		// Neutral box (no error color): one short line, the details in the tooltip of the "i".
		echo '<tr class="plugin-update-tr active exopite-github-row"><td colspan="' . (int) $columns . '" class="plugin-update colspanchange">';
		echo '<div class="notice inline notice-alt"><p>';
		if ( $problem ) {
			echo '<span class="dashicons dashicons-warning" aria-hidden="true"></span> ';
		}
		echo esc_html( self::row_text( $source, $status, $problem ) ) . ' ';
		echo '<span class="dashicons dashicons-info-outline" role="img" title="' . esc_attr( $details ) . '" aria-label="' . esc_attr( $details ) . '"></span>';

		if ( 'constant' === $source || 'constant_all' === $source ) {
			echo ' ' . esc_html__( '(token from wp-config.php)', 'plugin-name' ) . '</p></div></td></tr>';
			return;
		}

		echo '</p><details class="exopite-github-edit"><summary title="' . esc_attr__( 'Enter the token', 'plugin-name' ) . '"><span class="dashicons dashicons-edit" aria-hidden="true"></span> ' . esc_html__( 'Token', 'plugin-name' ) . '</summary><p>';
		echo '<input type="password" class="regular-text" name="exopite_github_token" form="' . esc_attr( $form_id ) . '" autocomplete="off" placeholder="github_pat_..." aria-label="' . esc_attr__( 'GitHub token', 'plugin-name' ) . '"> ';
		if ( 'saved' === $source ) {
			echo '<label><input type="checkbox" name="exopite_github_token_delete" value="1" form="' . esc_attr( $form_id ) . '"> ' . esc_html__( 'Delete', 'plugin-name' ) . '</label> ';
		}
		echo '<button type="submit" class="button button-primary" form="' . esc_attr( $form_id ) . '">' . esc_html__( 'Save', 'plugin-name' ) . '</button>';
		echo '</p><p class="description">' . esc_html__( 'Fine-grained token, "Contents: Read-only", for this repository. Stored encrypted, never shown again.', 'plugin-name' ) . '</p></details></div></td></tr>';
	}

	/**
	 * The forms of the plugin list rows (footer of plugins.php).
	 */
	public static function plugin_list_forms() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		foreach ( self::updaters() as $repository => $updater ) {
			echo '<form id="' . esc_attr( 'exopite-github-form-' . md5( $repository ) ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
			echo '<input type="hidden" name="exopite_github_repository" value="' . esc_attr( $repository ) . '">';
			echo '<input type="hidden" name="exopite_github_back" value="plugins">';
			wp_nonce_field( self::ACTION, '_wpnonce', false );
			echo '</form>';
		}
	}

	/**
	 * The settings page: one row per plugin with state and token field.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Exopite Updates', 'plugin-name' ) . '</h1>';
		self::result_notice();

		echo '<p>' . esc_html__( 'The Exopite plugins update from the releases of their GitHub repositories. Public repositories need nothing. A private repository needs a GitHub token (fine-grained, "Contents: Read-only"), entered here or with the pencil on the plugin list. Tokens are stored encrypted, never shown again and only sent to api.github.com.', 'plugin-name' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'In wp-config.php (wins over a saved token):', 'plugin-name' ) . ' <code>define( \'EXOPITE_GITHUB_TOKENS\', array( \'owner/repository\' =&gt; \'...\' ) );</code> ' . esc_html__( 'or one token for all:', 'plugin-name' ) . ' <code>define( \'EXOPITE_GITHUB_TOKEN\', \'...\' );</code></p>';

		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Plugin', 'plugin-name' ) . '</th><th>' . esc_html__( 'Repository', 'plugin-name' ) . '</th><th>' . esc_html__( 'Last check', 'plugin-name' ) . '</th><th>' . esc_html__( 'Token', 'plugin-name' ) . '</th></tr></thead><tbody>';
		foreach ( self::updaters() as $repository => $updater ) {
			$source = self::source( $repository, dirname( $updater->get_basename() ) );

			echo '<tr><td>' . esc_html( $updater->get_label() ) . '</td><td><code>' . esc_html( $repository ) . '</code></td><td>' . esc_html( self::status_text( $updater->get_status() ) ) . '</td><td>';
			if ( 'constant' === $source || 'constant_all' === $source ) {
				echo esc_html__( 'set in wp-config.php', 'plugin-name' );
			} else {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
				echo '<input type="hidden" name="exopite_github_repository" value="' . esc_attr( $repository ) . '">';
				wp_nonce_field( self::ACTION );
				echo '<input type="password" class="regular-text" name="exopite_github_token" autocomplete="off" placeholder="' . esc_attr( 'saved' === $source ? __( 'saved (enter a new one to replace it)', 'plugin-name' ) : 'github_pat_...' ) . '" aria-label="' . esc_attr__( 'GitHub token', 'plugin-name' ) . '"> ';
				if ( 'saved' === $source ) {
					echo '<label><input type="checkbox" name="exopite_github_token_delete" value="1"> ' . esc_html__( 'Delete', 'plugin-name' ) . '</label> ';
				}
				echo '<button type="submit" class="button">' . esc_html__( 'Save', 'plugin-name' ) . '</button></form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		if ( get_user_meta( get_current_user_id(), self::DISMISS_META, true ) ) {
			echo '<p class="description">' . esc_html__( 'You hid the notice about tokens that do not work; the plugin list still shows them.', 'plugin-name' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * The save result also on the plugin list (after saving from a row).
	 */
	public static function plugin_list_result() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'plugins' === $screen->id && current_user_can( 'manage_options' ) ) {
			self::result_notice();
		}
	}

	/**
	 * Result of a save, after the redirect.
	 */
	private static function result_notice() {
		$messages = array(
			'saved'      => array( 'success', __( 'The token was saved. The plugin asks GitHub again at the next update check.', 'plugin-name' ) ),
			'deleted'    => array( 'success', __( 'The token was deleted.', 'plugin-name' ) ),
			'unchanged'  => array( 'info', __( 'Nothing changed.', 'plugin-name' ) ),
			'unknown'    => array( 'error', __( 'Unknown repository, nothing was saved.', 'plugin-name' ) ),
			'invalid'    => array( 'error', __( 'This is not a GitHub token (letters, digits and "_" only). Nothing was saved.', 'plugin-name' ) ),
			'no_openssl' => array( 'error', __( 'The PHP extension OpenSSL is missing, the token can not be stored encrypted. Use wp-config.php instead.', 'plugin-name' ) ),
		);
		// Only selects one of the fixed messages above.
		$message = isset( $_GET['exopite-github-token'] ) ? sanitize_key( wp_unslash( $_GET['exopite-github-token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( isset( $messages[ $message ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $messages[ $message ][0] ) . ' is-dismissible"><p>' . esc_html( $messages[ $message ][1] ) . '</p></div>';
		}
	}

	/**
	 * Short text of the plugin list row (repository, result and time are in the tooltip).
	 *
	 * @param string $source  Token source.
	 * @param array  $status  Last check.
	 * @param bool   $problem The token (or its absence) blocks the update.
	 * @return string
	 */
	private static function row_text( $source, $status, $problem ) {
		if ( $problem ) {
			return '' === $source
				? __( 'GitHub update: this private repository needs a token.', 'plugin-name' )
				: __( 'GitHub update: the token is not accepted.', 'plugin-name' );
		}
		if ( empty( $status['code'] ) ) {
			return __( 'GitHub update with token, not checked yet.', 'plugin-name' );
		}

		return __( 'GitHub update with token.', 'plugin-name' );
	}

	/**
	 * The last check failed because of the token (or a missing token).
	 *
	 * @param object $updater Updater.
	 * @return bool
	 */
	private static function has_problem( $updater ) {
		$status = $updater->get_status();

		return ! empty( $status['code'] ) && in_array( $status['code'], self::PROBLEMS, true );
	}

	/**
	 * Text for a check result.
	 *
	 * @param array $status Keys code and time (empty: not checked yet).
	 * @return string
	 */
	private static function status_text( $status ) {
		if ( empty( $status['code'] ) ) {
			return __( 'not checked yet', 'plugin-name' );
		}

		$texts = array(
			'ok'         => __( 'OK', 'plugin-name' ),
			'no_release' => __( 'no release with the zip file yet', 'plugin-name' ),
			'not_found'  => __( 'not found: private repository without (working) token, or no release yet', 'plugin-name' ),
			'bad_token'  => __( 'the token is wrong or expired', 'plugin-name' ),
			'forbidden'  => __( 'no access (token without this repository, or GitHub limit reached)', 'plugin-name' ),
			'no_answer'  => __( 'GitHub did not answer', 'plugin-name' ),
		);
		$text  = isset( $texts[ $status['code'] ] ) ? $texts[ $status['code'] ] : $status['code'];

		return $text . ' (' . get_date_from_gmt( gmdate( 'Y-m-d H:i:s', (int) $status['time'] ), get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) . ')';
	}

	/**
	 * Registered updaters of all Exopite plugins, by repository.
	 *
	 * @return array
	 */
	private static function updaters() {
		$updaters = ( isset( $GLOBALS['exopite_github_updaters'] ) && is_array( $GLOBALS['exopite_github_updaters'] ) ) ? $GLOBALS['exopite_github_updaters'] : array();

		// Skip copies of older plugin versions that lack a method of this version.
		foreach ( $updaters as $repository => $updater ) {
			foreach ( array( 'get_label', 'get_repository', 'get_basename', 'get_status', 'clear_cache' ) as $method ) {
				if ( ! is_object( $updater ) || ! method_exists( $updater, $method ) ) {
					unset( $updaters[ $repository ] );
					break;
				}
			}
		}

		return $updaters;
	}

	/**
	 * Registered updater of a plugin.
	 *
	 * @param string $basename Plugin basename.
	 * @return object|null
	 */
	private static function updater_by_basename( $basename ) {
		foreach ( self::updaters() as $updater ) {
			if ( $updater->get_basename() === $basename ) {
				return $updater;
			}
		}

		return null;
	}

	/**
	 * Saved tokens (encrypted), by repository.
	 *
	 * @return array
	 */
	private static function saved() {
		$saved = get_option( self::OPTION, array() );

		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Saves (or with an empty token deletes) the token of a repository.
	 *
	 * @param string $repository GitHub "owner/repository".
	 * @param string $token      Token, '' to delete.
	 * @return bool False if it could not be encrypted.
	 */
	private static function store_token( $repository, $token ) {
		$saved = self::saved();

		if ( '' === $token ) {
			unset( $saved[ $repository ] );
		} else {
			$encrypted = self::encrypt( $token );
			if ( '' === $encrypted ) {
				return false;
			}
			$saved[ $repository ] = $encrypted;
		}

		if ( empty( $saved ) ) {
			delete_option( self::OPTION );
		} else {
			update_option( self::OPTION, $saved, false );
		}

		return true;
	}

	/**
	 * Encryption key from the WordPress salts of this site.
	 *
	 * @return string 32 bytes.
	 */
	private static function key() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|' . self::OPTION, true );
	}

	/**
	 * Encrypts a token (AES-256-GCM).
	 *
	 * @param string $token Token.
	 * @return string Stored value, or an empty string without OpenSSL.
	 */
	private static function encrypt( $token ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return '';
		}

		$iv     = random_bytes( 12 );
		$tag    = '';
		$cipher = openssl_encrypt( $token, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );

		return ( false === $cipher ) ? '' : self::PREFIX . base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary data in an option.
	}

	/**
	 * Decrypts a stored token.
	 *
	 * @param mixed $stored Stored value.
	 * @return string Token, or an empty string (nothing stored, other salts, damaged).
	 */
	private static function decrypt( $stored ) {
		if ( ! is_string( $stored ) || 0 !== strpos( $stored, self::PREFIX ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary data in an option.
		if ( false === $raw || strlen( $raw ) < 29 ) {
			return '';
		}

		$token = openssl_decrypt( substr( $raw, 28 ), self::CIPHER, self::key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );

		return ( false === $token ) ? '' : $token;
	}

	/**
	 * Gettext filter: German / Hungarian text when the plugin's own language files have none.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @return string
	 */
	public static function translate_text( $translation, $text ) {
		if ( $translation !== $text ) {
			return $translation;
		}
		$texts = self::translations();

		return ( isset( $texts[ $text ] ) && is_string( $texts[ $text ] ) ) ? $texts[ $text ] : $translation;
	}

	/**
	 * Ngettext filter: plural forms, like translate_text().
	 *
	 * @param string $translation Translated text.
	 * @param string $single      Singular.
	 * @param string $plural      Plural.
	 * @param int    $number      Number.
	 * @return string
	 */
	public static function translate_plural( $translation, $single, $plural, $number ) {
		if ( $translation !== $single && $translation !== $plural ) {
			return $translation;
		}
		$texts = self::translations();
		if ( ! isset( $texts[ $single ] ) || ! is_array( $texts[ $single ] ) ) {
			return $translation;
		}

		return 1 === (int) $number ? $texts[ $single ][0] : $texts[ $single ][1];
	}

	/**
	 * Built-in translations of the token and updater texts (de_*, hu_*), so every plugin shows
	 * them without its own language files.
	 *
	 * @return array Original text => translation (plural: array of the two forms).
	 */
	private static function translations() {
		static $cache = array();

		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$lang   = strtolower( substr( (string) $locale, 0, 2 ) );
		if ( isset( $cache[ $lang ] ) ) {
			return $cache[ $lang ];
		}

		$all = array(
			'de' => array(
				'Exopite Updates'                                    => 'Exopite-Updates',
				'Sorry, you are not allowed to manage options for this site.' => 'Sie dürfen die Einstellungen dieser Website nicht verwalten.',
				'The GitHub update does not work for %d plugin.'     => array( 'Das GitHub-Update funktioniert bei %d Plugin nicht.', 'Das GitHub-Update funktioniert bei %d Plugins nicht.' ),
				'Details'                                            => 'Details',
				'The plugin list still shows it in the plugin\'s row.' => 'Die Pluginliste zeigt es weiterhin in der Zeile des Plugins.',
				'Do not show again'                                  => 'Nicht mehr anzeigen',
				'(token from wp-config.php)'                         => '(Token aus wp-config.php)',
				'Enter the token'                                    => 'Token eingeben',
				'Token'                                              => 'Token',
				'GitHub token'                                       => 'GitHub-Token',
				'Delete'                                             => 'Löschen',
				'Save'                                               => 'Speichern',
				'Fine-grained token, "Contents: Read-only", for this repository. Stored encrypted, never shown again.' => 'Fine-grained Token mit "Contents: Read-only" für dieses Repository. Wird verschlüsselt gespeichert und nie wieder angezeigt.',
				'The Exopite plugins update from the releases of their GitHub repositories. Public repositories need nothing. A private repository needs a GitHub token (fine-grained, "Contents: Read-only"), entered here or with the pencil on the plugin list. Tokens are stored encrypted, never shown again and only sent to api.github.com.' => 'Die Exopite-Plugins werden aus den Releases ihrer GitHub-Repositories aktualisiert. Öffentliche Repositories brauchen nichts. Ein privates Repository braucht einen GitHub-Token (fine-grained, "Contents: Read-only"), einzugeben hier oder mit dem Stift in der Pluginliste. Tokens werden verschlüsselt gespeichert, nie wieder angezeigt und nur an api.github.com gesendet.',
				'In wp-config.php (wins over a saved token):'        => 'In der wp-config.php (hat Vorrang vor einem gespeicherten Token):',
				'or one token for all:'                              => 'oder ein Token für alle:',
				'Plugin'                                             => 'Plugin',
				'Repository'                                         => 'Repository',
				'Last check'                                         => 'Letzte Prüfung',
				'set in wp-config.php'                               => 'in wp-config.php gesetzt',
				'saved (enter a new one to replace it)'              => 'gespeichert (zum Ersetzen einen neuen eingeben)',
				'You hid the notice about tokens that do not work; the plugin list still shows them.' => 'Der Hinweis zu nicht funktionierenden Tokens ist ausgeblendet; die Pluginliste zeigt sie weiterhin.',
				'The token was saved. The plugin asks GitHub again at the next update check.' => 'Der Token wurde gespeichert. Das Plugin fragt GitHub bei der nächsten Update-Prüfung erneut.',
				'The token was deleted.'                             => 'Der Token wurde gelöscht.',
				'Nothing changed.'                                   => 'Nichts geändert.',
				'Unknown repository, nothing was saved.'             => 'Unbekanntes Repository, nichts gespeichert.',
				'This is not a GitHub token (letters, digits and "_" only). Nothing was saved.' => 'Das ist kein GitHub-Token (nur Buchstaben, Ziffern und "_"). Nichts gespeichert.',
				'The PHP extension OpenSSL is missing, the token can not be stored encrypted. Use wp-config.php instead.' => 'Die PHP-Erweiterung OpenSSL fehlt, der Token kann nicht verschlüsselt gespeichert werden. Bitte stattdessen wp-config.php verwenden.',
				'GitHub update: this private repository needs a token.' => 'GitHub-Update: Für dieses private Repository fehlt ein Token.',
				'GitHub update: the token is not accepted.'          => 'GitHub-Update: Token wird nicht akzeptiert.',
				'GitHub update with token, not checked yet.'         => 'GitHub-Update mit Token, noch nicht geprüft.',
				'GitHub update with token.'                          => 'GitHub-Update mit Token.',
				'not checked yet'                                    => 'noch nicht geprüft',
				'OK'                                                 => 'OK',
				'no release with the zip file yet'                   => 'noch kein Release mit ZIP-Datei',
				'not found: private repository without (working) token, or no release yet' => 'nicht gefunden: privates Repository ohne (funktionierenden) Token oder noch kein Release',
				'the token is wrong or expired'                      => 'der Token ist falsch oder abgelaufen',
				'no access (token without this repository, or GitHub limit reached)' => 'kein Zugriff (Token ohne dieses Repository oder GitHub-Limit erreicht)',
				'GitHub did not answer'                              => 'GitHub hat nicht geantwortet',
				'The release file could not be downloaded from GitHub (check the token under Settings > Exopite Updates).' => 'Die Release-Datei konnte nicht von GitHub geladen werden (Token unter Einstellungen > Exopite-Updates prüfen).',
			),
			'hu' => array(
				'Exopite Updates'                                    => 'Exopite frissítések',
				'Sorry, you are not allowed to manage options for this site.' => 'Nincs jogosultság a webhely beállításainak kezeléséhez.',
				'The GitHub update does not work for %d plugin.'     => array( 'A GitHub-frissítés %d pluginnál nem működik.', 'A GitHub-frissítés %d pluginnál nem működik.' ),
				'Details'                                            => 'Részletek',
				'The plugin list still shows it in the plugin\'s row.' => 'A pluginlista továbbra is mutatja a plugin sorában.',
				'Do not show again'                                  => 'Ne jelenjen meg többet',
				'(token from wp-config.php)'                         => '(token a wp-config.php-ból)',
				'Enter the token'                                    => 'Token megadása',
				'Token'                                              => 'Token',
				'GitHub token'                                       => 'GitHub-token',
				'Delete'                                             => 'Törlés',
				'Save'                                               => 'Mentés',
				'Fine-grained token, "Contents: Read-only", for this repository. Stored encrypted, never shown again.' => 'Fine-grained token "Contents: Read-only" joggal ehhez a repóhoz. Titkosítva tárolódik, többé nem jelenik meg.',
				'The Exopite plugins update from the releases of their GitHub repositories. Public repositories need nothing. A private repository needs a GitHub token (fine-grained, "Contents: Read-only"), entered here or with the pencil on the plugin list. Tokens are stored encrypted, never shown again and only sent to api.github.com.' => 'Az Exopite pluginok a GitHub-repóik release-eiből frissülnek. A nyilvános repóknak nem kell semmi. Egy privát repóhoz GitHub-token kell (fine-grained, "Contents: Read-only"), ez itt vagy a pluginlistában a ceruzával adható meg. A tokenek titkosítva tárolódnak, többé nem jelennek meg, és csak az api.github.com kapja meg őket.',
				'In wp-config.php (wins over a saved token):'        => 'A wp-config.php-ban (elsőbbséget élvez a mentett tokennel szemben):',
				'or one token for all:'                              => 'vagy egy token mindegyikhez:',
				'Plugin'                                             => 'Plugin',
				'Repository'                                         => 'Repó',
				'Last check'                                         => 'Utolsó ellenőrzés',
				'set in wp-config.php'                               => 'a wp-config.php-ban megadva',
				'saved (enter a new one to replace it)'              => 'mentve (cseréhez új token megadása)',
				'You hid the notice about tokens that do not work; the plugin list still shows them.' => 'A nem működő tokenekről szóló értesítés el van rejtve; a pluginlista továbbra is mutatja őket.',
				'The token was saved. The plugin asks GitHub again at the next update check.' => 'A token mentve. A plugin a következő frissítés-ellenőrzéskor újra megkérdezi a GitHubot.',
				'The token was deleted.'                             => 'A token törölve.',
				'Nothing changed.'                                   => 'Nem változott semmi.',
				'Unknown repository, nothing was saved.'             => 'Ismeretlen repó, semmi sem lett mentve.',
				'This is not a GitHub token (letters, digits and "_" only). Nothing was saved.' => 'Ez nem GitHub-token (csak betűk, számjegyek és "_"). Semmi sem lett mentve.',
				'The PHP extension OpenSSL is missing, the token can not be stored encrypted. Use wp-config.php instead.' => 'Hiányzik az OpenSSL PHP-bővítmény, a token nem tárolható titkosítva. Helyette a wp-config.php használható.',
				'GitHub update: this private repository needs a token.' => 'GitHub-frissítés: ehhez a privát repóhoz token kell.',
				'GitHub update: the token is not accepted.'          => 'GitHub-frissítés: a tokent nem fogadja el.',
				'GitHub update with token, not checked yet.'         => 'GitHub-frissítés tokennel, még nincs ellenőrizve.',
				'GitHub update with token.'                          => 'GitHub-frissítés tokennel.',
				'not checked yet'                                    => 'még nincs ellenőrizve',
				'OK'                                                 => 'OK',
				'no release with the zip file yet'                   => 'még nincs release zip fájllal',
				'not found: private repository without (working) token, or no release yet' => 'nem található: privát repó (működő) token nélkül, vagy még nincs release',
				'the token is wrong or expired'                      => 'a token hibás vagy lejárt',
				'no access (token without this repository, or GitHub limit reached)' => 'nincs hozzáférés (a token nem látja ezt a repót, vagy elérte a GitHub-limitet)',
				'GitHub did not answer'                              => 'a GitHub nem válaszolt',
				'The release file could not be downloaded from GitHub (check the token under Settings > Exopite Updates).' => 'A release fájlt nem sikerült letölteni a GitHubról (a token a Beállítások > Exopite frissítések alatt ellenőrizhető).',
			),
		);

		$cache[ $lang ] = isset( $all[ $lang ] ) ? $all[ $lang ] : array();

		return $cache[ $lang ];
	}
}
