<?php
/**
 * Updates from the GitHub releases of the plugin.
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
 * Shows new GitHub releases on the WordPress update screens and installs them.
 *
 * A release needs the tag "<version>" (or "v<version>") and the attached file
 * "plugin-name.zip" that contains the folder "plugin-name/".
 *
 * Pattern: Adapter. Why: maps the GitHub release API to the update data WordPress expects.
 */
class Plugin_Name_GitHub_Updater {

	const CACHE_KEY      = 'plugin_name_github_release';
	const CACHE_TIME     = 2 * DAY_IN_SECONDS; // GitHub is asked at most every 48 hours.
	const CACHE_TIME_ERR = DAY_IN_SECONDS; // No answer, private repo, no release: try again after 24 hours.

	/**
	 * Full path of the main plugin file.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Installed version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * GitHub "owner/repository".
	 *
	 * @var string
	 */
	private $repository;

	/**
	 * File name of the release asset.
	 *
	 * @var string
	 */
	private $asset_name;

	/**
	 * Plain PHP 7.0 code (no constructor promotion): same code in all Exopite plugins, some support PHP 7.0+.
	 *
	 * @param string $plugin_file Full path of the main plugin file.
	 * @param string $version     Installed version.
	 * @param string $repository  GitHub "owner/repository".
	 * @param string $asset_name  File name of the release asset.
	 */
	public function __construct( $plugin_file, $version, $repository, $asset_name ) {
		$this->plugin_file = (string) $plugin_file;
		$this->version     = (string) $version;
		$this->repository  = (string) $repository;
		$this->asset_name  = (string) $asset_name;
	}

	/**
	 * Registers the WordPress hooks.
	 */
	public function register() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_information' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_folder' ), 10, 4 );
		add_filter( 'upgrader_pre_download', array( $this, 'download_private_package' ), 10, 2 );

		require_once __DIR__ . '/class-plugin-name-github-token.php';
		Plugin_Name_GitHub_Token::register( $this );
	}

	/**
	 * Plugin name for the settings page "Exopite Updates".
	 *
	 * @return string
	 */
	public function get_label() {
		$plugin = get_file_data( $this->plugin_file, array( 'name' => 'Plugin Name' ) );

		return '' !== $plugin['name'] ? $plugin['name'] : $this->slug();
	}

	/**
	 * Plugin basename ("folder/main-file.php").
	 *
	 * @return string
	 */
	public function get_basename() {
		return plugin_basename( $this->plugin_file );
	}

	/**
	 * GitHub "owner/repository".
	 *
	 * @return string
	 */
	public function get_repository() {
		return $this->repository;
	}

	/**
	 * Result of the last check.
	 *
	 * @return array Keys code (ok, no_release, not_found, bad_token, forbidden, no_answer) and time; empty before the first check.
	 */
	public function get_status() {
		$status = get_site_transient( self::CACHE_KEY . '_status' );

		return is_array( $status ) ? $status : array();
	}

	/**
	 * Forgets the cached release, the next update check asks GitHub again.
	 */
	public function clear_cache() {
		delete_site_transient( self::CACHE_KEY );
	}

	/**
	 * Downloads the release file of a private repository: the API link needs the token, then GitHub
	 * redirects to a signed short-lived link, which is downloaded without the token.
	 *
	 * @param false|string|WP_Error $reply   Result so far (false: WordPress downloads the package itself).
	 * @param string                $package Package URL.
	 * @return false|string|WP_Error Path of the downloaded file.
	 */
	public function download_private_package( $reply, $package ) {
		if ( false !== $reply || ! is_string( $package ) || 0 !== strpos( $package, $this->api_asset_prefix() ) ) {
			return $reply;
		}

		$response = wp_remote_get(
			$package,
			array(
				'timeout'     => 30,
				'redirection' => 0,
				'headers'     => $this->api_headers( 'application/octet-stream' ),
			)
		);
		$location = wp_remote_retrieve_header( $response, 'location' );

		if ( ! is_string( $location ) || 0 !== strpos( $location, 'https://' ) ) {
			return new WP_Error( 'exopite_github_download', __( 'The release file could not be downloaded from GitHub (check the token under Settings > Exopite Updates).', 'plugin-name' ) );
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		return download_url( $location );
	}

	/**
	 * Adds the newest release to the plugin update list.
	 *
	 * @param mixed $transient Value of the update_plugins transient.
	 * @return mixed
	 */
	public function check_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$release = $this->get_release();
		if ( empty( $release ) ) {
			return $transient;
		}

		$item = (object) array(
			'id'          => $this->repository,
			'slug'        => $this->slug(),
			'plugin'      => plugin_basename( $this->plugin_file ),
			'new_version' => $release['version'],
			'url'         => $release['url'],
			'package'     => $release['package'],
		);

		if ( version_compare( $release['version'], $this->version, '>' ) ) {
			$transient->response[ $item->plugin ] = $item;
		} else {
			$transient->no_update[ $item->plugin ] = $item;
		}

		return $transient;
	}

	/**
	 * Data for the "View details" window of the plugin.
	 *
	 * @param false|object|array $result Result so far.
	 * @param string             $action The API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public function plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || $this->slug() !== $args->slug ) {
			return $result;
		}

		$release = $this->get_release();
		if ( empty( $release ) ) {
			return $result;
		}

		$plugin = get_file_data(
			$this->plugin_file,
			array(
				'name'     => 'Plugin Name',
				'author'   => 'Author',
				'requires' => 'Requires at least',
			)
		);

		return (object) array(
			'name'          => $plugin['name'],
			'slug'          => $this->slug(),
			'version'       => $release['version'],
			'author'        => esc_html( $plugin['author'] ),
			'homepage'      => $release['url'],
			'requires'      => $plugin['requires'],
			'download_link' => $release['package'],
			'sections'      => array(
				'changelog' => wp_kses_post( nl2br( esc_html( $release['notes'] ) ) ),
			),
		);
	}

	/**
	 * Renames the unpacked folder to the plugin folder, if the zip used another name.
	 *
	 * @param string|WP_Error $source        Unpacked folder.
	 * @param string          $remote_source Parent folder.
	 * @param WP_Upgrader     $upgrader      Upgrader.
	 * @param array           $hook_extra    Extra data, "plugin" is the plugin being updated.
	 * @return string|WP_Error
	 */
	public function fix_source_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) || ! isset( $hook_extra['plugin'] ) || plugin_basename( $this->plugin_file ) !== $hook_extra['plugin'] ) {
			return $source;
		}

		$wanted = trailingslashit( $remote_source ) . $this->slug() . '/';
		if ( trailingslashit( $source ) === $wanted || ! $wp_filesystem ) {
			return $source;
		}

		return $wp_filesystem->move( $source, $wanted ) ? $wanted : $source;
	}

	/**
	 * Latest release, cached.
	 *
	 * @return array Keys version, url, package, notes; empty if there is none or GitHub failed.
	 */
	private function get_release(): array {
		$cached = get_site_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = $this->api_get( 'https://api.github.com/repos/' . $this->repository . '/releases/latest' );

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$release = ( 200 === $code ) ? $this->parse_release( json_decode( wp_remote_retrieve_body( $response ), true ) ) : array();

		if ( 200 === $code ) {
			$status = empty( $release ) ? 'no_release' : 'ok';
		} elseif ( 401 === $code ) {
			$status = 'bad_token';
		} elseif ( 403 === $code || 429 === $code ) {
			$status = 'forbidden';
		} elseif ( 404 === $code ) {
			$status = $this->status_for_missing_release();
		} else {
			$status = 'no_answer';
		}

		set_site_transient( self::CACHE_KEY, $release, empty( $release ) ? self::CACHE_TIME_ERR : self::CACHE_TIME );
		$status = array(
			'code' => $status,
			'time' => time(),
		);
		set_site_transient( self::CACHE_KEY . '_status', $status, 4 * self::CACHE_TIME );
		Plugin_Name_GitHub_Token::store_status( $this, $status );

		return $release;
	}

	/**
	 * GET request to the GitHub API with the token. WordPress' HTTP library would
	 * send the Authorization header on to whatever host a redirect names, so
	 * redirects are followed here, and only to api.github.com (a renamed
	 * repository answers with one).
	 *
	 * @param string $url API address.
	 * @return array|WP_Error Response of the last request.
	 */
	private function api_get( string $url ) {
		$response = new WP_Error( 'exopite_github_redirects', 'Too many redirects.' );
		for ( $hop = 0; $hop <= 3; $hop++ ) {
			$response = wp_remote_get(
				$url,
				array(
					'timeout'     => 10,
					'redirection' => 0,
					'headers'     => $this->api_headers( 'application/vnd.github+json' ),
				)
			);
			$code     = (int) wp_remote_retrieve_response_code( $response );
			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( ! in_array( $code, array( 301, 302, 307, 308 ), true ) || ! is_string( $location ) || 0 !== strpos( $location, 'https://api.github.com/' ) ) {
				return $response;
			}
			$url = $location;
		}
		return $response;
	}

	/**
	 * "Latest release" answered 404: no release yet, or the repository can not be seen (private
	 * without token, or the token has no access). One more request tells them apart.
	 *
	 * @return string no_release, not_found (no token) or forbidden (token without access).
	 */
	private function status_for_missing_release() {
		$response = $this->api_get( 'https://api.github.com/repos/' . $this->repository );

		if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			return 'no_release';
		}

		return '' === $this->token() ? 'not_found' : 'forbidden';
	}

	/**
	 * Token of this repository (see the token class), or an empty string.
	 *
	 * @return string
	 */
	private function token() {
		return Plugin_Name_GitHub_Token::get( $this->repository, $this->slug() );
	}

	/**
	 * Headers of the requests to api.github.com, with the token if there is one.
	 * The token is only sent to api.github.com (the callers use only API URLs).
	 *
	 * @param string $accept Accept header.
	 * @return array
	 */
	private function api_headers( $accept ) {
		$headers = array(
			'Accept'     => $accept,
			'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . $this->slug(),
		);

		$token = $this->token();
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		return $headers;
	}

	/**
	 * Start of the API links of this repository's release files.
	 *
	 * @return string
	 */
	private function api_asset_prefix() {
		return 'https://api.github.com/repos/' . $this->repository . '/releases/assets/';
	}

	/**
	 * Takes the needed values from the GitHub API answer.
	 *
	 * @param mixed $data Decoded API answer.
	 * @return array
	 */
	private function parse_release( $data ): array {
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) || ! is_string( $data['tag_name'] ) || empty( $data['assets'] ) || ! is_array( $data['assets'] ) ) {
			return array();
		}

		$version = ltrim( $data['tag_name'], 'vV' );
		if ( ! preg_match( '/^[0-9][0-9.]*$/', $version ) ) {
			return array();
		}

		// Only a file of this repository's releases. With a token (private repository) the API link,
		// which download_private_package() fetches with the token; without, the public link.
		$use_api         = '' !== $this->token();
		$link_key        = $use_api ? 'url' : 'browser_download_url';
		$download_prefix = $use_api ? $this->api_asset_prefix() : 'https://github.com/' . $this->repository . '/releases/download/';
		foreach ( $data['assets'] as $asset ) {
			if ( isset( $asset['name'], $asset[ $link_key ] ) && $this->asset_name === $asset['name']
				&& is_string( $asset[ $link_key ] ) && 0 === strpos( $asset[ $link_key ], $download_prefix ) ) {
				return array(
					'version' => $version,
					'url'     => 'https://github.com/' . $this->repository,
					'package' => $asset[ $link_key ],
					'notes'   => isset( $data['body'] ) && is_string( $data['body'] ) ? $data['body'] : '',
				);
			}
		}

		return array();
	}

	/**
	 * Plugin folder name.
	 *
	 * @return string
	 */
	private function slug(): string {
		return dirname( plugin_basename( $this->plugin_file ) );
	}
}
