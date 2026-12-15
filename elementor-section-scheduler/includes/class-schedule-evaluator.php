<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ESS_Schedule_Evaluator {

	const INDEX_OPTION = 'ess_indexed_schedules';

	/**
	 * Evaluate whether an element/section should be visible at the given WordPress local timestamp.
	 */
	public static function evaluate_is_visible( array $settings, int $now_ts ): bool {
		$enabled = ! empty( $settings['ess_enable_schedule'] ) && 'yes' === $settings['ess_enable_schedule'];
		if ( ! $enabled ) {
			return true;
		}

		$action  = $settings['ess_schedule_action'] ?? 'show'; // 'show' | 'hide'
		$matched = self::matches_schedule( $settings, $now_ts );

		if ( 'hide' === $action ) {
			return ! $matched;
		}

		return $matched;
	}

	/**
	 * Check matching day of week, date range, and time window.
	 */
	public static function matches_schedule( array $settings, int $now_ts ): bool {
		// 1. Check Day of Week (0 = Sunday ... 6 = Saturday)
		$days = $settings['ess_days'] ?? [];
		if ( is_array( $days ) && ! empty( $days ) ) {
			$current_day  = (string) gmdate( 'w', $now_ts );
			$allowed_days = array_map( 'strval', $days );
			if ( ! in_array( $current_day, $allowed_days, true ) ) {
				return false;
			}
		}

		// 2. Check Start Date & End Date (YYYY-MM-DD)
		$current_date = gmdate( 'Y-m-d', $now_ts );
		$start_date   = ! empty( $settings['ess_start_date'] ) ? sanitize_text_field( $settings['ess_start_date'] ) : '';
		$end_date     = ! empty( $settings['ess_end_date'] ) ? sanitize_text_field( $settings['ess_end_date'] ) : '';

		if ( $start_date && $current_date < $start_date ) {
			return false;
		}

		if ( $end_date && $current_date > $end_date ) {
			return false;
		}

		// 3. Check Start Time & End Time (HH:MM)
		$current_time = gmdate( 'H:i', $now_ts );
		$start_time   = ! empty( $settings['ess_start_time'] ) ? sanitize_text_field( $settings['ess_start_time'] ) : '';
		$end_time     = ! empty( $settings['ess_end_time'] ) ? sanitize_text_field( $settings['ess_end_time'] ) : '';

		if ( $start_time && $end_time ) {
			if ( $start_time <= $end_time ) {
				// Standard same-day window, e.g., 08:00 - 17:00
				if ( $current_time < $start_time || $current_time > $end_time ) {
					return false;
				}
			} else {
				// Overnight window crossing midnight, e.g., 21:00 - 03:00
				if ( $current_time < $start_time && $current_time > $end_time ) {
					return false;
				}
			}
		} elseif ( $start_time && $current_time < $start_time ) {
			return false;
		} elseif ( $end_time && $current_time > $end_time ) {
			return false;
		}

		return true;
	}

	/**
	 * Index all scheduled sections/containers within an Elementor post/page.
	 */
	public static function index_post_schedules( int $post_id ): void {
		$raw = get_post_meta( $post_id, '_elementor_data', true );
		if ( empty( $raw ) ) {
			self::remove_post_from_index( $post_id );
			return;
		}

		$elements = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $elements ) ) {
			self::remove_post_from_index( $post_id );
			return;
		}

		$all_index = get_option( self::INDEX_OPTION, [] );
		if ( ! is_array( $all_index ) ) {
			$all_index = [];
		}

		// Remove stale entries for this post
		foreach ( $all_index as $key => $entry ) {
			if ( (int) ( $entry['post_id'] ?? 0 ) === $post_id ) {
				unset( $all_index[ $key ] );
			}
		}

		$found = [];
		self::extract_scheduled_elements( $elements, $post_id, $found );

		foreach ( $found as $key => $entry ) {
			$all_index[ $key ] = $entry;
		}

		update_option( self::INDEX_OPTION, $all_index, false );
	}

	private static function remove_post_from_index( int $post_id ): void {
		$all_index = get_option( self::INDEX_OPTION, [] );
		if ( ! is_array( $all_index ) ) {
			return;
		}
		foreach ( $all_index as $key => $entry ) {
			if ( (int) ( $entry['post_id'] ?? 0 ) === $post_id ) {
				unset( $all_index[ $key ] );
			}
		}
		update_option( self::INDEX_OPTION, $all_index, false );
	}

	private static function extract_scheduled_elements( array $elements, int $post_id, array &$found ): void {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}

			$el_type  = $el['elType'] ?? '';
			$el_id    = $el['id'] ?? '';
			$settings = $el['settings'] ?? [];

			if ( in_array( $el_type, [ 'section', 'container' ], true ) && ! empty( $settings['ess_enable_schedule'] ) && 'yes' === $settings['ess_enable_schedule'] ) {
				$key           = $post_id . '_' . $el_id;
				$found[ $key ] = [
					'post_id'  => $post_id,
					'el_id'    => $el_id,
					'settings' => [
						'ess_enable_schedule' => 'yes',
						'ess_schedule_action' => $settings['ess_schedule_action'] ?? 'show',
						'ess_days'            => $settings['ess_days'] ?? [],
						'ess_start_date'      => $settings['ess_start_date'] ?? '',
						'ess_end_date'        => $settings['ess_end_date'] ?? '',
						'ess_start_time'      => $settings['ess_start_time'] ?? '',
						'ess_end_time'        => $settings['ess_end_time'] ?? '',
					],
				];
			}

			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				self::extract_scheduled_elements( $el['elements'], $post_id, $found );
			}
		}
	}

	public static function get_all_indexed_schedules(): array {
		$all_index = get_option( self::INDEX_OPTION, [] );
		return is_array( $all_index ) ? $all_index : [];
	}
}
