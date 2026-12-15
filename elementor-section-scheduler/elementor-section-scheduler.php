<?php
/**
 * Plugin Name:       Elementor Section Scheduler & Auto Cache Purge
 * Plugin URI:        https://habibimroncn.github.io
 * Description:       Schedule Elementor sections and containers to show or hide by day, date, and time, with automatic cache purging whenever visibility state changes.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Habib Nugroho
 * Author URI:        https://habibimroncn.github.io
 * License:           GPL-2.0-or-later
 * Text Domain:       elementor-section-scheduler
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ESS_VERSION', '1.0.0' );
define( 'ESS_PLUGIN_FILE', __FILE__ );
define( 'ESS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once ESS_PLUGIN_DIR . 'includes/class-schedule-evaluator.php';
require_once ESS_PLUGIN_DIR . 'includes/class-cache-purger.php';
require_once ESS_PLUGIN_DIR . 'includes/class-elementor-controls.php';

final class ESS_Plugin {

	private static $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'elementor/loaded', [ $this, 'init_elementor_integration' ] );
		add_action( 'ess_scheduled_visibility_check', [ $this, 'run_visibility_check' ] );
		add_filter( 'cron_schedules', [ $this, 'register_cron_intervals' ] );
		add_action( 'init', [ $this, 'ensure_cron_scheduled' ] );
		add_action( 'elementor/editor/after_save', [ $this, 'on_elementor_save' ], 10, 2 );

		register_activation_hook( __FILE__, [ $this, 'activate' ] );
		register_deactivation_hook( __FILE__, [ $this, 'deactivate' ] );
	}

	public function init_elementor_integration(): void {
		ESS_Elementor_Controls::init();
	}

	public function register_cron_intervals( array $schedules ): array {
		if ( ! isset( $schedules['ess_every_minute'] ) ) {
			$schedules['ess_every_minute'] = [
				'interval' => 60,
				'display'  => __( 'Every Minute (Elementor Section Scheduler)', 'elementor-section-scheduler' ),
			];
		}
		return $schedules;
	}

	public function ensure_cron_scheduled(): void {
		if ( ! wp_next_scheduled( 'ess_scheduled_visibility_check' ) ) {
			wp_schedule_event( time(), 'ess_every_minute', 'ess_scheduled_visibility_check' );
		}
	}

	public function activate(): void {
		$this->ensure_cron_scheduled();
	}

	public function deactivate(): void {
		$timestamp = wp_next_scheduled( 'ess_scheduled_visibility_check' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'ess_scheduled_visibility_check' );
		}
	}

	public function on_elementor_save( int $post_id, $editor_data ): void {
		ESS_Schedule_Evaluator::index_post_schedules( $post_id );
		$this->run_visibility_check();
	}

	public function run_visibility_check(): void {
		$records = ESS_Schedule_Evaluator::get_all_indexed_schedules();
		if ( empty( $records ) ) {
			return;
		}

		$now_ts        = current_time( 'timestamp' );
		$state_map     = get_option( 'ess_section_states', [] );
		$state_changed = false;

		foreach ( $records as $key => $record ) {
			$is_visible = ESS_Schedule_Evaluator::evaluate_is_visible( $record['settings'], $now_ts );
			$prev_state = $state_map[ $key ] ?? null;

			if ( null === $prev_state ) {
				$state_map[ $key ] = $is_visible ? 'shown' : 'hidden';
				$state_changed     = true;
				continue;
			}

			$next_state = $is_visible ? 'shown' : 'hidden';
			if ( $prev_state !== $next_state ) {
				$state_map[ $key ] = $next_state;
				$state_changed     = true;
			}
		}

		if ( $state_changed ) {
			update_option( 'ess_section_states', $state_map, false );
			ESS_Cache_Purger::purge_all( $records );
		}
	}
}

ESS_Plugin::instance();
