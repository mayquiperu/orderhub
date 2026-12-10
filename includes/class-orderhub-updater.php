<?php
defined( 'ABSPATH' ) || exit;

/**
 * Actualizador ligero desde GitHub.
 *
 * Requiere que el plugin declare su repositorio en el header:
 *   OrderHub Repo: owner/repo
 *
 * Cada release debe publicarse en GitHub con una etiqueta (ej. v1.2.0) y un
 * asset llamado exactamente "orderhub.zip" cuya carpeta interna sea "orderhub"
 * (asi WordPress la instala sobre el mismo slug y no rompe la activacion).
 */
class OrderHub_Updater {
	const HEADER_REPO = 'OrderHub Repo';
	const CACHE_KEY    = 'orderhub_updater_latest';
	const CACHE_TTL    = 12 * HOUR_IN_SECONDS;
	const ASSET_NAME   = 'orderhub.zip';

	private static $instance = null;
	private $repo = '';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->repo = $this->get_repo();

		if ( ! $this->repo ) {
			return;
		}
		if ( defined( 'ORDERHUB_DISABLE_UPDATER' ) && ORDERHUB_DISABLE_UPDATER ) {
			return;
		}

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_information' ), 10, 3 );
	}

	private function get_repo() {
		$data = get_file_data( ORDERHUB_FILE, array( 'repo' => self::HEADER_REPO ), false );
		$repo = isset( $data['repo'] ) ? trim( $data['repo'] ) : '';
		return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : '';
	}

	/**
	 * Devuelve la ultima release publicada (cacheada por 12 horas).
	 *
	 * @return array|null { version, package, url, notes }
	 */
	private function get_latest() {
		$cached = get_transient( self::CACHE_KEY );
		if ( false !== $cached ) {
			return $cached ? $cached : null;
		}

		$releases = wp_remote_get(
			sprintf( 'https://api.github.com/repos/%s/releases?per_page=5', $this->repo ),
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'OrderHub-Updater',
				),
			)
		);

		$latest = null;

		if ( ! is_wp_error( $releases ) && 200 === wp_remote_retrieve_response_code( $releases ) ) {
			$body = json_decode( wp_remote_retrieve_body( $releases ), true );

			if ( is_array( $body ) ) {
				foreach ( $body as $release ) {
					if ( ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) || empty( $release['tag_name'] ) ) {
						continue;
					}
					$package = '';
					foreach ( (array) $release['assets'] as $asset ) {
						if ( isset( $asset['name'], $asset['browser_download_url'] ) && self::ASSET_NAME === $asset['name'] ) {
							$package = $asset['browser_download_url'];
							break;
						}
					}
					$version = ltrim( $release['tag_name'], 'v' );
					if ( ! $package || ! version_compare( $version, '0', '>' ) ) {
						continue;
					}
					$latest = array(
						'version' => $version,
						'package' => $package,
						'url'     => ! empty( $release['html_url'] ) ? $release['html_url'] : sprintf( 'https://github.com/%s/releases', $this->repo ),
						'notes'   => ! empty( $release['body'] ) ? $release['body'] : '',
						'name'    => ! empty( $release['name'] ) ? $release['name'] : $release['tag_name'],
					);
					break;
				}
			}
		}

		// Guardamos tambien los fallos para no martillear la API de GitHub.
		set_transient( self::CACHE_KEY, $latest ? $latest : null, self::CACHE_TTL );

		return $latest;
	}

	public function inject_update( $transient ) {
		if ( empty( $transient->checked ) || ! is_object( $transient ) ) {
			return $transient;
		}
		$file = plugin_basename( ORDERHUB_FILE );
		if ( ! isset( $transient->checked[ $file ] ) ) {
			return $transient;
		}

		$latest = $this->get_latest();
		if ( ! $latest ) {
			return $transient;
		}
		if ( version_compare( $latest['version'], $transient->checked[ $file ], '>' ) ) {
			$transient->response[ $file ] = (object) array(
				'slug'        => 'orderhub',
				'plugin'      => $file,
				'new_version' => $latest['version'],
				'url'         => $latest['url'],
				'package'     => $latest['package'],
			);
		}

		return $transient;
	}

	public function plugin_information( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'orderhub' !== $args->slug ) {
			return $res;
		}
		$latest = $this->get_latest();
		if ( ! $latest ) {
			return $res;
		}
		return (object) array(
			'slug'        => 'orderhub',
			'name'        => 'OrderHub',
			'version'     => $latest['version'],
			'author'      => 'mayquiperu',
			'homepage'    => sprintf( 'https://github.com/%s', $this->repo ),
			'release_url' => $latest['url'],
			'sections'    => array(
				'description' => __( 'Panel de pedidos de WooCommerce con login propio, roles, notas internas, cambio de estado masivo y packing slip imprimible.', 'orderhub' ),
				'changelog'   => nl2br( esc_html( $latest['notes'] ) ),
			),
		);
	}
}
