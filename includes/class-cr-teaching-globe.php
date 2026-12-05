<?php
/**
 * Teaching Globe: a slowly turning globe of the year's teaching journeys.
 *
 * Loaded from the elementor/widgets/register callback, after Widget_Base and
 * the CR_Sched_Controls trait exist. Every helper method starts with cr_
 * (Elementor declares some plain names final).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'cr_globe_countries' ) ) {
	/**
	 * Country names as they appear in the Location list, with the numeric
	 * ISO 3166 code of their shape on the map and, for places too small for
	 * the map or not drawn as a country, a point [longitude, latitude].
	 */
	function cr_globe_countries() {
		return array(
			'Australia'      => array( 'ids' => array( '036' ) ),
			'Austria'        => array( 'ids' => array( '040' ) ),
			'Belgium'        => array( 'ids' => array( '056' ) ),
			'Bhutan'         => array( 'ids' => array( '064' ) ),
			'Botswana'       => array( 'ids' => array( '072' ) ),
			'Brazil'         => array( 'ids' => array( '076' ) ),
			'Canada'         => array( 'ids' => array( '124' ) ),
			'Chile'          => array( 'ids' => array( '152' ) ),
			'Czech Republic' => array( 'ids' => array( '203' ) ),
			'Denmark'        => array( 'ids' => array( '208' ) ),
			'Estonia'        => array( 'ids' => array( '233' ) ),
			'Finland'        => array( 'ids' => array( '246' ) ),
			'France'         => array( 'ids' => array( '250' ) ),
			'Germany'        => array( 'ids' => array( '276' ) ),
			'Greece'         => array( 'ids' => array( '300' ) ),
			'Hong Kong'      => array( 'ids' => array(), 'point' => array( 114.17, 22.32 ) ),
			'Hungary'        => array( 'ids' => array( '348' ) ),
			'India'          => array( 'ids' => array( '356' ) ),
			'Ireland'        => array( 'ids' => array( '372' ) ),
			'Israel'         => array( 'ids' => array( '376' ) ),
			'Italy'          => array( 'ids' => array( '380' ) ),
			'Japan'          => array( 'ids' => array( '392' ) ),
			'Latvia'         => array( 'ids' => array( '428' ) ),
			'Lithuania'      => array( 'ids' => array( '440' ) ),
			'Malaysia'       => array( 'ids' => array( '458' ) ),
			'Malta'          => array( 'ids' => array(), 'point' => array( 14.45, 35.9 ) ),
			'Mexico'         => array( 'ids' => array( '484' ) ),
			'Namibia'        => array( 'ids' => array( '516' ) ),
			'Nepal'          => array( 'ids' => array( '524' ) ),
			'Netherlands'    => array( 'ids' => array( '528' ) ),
			'New Zealand'    => array( 'ids' => array( '554' ) ),
			'Norway'         => array( 'ids' => array( '578' ) ),
			'Peru'           => array( 'ids' => array( '604' ) ),
			'Poland'         => array( 'ids' => array( '616' ) ),
			'Portugal'       => array( 'ids' => array( '620' ) ),
			'Romania'        => array( 'ids' => array( '642' ) ),
			'Serbia'         => array( 'ids' => array( '688' ) ),
			'Singapore'      => array( 'ids' => array(), 'point' => array( 103.82, 1.35 ) ),
			'Slovakia'       => array( 'ids' => array( '703' ) ),
			'Slovenia'       => array( 'ids' => array( '705' ) ),
			'South Africa'   => array( 'ids' => array( '710' ) ),
			'Spain'          => array( 'ids' => array( '724' ) ),
			'St. Martin'     => array( 'ids' => array(), 'point' => array( -63.07, 18.07 ) ),
			'Sweden'         => array( 'ids' => array( '752' ) ),
			'Switzerland'    => array( 'ids' => array( '756' ) ),
			'Taiwan'         => array( 'ids' => array( '158' ) ),
			'Thailand'       => array( 'ids' => array( '764' ) ),
			'Tibet'          => array( 'ids' => array(), 'point' => array( 91.13, 29.65 ) ),
			'UK'             => array( 'ids' => array( '826' ) ),
			'USA'            => array( 'ids' => array( '840' ) ),
		);
	}
}

if ( ! function_exists( 'cr_globe_country' ) ) {
	/** The map entry for a country name, forgiving about spelling. */
	function cr_globe_country( $name ) {

		$name    = trim( (string) $name );
		$table   = cr_globe_countries();
		$aliases = array(
			'united kingdom'           => 'UK',
			'great britain'            => 'UK',
			'england'                  => 'UK',
			'wales'                    => 'UK',
			'scotland'                 => 'UK',
			'united states'            => 'USA',
			'united states of america' => 'USA',
			'us'                       => 'USA',
			'czechia'                  => 'Czech Republic',
			'saint martin'             => 'St. Martin',
			'sint maarten'             => 'St. Martin',
			'st martin'                => 'St. Martin',
			'the netherlands'          => 'Netherlands',
			'holland'                  => 'Netherlands',
		);

		foreach ( $table as $key => $entry ) {
			if ( 0 === strcasecmp( $key, $name ) ) {
				return $entry;
			}
		}

		$lower = strtolower( $name );

		if ( isset( $aliases[ $lower ] ) ) {
			return $table[ $aliases[ $lower ] ];
		}

		return array( 'ids' => array() );
	}
}

if ( ! class_exists( 'CR_Teaching_Globe_Widget' ) ) {

	class CR_Teaching_Globe_Widget extends \Elementor\Widget_Base {

		use CR_Sched_Controls;

		public function get_name() {
			return 'cr-teaching-globe';
		}

		public function get_title() {
			return __( 'Teaching Globe', 'cr-teaching-schedule' );
		}

		public function get_icon() {
			return 'eicon-globe';
		}

		public function get_categories() {
			return array( 'general' );
		}

		public function get_keywords() {
			return array( 'globe', 'map', 'world', 'schedule', 'tour', 'teaching' );
		}

		public function get_style_depends() {
			return array( 'cr-sched', 'cr-globe' );
		}

		public function get_script_depends() {
			return array( 'cr-globe' );
		}

		public function is_dynamic_content(): bool {
			return true;
		}

		/* ---------------- helpers ---------------- */

		private function cr_on( $s, $key ) {
			return isset( $s[ $key ] ) && 'yes' === $s[ $key ];
		}

		private function cr_txt( $s, $key, $fallback ) {
			return ( isset( $s[ $key ] ) && '' !== trim( (string) $s[ $key ] ) ) ? (string) $s[ $key ] : $fallback;
		}

		private function cr_query_options() {

			$options = array( '' => __( 'Select a query...', 'cr-teaching-schedule' ) );

			try {
				if ( ! class_exists( '\Jet_Engine\Query_Builder\Manager' ) ) {
					return $options;
				}
				$manager = \Jet_Engine\Query_Builder\Manager::instance();
				if ( ! $manager || ! method_exists( $manager, 'get_queries_for_options' ) ) {
					return $options;
				}
				$queries = $manager->get_queries_for_options();
				return ( is_array( $queries ) && ! empty( $queries ) ) ? $queries : $options;
			} catch ( \Throwable $e ) {
				return $options;
			}
		}

		private function cr_country_options() {
			$names = array_keys( cr_globe_countries() );
			return array_combine( $names, $names );
		}

		/* ---------------- controls ---------------- */

		protected function register_controls() {

			$sections = array(
				'cr_globe_content_source',
				'cr_globe_content_text',
				'cr_globe_content_list',
				'cr_globe_content_tba',
				'cr_globe_content_motion',
				'cr_globe_style_layout',
				'cr_globe_style_globe',
				'cr_globe_style_header',
				'cr_globe_style_list',
				'cr_globe_style_card',
				'cr_globe_style_extras',
			);

			foreach ( $sections as $section ) {
				try {
					$this->$section();
				} catch ( \Throwable $e ) {
					cr_sched_catch_throwable( 'globe-controls:' . $section, $e );
				}
			}
		}

		private function cr_globe_content_source() {

			$this->cr_section( 'section_globe_source', __( 'Source', 'cr-teaching-schedule' ), false );

			$this->add_control(
				'query_id',
				array(
					'label'       => __( 'Query', 'cr-teaching-schedule' ),
					'type'        => \Elementor\Controls_Manager::SELECT,
					'options'     => $this->cr_query_options(),
					'default'     => '',
					'description' => __( 'The same query the Teaching Schedule uses (All Teachings).', 'cr-teaching-schedule' ),
				)
			);

			$this->cr_text(
				'schedule_id',
				__( 'Schedule name', 'cr-teaching-schedule' ),
				'main',
				array( 'description' => __( 'The Schedule name set in the Teaching Schedule widget, so a click on a country can scroll to it.', 'cr-teaching-schedule' ) )
			);

			$this->end_controls_section();
		}

		private function cr_globe_content_text() {

			$this->cr_section( 'section_globe_text', __( 'Heading', 'cr-teaching-schedule' ), false );

			$this->cr_switch( 'show_header', __( 'Show the heading', 'cr-teaching-schedule' ), 'yes' );
			$this->cr_text( 'eyebrow', __( 'Small line above', 'cr-teaching-schedule' ), __( '2027 teaching year', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_header' => 'yes' ), 'label_block' => true ) );
			$this->cr_text( 'title', __( 'Heading', 'cr-teaching-schedule' ), __( 'Where Rinpoche will teach in 2027', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_header' => 'yes' ), 'label_block' => true ) );

			$this->add_control(
				'title_tag',
				array(
					'label'     => __( 'Heading tag', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::SELECT,
					'default'   => 'h2',
					'options'   => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'div' => 'div' ),
					'condition' => array( 'show_header' => 'yes' ),
				)
			);

			$this->add_control(
				'intro',
				array(
					'label'     => __( 'Text', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::TEXTAREA,
					'rows'      => 3,
					'default'   => __( 'The journeys of the year, from the first teaching to the last. Turn the globe, or choose a country to go straight to its teachings.', 'cr-teaching-schedule' ),
					'condition' => array( 'show_header' => 'yes' ),
				)
			);

			$this->cr_switch( 'load_fonts', __( 'Load the design fonts (Inter and Marcellus)', 'cr-teaching-schedule' ), 'yes', array( 'separator' => 'before' ) );

			$this->end_controls_section();
		}

		private function cr_globe_content_list() {

			$this->cr_section( 'section_globe_list', __( 'Countries and card', 'cr-teaching-schedule' ), false );

			$this->cr_switch( 'show_list', __( 'Show the list of countries', 'cr-teaching-schedule' ), 'yes', array( 'description' => __( 'On phones it becomes a row of buttons.', 'cr-teaching-schedule' ) ) );

			$this->add_control(
				'layout',
				array(
					'label'   => __( 'Globe position (desktop)', 'cr-teaching-schedule' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'right',
					'options' => array(
						'right' => __( 'Right of the text', 'cr-teaching-schedule' ),
						'left'  => __( 'Left of the text', 'cr-teaching-schedule' ),
						'stack' => __( 'Under the text', 'cr-teaching-schedule' ),
					),
				)
			);

			$this->cr_text( 'text_next', __( 'Label: next stop', 'cr-teaching-schedule' ), __( 'Next stop', 'cr-teaching-schedule' ), array( 'separator' => 'before' ) );
			$this->cr_text( 'text_now', __( 'Label: happening now', 'cr-teaching-schedule' ), __( 'Now', 'cr-teaching-schedule' ) );
			$this->cr_text( 'count_template', __( 'Count wording', 'cr-teaching-schedule' ), __( '%d teachings', 'cr-teaching-schedule' ) );
			$this->cr_text( 'count_template_one', __( 'Count wording for one', 'cr-teaching-schedule' ), __( '%d teaching', 'cr-teaching-schedule' ) );
			$this->cr_text( 'text_link', __( 'Link in the card', 'cr-teaching-schedule' ), __( 'See the teachings', 'cr-teaching-schedule' ) );
			$this->cr_switch( 'show_hint', __( 'Show the hint under the globe', 'cr-teaching-schedule' ), 'yes', array( 'separator' => 'before' ) );
			$this->cr_text( 'text_hint', __( 'Hint', 'cr-teaching-schedule' ), __( 'Drag to turn the globe · click a country to see its teachings', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_hint' => 'yes' ), 'label_block' => true ) );
			$this->cr_switch( 'show_next_bar', __( 'Next stop bar on phones', 'cr-teaching-schedule' ), 'yes' );
			$this->cr_text( 'text_next_bar_link', __( 'Next stop bar link', 'cr-teaching-schedule' ), __( 'See', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_next_bar' => 'yes' ) ) );

			$this->end_controls_section();
		}

		private function cr_globe_content_tba() {

			$this->cr_section( 'section_globe_tba', __( 'Tours to be announced', 'cr-teaching-schedule' ), false );

			$rep = new \Elementor\Repeater();

			$rep->add_control(
				'tba_label',
				array(
					'label'       => __( 'Name', 'cr-teaching-schedule' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'default'     => __( 'Europe', 'cr-teaching-schedule' ),
					'label_block' => true,
					'description' => __( 'Use the same heading as the "To be announced" block in the schedule, so a click scrolls to it.', 'cr-teaching-schedule' ),
				)
			);

			$rep->add_control(
				'tba_countries',
				array(
					'label'       => __( 'Countries to outline', 'cr-teaching-schedule' ),
					'type'        => \Elementor\Controls_Manager::SELECT2,
					'multiple'    => true,
					'options'     => $this->cr_country_options(),
					'label_block' => true,
				)
			);

			$rep->add_control(
				'tba_text',
				array(
					'label'       => __( 'Wording instead of dates', 'cr-teaching-schedule' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'default'     => __( 'Dates to be announced', 'cr-teaching-schedule' ),
					'label_block' => true,
				)
			);

			$rep->add_control(
				'tba_date',
				array(
					'label'          => __( 'Place it in the year at', 'cr-teaching-schedule' ),
					'type'           => \Elementor\Controls_Manager::DATE_TIME,
					'picker_options' => array( 'enableTime' => false ),
					'description'    => __( 'Where it joins the journey line. Empty: at the end.', 'cr-teaching-schedule' ),
				)
			);

			$this->add_control(
				'tba_tours',
				array(
					'label'       => __( 'Tours', 'cr-teaching-schedule' ),
					'type'        => \Elementor\Controls_Manager::REPEATER,
					'fields'      => $rep->get_controls(),
					'default'     => array(),
					'title_field' => '{{{ tba_label }}}',
				)
			);

			$this->end_controls_section();
		}

		private function cr_globe_content_motion() {

			$this->cr_section( 'section_globe_motion', __( 'Motion', 'cr-teaching-schedule' ), false );

			$this->add_control(
				'rpm',
				array(
					'label'       => __( 'Turns per minute', 'cr-teaching-schedule' ),
					'type'        => \Elementor\Controls_Manager::SLIDER,
					'size_units'  => array( 'rpm' ),
					'range'       => array( 'rpm' => array( 'min' => 0, 'max' => 6, 'step' => 0.25 ) ),
					'default'     => array( 'unit' => 'rpm', 'size' => 1 ),
					'description' => __( '0 keeps it still. It always stays still for visitors who ask their device for less motion.', 'cr-teaching-schedule' ),
				)
			);

			$this->cr_switch( 'start_next', __( 'Start facing the next stop', 'cr-teaching-schedule' ), 'yes' );

			$this->add_control(
				'start_lon',
				array(
					'label'     => __( 'Start at longitude', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::NUMBER,
					'min'       => -180,
					'max'       => 180,
					'default'   => 60,
					'condition' => array( 'start_next!' => 'yes' ),
				)
			);

			$this->add_control(
				'start_lat',
				array(
					'label'     => __( 'Start at latitude', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::NUMBER,
					'min'       => -60,
					'max'       => 60,
					'default'   => 12,
					'condition' => array( 'start_next!' => 'yes' ),
				)
			);

			$this->end_controls_section();
		}

		/* ---- Style tab ---- */

		private function cr_globe_style_layout() {

			$this->cr_section( 'style_globe_layout', __( 'Layout', 'cr-teaching-schedule' ) );

			$this->add_group_control(
				\Elementor\Group_Control_Typography::get_type(),
				array( 'name' => 'globe_base_typo', 'label' => __( 'Base font', 'cr-teaching-schedule' ), 'selector' => '{{WRAPPER}} .cr-globe' )
			);

			$this->cr_slider( 'globe_size', __( 'Globe size', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-globe', '--crg-size', 900 );
			$this->cr_slider( 'globe_col_gap', __( 'Space between text and globe', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-globe', 'column-gap', 160 );
			$this->cr_slider( 'globe_row_gap', __( 'Space between rows', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-globe', 'row-gap', 120 );

			$this->add_responsive_control(
				'globe_valign',
				array(
					'label'     => __( 'Vertical alignment', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::CHOOSE,
					'options'   => array(
						'start'  => array( 'title' => __( 'Top', 'cr-teaching-schedule' ), 'icon' => 'eicon-v-align-top' ),
						'center' => array( 'title' => __( 'Middle', 'cr-teaching-schedule' ), 'icon' => 'eicon-v-align-middle' ),
						'end'    => array( 'title' => __( 'Bottom', 'cr-teaching-schedule' ), 'icon' => 'eicon-v-align-bottom' ),
					),
					'selectors' => array( '{{WRAPPER}} .cr-globe' => 'align-content: {{VALUE}};' ),
				)
			);

			$this->cr_part_controls( 'globe_box', '{{WRAPPER}} .cr-globe', array( 'typography' => false, 'color' => false ) );

			$this->end_controls_section();
		}

		private function cr_globe_style_globe() {

			$this->cr_section( 'style_globe_globe', __( 'Globe colors', 'cr-teaching-schedule' ) );

			$colors = array(
				'crg_ocean'      => array( __( 'Ocean', 'cr-teaching-schedule' ), '--crg-ocean' ),
				'crg_ocean_edge' => array( __( 'Ocean at the edge', 'cr-teaching-schedule' ), '--crg-ocean-edge' ),
				'crg_land'       => array( __( 'Land', 'cr-teaching-schedule' ), '--crg-land' ),
				'crg_border'     => array( __( 'Country borders', 'cr-teaching-schedule' ), '--crg-border' ),
				'crg_grid'       => array( __( 'Grid lines', 'cr-teaching-schedule' ), '--crg-grid' ),
				'crg_visit'      => array( __( 'Countries with teachings', 'cr-teaching-schedule' ), '--crg-visit' ),
				'crg_past'       => array( __( 'Countries already visited', 'cr-teaching-schedule' ), '--crg-past' ),
				'crg_next'       => array( __( 'Next stop marker', 'cr-teaching-schedule' ), '--crg-next' ),
				'crg_tba'        => array( __( 'Tour to be announced: fill', 'cr-teaching-schedule' ), '--crg-tba' ),
				'crg_tba_line'   => array( __( 'Tour to be announced: outline', 'cr-teaching-schedule' ), '--crg-tba-line' ),
				'crg_line'       => array( __( 'Journey line', 'cr-teaching-schedule' ), '--crg-line' ),
				'crg_rim'        => array( __( 'Outline of the globe', 'cr-teaching-schedule' ), '--crg-rim' ),
			);

			foreach ( $colors as $key => $c ) {
				$this->add_control(
					$key,
					array(
						'label'     => $c[0],
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-globe__stage' => $c[1] . ': {{VALUE}};' ),
					)
				);
			}

			$this->add_control(
				'crg_line_width',
				array(
					'label'      => __( 'Journey line thickness', 'cr-teaching-schedule' ),
					'type'       => \Elementor\Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => 0, 'max' => 6, 'step' => 0.1 ) ),
					'selectors'  => array( '{{WRAPPER}} .cr-globe__stage' => '--crg-line-width: {{SIZE}};' ),
				)
			);

			$this->add_control(
				'crg_fade',
				array(
					'label'      => __( 'Fade at the horizon', 'cr-teaching-schedule' ),
					'type'       => \Elementor\Controls_Manager::SLIDER,
					'size_units' => array( '%' ),
					'range'      => array( '%' => array( 'min' => 0, 'max' => 1, 'step' => 0.05 ) ),
					'separator'  => 'before',
					'selectors'  => array( '{{WRAPPER}} .cr-globe__stage' => '--crg-fade: {{SIZE}};' ),
					'description'=> __( '0 is a sharp edge, 1 the softest.', 'cr-teaching-schedule' ),
				)
			);

			$this->add_control(
				'crg_fade_width',
				array(
					'label'      => __( 'Width of the fade', 'cr-teaching-schedule' ),
					'type'       => \Elementor\Controls_Manager::SLIDER,
					'size_units' => array( '%' ),
					'range'      => array( '%' => array( 'min' => 0.05, 'max' => 0.6, 'step' => 0.01 ) ),
					'selectors'  => array( '{{WRAPPER}} .cr-globe__stage' => '--crg-fade-width: {{SIZE}};' ),
				)
			);

			$this->add_group_control(
				\Elementor\Group_Control_Css_Filter::get_type(),
				array( 'name' => 'crg_filters', 'selector' => '{{WRAPPER}} .cr-globe__canvas', 'separator' => 'before' )
			);

			$this->cr_part_controls( 'crg_stage', '{{WRAPPER}} .cr-globe__stage', array( 'typography' => false, 'color' => false, 'background' => false, 'padding' => false ) );

			$this->end_controls_section();
		}

		private function cr_globe_style_header() {

			$this->cr_section( 'style_globe_header', __( 'Heading', 'cr-teaching-schedule' ) );

			$parts = array(
				'gh_eyebrow' => array( __( 'Small line above', 'cr-teaching-schedule' ), '.cr-globe__eyebrow' ),
				'gh_title'   => array( __( 'Heading', 'cr-teaching-schedule' ), '.cr-globe__title' ),
				'gh_intro'   => array( __( 'Text', 'cr-teaching-schedule' ), '.cr-globe__intro' ),
			);

			$first = true;
			foreach ( $parts as $prefix => $part ) {
				$this->add_control( $prefix . '_heading', array( 'label' => $part[0], 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => $first ? 'none' : 'before' ) );
				$this->cr_part_controls( $prefix, '{{WRAPPER}} ' . $part[1], array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'align' => true, 'text_shadow' => true ) );
				$first = false;
			}

			$this->end_controls_section();
		}

		private function cr_globe_style_list() {

			$this->cr_section( 'style_globe_list', __( 'List of countries', 'cr-teaching-schedule' ) );

			$this->add_control( 'gl_item_heading', array( 'label' => __( 'Each country', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
			$this->cr_part_controls( 'gl_item', '{{WRAPPER}} .cr-globe__item', array( 'hover' => '{{WRAPPER}} .cr-globe__item:hover, {{WRAPPER}} .cr-globe__item:focus' ) );

			$this->add_control(
				'gl_item_next_bg',
				array(
					'label'     => __( 'Background of the next stop', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .cr-globe__item.is-next' => 'background-color: {{VALUE}};' ),
				)
			);

			$this->add_control( 'gl_dates_heading', array( 'label' => __( 'Dates', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->cr_part_controls( 'gl_dates', '{{WRAPPER}} .cr-globe__dates', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'margin' => false ) );

			$this->add_control( 'gl_badge_heading', array( 'label' => __( 'Next stop label', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->cr_part_controls( 'gl_badge', '{{WRAPPER}} .cr-globe__badge' );

			$this->add_control( 'gl_dot_heading', array( 'label' => __( 'Dots', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->cr_slider( 'gl_dot_size', __( 'Dot size', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-globe__dot', '--crg-dot', 30 );

			$this->end_controls_section();
		}

		private function cr_globe_style_card() {

			$this->cr_section( 'style_globe_card', __( 'Country card', 'cr-teaching-schedule' ) );

			$this->cr_part_controls( 'gc_card', '{{WRAPPER}} .cr-globe__card', array( 'typography' => false, 'color' => false ) );

			$parts = array(
				'gc_eyebrow' => array( __( 'Label (next stop)', 'cr-teaching-schedule' ), '.cr-globe__card-eyebrow', array() ),
				'gc_name'    => array( __( 'Country', 'cr-teaching-schedule' ), '.cr-globe__card-name', array() ),
				'gc_dates'   => array( __( 'Dates', 'cr-teaching-schedule' ), '.cr-globe__card-dates', array() ),
				'gc_link'    => array( __( 'Link', 'cr-teaching-schedule' ), '.cr-globe__card-link', array( 'hover' => '{{WRAPPER}} .cr-globe__card-link:hover' ) ),
			);

			foreach ( $parts as $prefix => $part ) {
				$this->add_control( $prefix . '_heading', array( 'label' => $part[0], 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( $prefix, '{{WRAPPER}} ' . $part[1], array_merge( array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false ), $part[2] ) );
			}

			$this->end_controls_section();
		}

		private function cr_globe_style_extras() {

			$this->cr_section( 'style_globe_extras', __( 'Hint and next stop bar', 'cr-teaching-schedule' ) );

			$this->add_control( 'gx_hint_heading', array( 'label' => __( 'Hint under the globe', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
			$this->cr_part_controls( 'gx_hint', '{{WRAPPER}} .cr-globe__hint', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'align' => true ) );

			$this->add_control( 'gx_bar_heading', array( 'label' => __( 'Next stop bar (phones)', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->cr_part_controls( 'gx_bar', '{{WRAPPER}} .cr-globe__next', array( 'hover' => '{{WRAPPER}} .cr-globe__next:hover' ) );

			$this->add_control( 'gx_pill_heading', array( 'label' => __( 'Country buttons (phones)', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
			$this->add_control(
				'gx_pill_bg',
				array(
					'label'     => __( 'Background', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array( '(mobile){{WRAPPER}} .cr-globe__item' => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				'gx_pill_color',
				array(
					'label'     => __( 'Text color', 'cr-teaching-schedule' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => array( '(mobile){{WRAPPER}} .cr-globe__item' => 'color: {{VALUE}};' ),
				)
			);

			$this->end_controls_section();
		}

		/* ---------------- data ---------------- */

		/** The journeys: one per country visit, plus the tours still to be announced. */
		private function cr_legs( $s, $uid ) {

			$items  = cr_sched_rows( ! empty( $s['query_id'] ) ? $s['query_id'] : 0 );
			$groups = $items ? cr_sched_group_rows( $items, 'country', '', 'none' ) : array();
			$legs   = array();

			foreach ( $groups as $key => $group ) {

				if ( '' === trim( (string) $group['label'] ) ) {
					continue;
				}

				$map   = cr_globe_country( $group['label'] );
				$point = isset( $map['point'] ) ? $map['point'] : null;

				// A teaching with a map position gives a truer point than the country's middle.
				foreach ( $group['items'] as $item ) {
					$lat = cr_sched_text( $item, 'map_lat' );
					$lng = cr_sched_text( $item, 'map_lng' );
					if ( is_numeric( $lat ) && is_numeric( $lng ) ) {
						$point = array( (float) $lng, (float) $lat );
						break;
					}
				}

				$count = count( $group['items'] );
				$tpl   = 1 === $count ? $this->cr_txt( $s, 'count_template_one', '%d teaching' ) : $this->cr_txt( $s, 'count_template', '%d teachings' );

				$legs[] = array(
					'label'  => $group['label'],
					'anchor' => $uid . '-' . $key,
					'first'  => (int) ( PHP_INT_MAX === $group['first'] ? 0 : $group['first'] ),
					'last'   => (int) $group['last'],
					'short'  => cr_sched_short_dates( $group['first'], $group['last'] ),
					'dates'  => cr_sched_date_range( $group['first'], $group['last'] ),
					'count'  => str_replace( '%d', (string) $count, $tpl ),
					'iso'    => $map['ids'],
					'point'  => $point,
					'tba'    => false,
				);
			}

			if ( ! empty( $s['tba_tours'] ) && is_array( $s['tba_tours'] ) ) {
				foreach ( $s['tba_tours'] as $row ) {

					$label = isset( $row['tba_label'] ) ? trim( (string) $row['tba_label'] ) : '';
					if ( '' === $label ) {
						continue;
					}

					$ids   = array();
					$point = null;
					foreach ( (array) ( isset( $row['tba_countries'] ) ? $row['tba_countries'] : array() ) as $country ) {
						$map = cr_globe_country( $country );
						$ids = array_merge( $ids, $map['ids'] );
						if ( ! $ids && isset( $map['point'] ) ) {
							$point = $map['point'];
						}
					}

					$when = ! empty( $row['tba_date'] ) ? strtotime( (string) $row['tba_date'] . ' UTC' ) : false;
					$at   = $when ? (int) $when : 4102444800;
					$text = isset( $row['tba_text'] ) ? trim( (string) $row['tba_text'] ) : '';

					$legs[] = array(
						'label'  => $label,
						'anchor' => $uid . '-tba-' . sanitize_title( $label ),
						'first'  => $at,
						'last'   => $at,
						'short'  => $text,
						'dates'  => $text,
						'count'  => '',
						'iso'    => array_values( array_unique( $ids ) ),
						'point'  => $point,
						'tba'    => true,
					);
				}
			}

			usort( $legs, function ( $a, $b ) {
				return $a['first'] <=> $b['first'];
			} );

			// Where each journey stands today.
			$today    = strtotime( gmdate( 'Y-m-d', time() ) . ' 00:00:00 UTC' );
			$has_now  = false;
			$has_next = false;

			foreach ( $legs as $i => $leg ) {
				$state = 'future';
				if ( ! $leg['tba'] ) {
					$end = max( $leg['first'], $leg['last'] ) + DAY_IN_SECONDS;
					if ( $end < $today ) {
						$state = 'past';
					} elseif ( $leg['first'] <= time() && time() <= $end ) {
						$state   = 'now';
						$has_now = true;
					}
				}
				$legs[ $i ]['state'] = $state;
			}

			if ( ! $has_now ) {
				foreach ( $legs as $i => $leg ) {
					if ( ! $leg['tba'] && 'future' === $leg['state'] ) {
						$legs[ $i ]['state'] = 'next';
						$has_next            = true;
						break;
					}
				}
			}

			foreach ( $legs as $i => $leg ) {
				$badge = '';
				if ( 'next' === $leg['state'] ) {
					$badge = $this->cr_txt( $s, 'text_next', __( 'Next stop', 'cr-teaching-schedule' ) );
				} elseif ( 'now' === $leg['state'] ) {
					$badge = $this->cr_txt( $s, 'text_now', __( 'Now', 'cr-teaching-schedule' ) );
				}
				$legs[ $i ]['badge'] = $badge;
			}

			return $legs;
		}

		/* ---------------- render ---------------- */

		protected function render() {
			try {
				$this->cr_render_globe();
			} catch ( \Throwable $e ) {
				cr_sched_catch_throwable( 'globe-render', $e );
			}
		}

		private function cr_render_globe() {

			$s        = $this->get_settings_for_display();
			$schedule = ! empty( $s['schedule_id'] ) ? sanitize_title( $s['schedule_id'] ) : 'main';
			$uid      = 'cr-sched-' . $schedule;
			$edit     = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

			if ( empty( $s['query_id'] ) ) {
				if ( $edit ) {
					echo '<p>' . esc_html__( 'Pick the query (All Teachings) in the Source section to see the globe.', 'cr-teaching-schedule' ) . '</p>';
				}
				return;
			}

			$legs = $this->cr_legs( $s, $uid );

			if ( ! $legs && $edit ) {
				echo '<p>' . esc_html__( 'That query returned no teachings yet.', 'cr-teaching-schedule' ) . '</p>';
			}

			$rpm    = isset( $s['rpm']['size'] ) && is_numeric( $s['rpm']['size'] ) ? (float) $s['rpm']['size'] : 1;
			$lon    = isset( $s['start_lon'] ) && is_numeric( $s['start_lon'] ) ? (float) $s['start_lon'] : 60;
			$lat    = isset( $s['start_lat'] ) && is_numeric( $s['start_lat'] ) ? (float) $s['start_lat'] : 12;
			$layout = isset( $s['layout'] ) && in_array( $s['layout'], array( 'right', 'left', 'stack' ), true ) ? $s['layout'] : 'right';

			$data = array();
			foreach ( $legs as $leg ) {
				$data[] = array(
					'label'  => $leg['label'],
					'anchor' => $leg['anchor'],
					'dates'  => $leg['dates'],
					'count'  => $leg['count'],
					'badge'  => $leg['badge'],
					'state'  => $leg['state'],
					'tba'    => $leg['tba'],
					'iso'    => $leg['iso'],
					'point'  => $leg['point'],
				);
			}

			$names = wp_list_pluck( $legs, 'label' );

			if ( $this->cr_on( $s, 'load_fonts' ) && function_exists( 'wp_enqueue_style' ) ) {
				wp_enqueue_style( 'cr-sched-fonts' );
			}

			printf(
				'<div class="cr-globe cr-globe--%1$s" data-legs="%2$s" data-world="%3$s" data-rpm="%4$s" data-start="%5$s" data-start-next="%6$s">',
				esc_attr( $layout ),
				esc_attr( wp_json_encode( $data ) ),
				esc_url( plugins_url( 'assets/globe/world-110m.json', CR_TEACHING_SCHEDULE_FILE ) . '?ver=' . CR_TEACHING_SCHEDULE_VERSION ),
				esc_attr( (string) $rpm ),
				esc_attr( $lon . ',' . $lat ),
				$this->cr_on( $s, 'start_next' ) ? '1' : '0'
			);

			if ( $this->cr_on( $s, 'show_header' ) ) {
				$tag = isset( $s['title_tag'] ) && in_array( $s['title_tag'], array( 'h1', 'h2', 'h3', 'div' ), true ) ? $s['title_tag'] : 'h2';
				echo '<div class="cr-globe__head">';
				if ( ! empty( $s['eyebrow'] ) ) {
					echo '<span class="cr-globe__eyebrow">' . esc_html( $s['eyebrow'] ) . '</span>';
				}
				if ( ! empty( $s['title'] ) ) {
					printf( '<%1$s class="cr-globe__title">%2$s</%1$s>', esc_attr( $tag ), esc_html( $s['title'] ) );
				}
				if ( ! empty( $s['intro'] ) ) {
					echo '<p class="cr-globe__intro">' . esc_html( $s['intro'] ) . '</p>';
				}
				echo '</div>';
			}

			if ( $this->cr_on( $s, 'show_list' ) && $legs ) {
				echo '<nav class="cr-globe__list" aria-label="' . esc_attr__( 'Journeys', 'cr-teaching-schedule' ) . '">';
				foreach ( $legs as $i => $leg ) {
					$classes = 'cr-globe__item is-' . $leg['state'] . ( $leg['tba'] ? ' is-tba' : '' );
					printf(
						'<a class="%1$s" href="#%2$s" data-leg="%3$d"><span class="cr-globe__dot" aria-hidden="true"></span><span class="cr-globe__name">%4$s%5$s</span><span class="cr-globe__dates">%6$s</span></a>',
						esc_attr( $classes ),
						esc_attr( $leg['anchor'] ),
						(int) $i,
						esc_html( $leg['label'] ),
						'' !== $leg['badge'] ? ' <span class="cr-globe__badge">' . esc_html( $leg['badge'] ) . '</span>' : '',
						esc_html( $leg['short'] )
					);
				}
				echo '</nav>';
			}

			echo '<div class="cr-globe__visual">';

			printf(
				'<div class="cr-globe__stage" role="img" aria-label="%s">',
				esc_attr( sprintf( /* translators: %s: list of countries */ __( 'Globe of the teaching journeys: %s', 'cr-teaching-schedule' ), implode( ', ', $names ) ) )
			);
			echo '<canvas class="cr-globe__canvas" aria-hidden="true"></canvas>';
			echo '<div class="cr-globe__card" hidden>';
			echo '<span class="cr-globe__card-eyebrow"></span>';
			echo '<span class="cr-globe__card-name"></span>';
			echo '<span class="cr-globe__card-dates"></span>';
			echo '<a class="cr-globe__card-link" href="#">' . esc_html( $this->cr_txt( $s, 'text_link', __( 'See the teachings', 'cr-teaching-schedule' ) ) ) . '</a>';
			echo '</div>';
			echo '</div>';

			if ( $this->cr_on( $s, 'show_hint' ) && ! empty( $s['text_hint'] ) ) {
				echo '<p class="cr-globe__hint">' . esc_html( $s['text_hint'] ) . '</p>';
			}

			if ( $this->cr_on( $s, 'show_next_bar' ) ) {
				foreach ( $legs as $i => $leg ) {
					if ( 'next' === $leg['state'] || 'now' === $leg['state'] ) {
						printf(
							'<a class="cr-globe__next" href="#%1$s" data-leg="%2$d"><span class="cr-globe__dot" aria-hidden="true"></span><span class="cr-globe__next-text"><span class="cr-globe__next-label">%3$s</span><span class="cr-globe__next-name">%4$s</span></span><span class="cr-globe__next-link">%5$s</span></a>',
							esc_attr( $leg['anchor'] ),
							(int) $i,
							esc_html( $leg['badge'] ),
							esc_html( $leg['label'] . ' · ' . $leg['short'] ),
							esc_html( $this->cr_txt( $s, 'text_next_bar_link', __( 'See', 'cr-teaching-schedule' ) ) )
						);
						break;
					}
				}
			}

			echo '</div>'; // visual
			echo '</div>'; // cr-globe
		}
	}
}
