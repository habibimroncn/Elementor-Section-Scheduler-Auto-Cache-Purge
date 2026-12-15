<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Element_Base;

class ESS_Elementor_Controls {

	public static function init(): void {
		add_action( 'elementor/element/section/section_advanced/after_section_end', [ __CLASS__, 'register_controls' ], 10, 2 );
		add_action( 'elementor/element/container/section_layout/after_section_end', [ __CLASS__, 'register_controls' ], 10, 2 );

		add_action( 'elementor/frontend/section/should_render', [ __CLASS__, 'should_render_element' ], 10, 2 );
		add_action( 'elementor/frontend/container/should_render', [ __CLASS__, 'should_render_element' ], 10, 2 );
	}

	public static function register_controls( Element_Base $element, array $args ): void {
		$element->start_controls_section(
			'ess_schedule_section',
			[
				'label' => __( 'Schedule & Cache Purge', 'elementor-section-scheduler' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			]
		);

		$element->add_control(
			'ess_enable_schedule',
			[
				'label'        => __( 'Enable Scheduling', 'elementor-section-scheduler' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'elementor-section-scheduler' ),
				'label_off'    => __( 'No', 'elementor-section-scheduler' ),
				'return_value' => 'yes',
				'default'      => '',
			]
		);

		$element->add_control(
			'ess_schedule_action',
			[
				'label'     => __( 'Action When Matched', 'elementor-section-scheduler' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'show',
				'options'   => [
					'show' => __( 'Show Section', 'elementor-section-scheduler' ),
					'hide' => __( 'Hide Section', 'elementor-section-scheduler' ),
				],
				'condition' => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->add_control(
			'ess_days',
			[
				'label'       => __( 'Active Days', 'elementor-section-scheduler' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'description' => __( 'Leave empty to apply to all days of the week.', 'elementor-section-scheduler' ),
				'options'     => [
					'1' => __( 'Monday', 'elementor-section-scheduler' ),
					'2' => __( 'Tuesday', 'elementor-section-scheduler' ),
					'3' => __( 'Wednesday', 'elementor-section-scheduler' ),
					'4' => __( 'Thursday', 'elementor-section-scheduler' ),
					'5' => __( 'Friday', 'elementor-section-scheduler' ),
					'6' => __( 'Saturday', 'elementor-section-scheduler' ),
					'0' => __( 'Sunday', 'elementor-section-scheduler' ),
				],
				'condition'   => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->add_control(
			'ess_start_date',
			[
				'label'          => __( 'Start Date', 'elementor-section-scheduler' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => [
					'enableTime' => false,
					'dateFormat' => 'Y-m-d',
				],
				'description'    => __( 'Format YYYY-MM-DD (leave empty for no start date limit).', 'elementor-section-scheduler' ),
				'condition'      => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->add_control(
			'ess_end_date',
			[
				'label'          => __( 'End Date', 'elementor-section-scheduler' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => [
					'enableTime' => false,
					'dateFormat' => 'Y-m-d',
				],
				'description'    => __( 'Format YYYY-MM-DD (leave empty for no end date limit).', 'elementor-section-scheduler' ),
				'condition'      => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->add_control(
			'ess_start_time',
			[
				'label'       => __( 'Start Time (HH:MM)', 'elementor-section-scheduler' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '08:00',
				'description' => __( 'Use 24-hour HH:MM format in your WordPress site timezone.', 'elementor-section-scheduler' ),
				'condition'   => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->add_control(
			'ess_end_time',
			[
				'label'       => __( 'End Time (HH:MM)', 'elementor-section-scheduler' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '17:00',
				'description' => __( 'Use 24-hour HH:MM format in your WordPress site timezone.', 'elementor-section-scheduler' ),
				'condition'   => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->add_control(
			'ess_cache_note',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'WordPress, Elementor, and supported caching plugin caches will be purged automatically whenever this section transitions between shown and hidden.', 'elementor-section-scheduler' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				'condition'       => [
					'ess_enable_schedule' => 'yes',
				],
			]
		);

		$element->end_controls_section();
	}

	public static function should_render_element( bool $should_render, Element_Base $element ): bool {
		if ( ! $should_render ) {
			return false;
		}

		// Keep elements visible inside the Elementor editor or preview mode
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor, \Elementor\Plugin::$instance->preview ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				return true;
			}
		}

		$settings = $element->get_settings_for_display();
		$enabled  = ! empty( $settings['ess_enable_schedule'] ) && 'yes' === $settings['ess_enable_schedule'];

		if ( ! $enabled ) {
			return true;
		}

		$now_ts = current_time( 'timestamp' );
		return ESS_Schedule_Evaluator::evaluate_is_visible( $settings, $now_ts );
	}
}
