<?php
/**
 * Custom GitHub auto-updater for WP Flare Mail.
 *
 * @package WP_FlareMail
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class WP_FlareMail_Github_Updater
 */
class WP_FlareMail_Github_Updater {

	/**
	 * Path to the main plugin file.
	 *
	 * @var string
	 */
	private $file;

	/**
	 * Plugin basename.
	 *
	 * @var string
	 */
	private $plugin;

	/**
	 * Plugin basename without extension.
	 *
	 * @var string
	 */
	private $basename;

	/**
	 * GitHub username.
	 *
	 * @var string
	 */
	private $username;

	/**
	 * GitHub repository.
	 *
	 * @var string
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param string $file       Main plugin file path.
	 * @param string $username   GitHub username.
	 * @param string $repository GitHub repository name.
	 */
	public function __construct( $file, $username, $repository ) {
		$this->file       = $file;
		$this->username   = $username;
		$this->repository = $repository;
		$this->plugin     = plugin_basename( $file );
		$this->basename   = dirname( $this->plugin );

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'rename_github_directory' ), 10, 4 );
	}

	/**
	 * Fetch the latest release info from GitHub API.
	 *
	 * @return object|false Release data or false on failure.
	 */
	private function fetch_github_data() {
		$cache_key = 'wpflaremail_github_updater_' . $this->repository;
		$data      = get_transient( $cache_key );

		if ( false !== $data ) {
			return $data;
		}

		$request_uri = sprintf( 'https://api.github.com/repos/%s/%s/releases/latest', $this->username, $this->repository );

		$response = wp_remote_get( $request_uri, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ) );
		if ( ! empty( $data ) ) {
			// Cache the response for 12 hours.
			set_transient( $cache_key, $data, 12 * HOUR_IN_SECONDS );
		}

		return $data;
	}

	/**
	 * Check for updates against GitHub releases.
	 *
	 * @param object $transient Update transient.
	 * @return object Update transient.
	 */
	public function check_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$github_data = $this->fetch_github_data();

		if ( false === $github_data ) {
			return $transient;
		}

		$current_version = isset( $transient->checked[ $this->plugin ] ) ? $transient->checked[ $this->plugin ] : '0.0.0';
		$new_version     = ltrim( $github_data->tag_name, 'v' ); // Strip 'v' from tag if present.

		if ( version_compare( $current_version, $new_version, '<' ) ) {
			$obj              = new stdClass();
			$obj->slug        = $this->basename;
			$obj->plugin      = $this->plugin;
			$obj->new_version = $new_version;
			$obj->url         = $github_data->html_url;
			$obj->package     = $github_data->zipball_url;
			$obj->icons       = array(); // Can add plugin icons here if hosted.
			$obj->banners     = array();

			$transient->response[ $this->plugin ] = $obj;
		}

		return $transient;
	}

	/**
	 * Populate the plugin details modal.
	 *
	 * @param false|object|array $result The result object or array.
	 * @param string             $action The API action.
	 * @param object             $args   API arguments.
	 * @return false|object|array Result object or array.
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== $this->basename ) {
			return $result;
		}

		$github_data = $this->fetch_github_data();

		if ( false === $github_data ) {
			return $result;
		}

		$obj                = new stdClass();
		$obj->slug          = $this->basename;
		$obj->plugin        = $this->plugin;
		$obj->name          = 'WP Flare Mail';
		$obj->version       = ltrim( $github_data->tag_name, 'v' );
		$obj->author        = '<a href="https://wpflaremail.com">WP Flare Mail</a>';
		$obj->homepage      = $github_data->html_url;
		$obj->download_link = $github_data->zipball_url;
		$obj->sections      = array(
			'description' => 'Automatically connects to the WP Flare Mail GitHub repository for updates.',
			'changelog'   => nl2br( esc_html( $github_data->body ) ),
		);

		return $obj;
	}

	/**
	 * Rename the extracted GitHub zip folder to match the plugin slug.
	 *
	 * @param string $source        Extracted directory path.
	 * @param string $remote_source Original zip path.
	 * @param object $upgrader      Upgrader instance.
	 * @param array  $hook_extra    Extra arguments.
	 * @return string Extracted directory path.
	 */
	public function rename_github_directory( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		// Check if it's our plugin being updated.
		if ( isset( $hook_extra['plugin'] ) && $hook_extra['plugin'] === $this->plugin ) {
			$corrected_source = trailingslashit( $remote_source ) . $this->basename;
			if ( $source !== $corrected_source ) {
				$wp_filesystem->move( $source, $corrected_source, true );
				return trailingslashit( $corrected_source );
			}
		}

		return $source;
	}
}
