<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ESS_Cache_Purger {

	public static function purge_all( array $records = [] ): void {
		// 1. Clear Elementor generated files & CSS cache
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}

		// 2. Clear specific post caches if available
		foreach ( $records as $record ) {
			$post_id = (int) ( $record['post_id'] ?? 0 );
			if ( $post_id > 0 ) {
				clean_post_cache( $post_id );
				if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
					$css_file = \Elementor\Core\Files\CSS\Post::create( $post_id );
					$css_file->delete();
				}
			}
		}

		// 3. Flush WordPress Object Cache & Transients
		wp_cache_flush();
		delete_transient( 'ess_last_purge_status' );
		set_transient( 'ess_last_purge_status', current_time( 'mysql' ), DAY_IN_SECONDS );

		// 4. LiteSpeed Cache
		if ( class_exists( '\LiteSpeed\Purge' ) ) {
			\LiteSpeed\Purge::purge_all();
		} elseif ( has_action( 'litespeed_purge_all' ) ) {
			do_action( 'litespeed_purge_all' );
		}

		// 5. WP Rocket
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'rocket_clean_minify' ) ) {
			rocket_clean_minify();
		}

		// 6. WP Super Cache
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		// 7. W3 Total Cache
		if ( function_exists( 'w3tc_pgcache_flush' ) ) {
			w3tc_pgcache_flush();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}

		// 8. Autoptimize
		if ( class_exists( '\autoptimizeCache' ) && method_exists( '\autoptimizeCache', 'clearall' ) ) {
			\autoptimizeCache::clearall();
		}

		// 9. Breeze (Cloudways)
		if ( has_action( 'breeze_clear_all_cache' ) ) {
			do_action( 'breeze_clear_all_cache' );
		}

		// 10. Custom hook for server-level or CDN cache integrations
		do_action( 'ess_after_purge_all_caches', $records );
	}
}
