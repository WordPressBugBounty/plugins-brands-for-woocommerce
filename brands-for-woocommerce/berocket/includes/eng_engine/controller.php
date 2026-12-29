<?php
namespace BeRocket\EngagementEngine;

include_once __DIR__ . '/classes/data_store.php';

\define('BR_EE_OPTION', DataStore::DATA_OPTION);
\define('BR_EE_HIDDEN', 'berocket_ee_lf_hidden');
\define('BR_EE_LIST', ['locked_features', 'smart_triggers', 'notices', 'news', 'banners']);

include_once __DIR__ . '/classes/data_loader.php';
include_once __DIR__ . '/classes/messaging.php';
include_once __DIR__ . '/classes/locked_features.php';

class EngagementEngine {
	private const REFRESH_HOOK = 'berocket_engagement_engine_refresh';

	public function __construct() {
		// for test ( new DataLoader() )->test_data();

		add_action( 'admin_init', array( DataStore::class, 'disable_autoload' ), 10, 0 );
		add_action( 'admin_init', array( $this, 'schedule_refresh' ), 10, 0 );
		add_action( self::REFRESH_HOOK, array( $this, 'load_data' ) );
		add_action( 'admin_init', array( $this, 'init' ) );
	}

	public function schedule_refresh( ?int $timestamp = null ): void {
		if ( false === wp_next_scheduled( self::REFRESH_HOOK ) ) {
			wp_schedule_single_event( $timestamp ?? time(), self::REFRESH_HOOK );
		}
	}

	public function load_data(): void {
		$this->schedule_refresh( time() + HOUR_IN_SECONDS );
		DataStore::disable_autoload();
		$loaded_at = get_option( DataStore::LOADED_AT_OPTION, 1 );
		// Refresh within the final hour so the hourly check can run before the cache expires.
		if ( DataStore::is_current_timestamp( $loaded_at )
			&& time() - (int) $loaded_at < DataStore::MAX_AGE - HOUR_IN_SECONDS ) {
			return;
		}

		if ( ( new DataLoader() )->load() ) {
			update_option( DataStore::LOADED_AT_OPTION, time() );
		}
	}

	public function init() {
		if ( current_user_can( 'manage_options' ) ) {
			$lf = new LockedFeatures();
			if ( ! wp_doing_ajax() ) {
				$lf->init();
			}
		}
	}
}

new EngagementEngine();
