<?php
/**
 * Plugin Name:       Teaching Schedule
 * Plugin URI:        https://chamtrul-rinpoche.com/
 * GitHub Plugin URI: AllGoodVajra/cr-teaching-schedule
 * Update URI:        https://github.com/AllGoodVajra/cr-teaching-schedule
 * Description:       One Elementor widget that turns the Schedule content type into a readable year: teachings grouped under country and city headings, each shown as an accordion row that opens to its full details, plus an itinerary sidebar and instant search and sort. The rows are drawn by the widget itself from the JetEngine Schedule data, so no listing template is needed, and every part is styleable from the Style tab.
 * Version:           1.7.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Built for chamtrul-rinpoche.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cr-teaching-schedule
 *
 * ---------------------------------------------------------------------------
 * HOW TO USE
 *
 * 1. Plugins > Add New > Upload Plugin > choose the zip > Replace current with
 *    uploaded > Activate.
 * 2. Edit the schedule page with Elementor.
 * 3. In the Teaching Schedule widget: pick the Query (All Teachings). Nothing
 *    else is needed: the design is built in and every part can be changed in
 *    the Style tab.
 *
 * ---------------------------------------------------------------------------
 * 1.7.0: The Teaching Itinerary can stand on another page, such as the home
 *        page: give it the schedule page and it lists the same countries, dates
 *        and tours to be announced, each linked to its place there. New: country
 *        and dates on one line, full month names, hide past visits, styles for
 *        the dates. Saving a teaching now refreshes the cached pages.
 *
 * 1.5.2: Back to Inter for the text of both widgets (1.5.1 undone).
 *
 * 1.5.1: The text of both widgets now follows the site's own text font
 *        (Global Fonts > Text, IndUni-P) instead of Inter; headings stay
 *        Marcellus, as in the site's header and menu.
 *
 * 1.5.0: Teaching Globe widget: a slowly turning globe of the year's journeys,
 *        filled from the Schedule, with a journey line, the next stop, tours
 *        to be announced and a fade at the horizon. A click on a country
 *        scrolls to it in the schedule.
 *
 * 1.4.0: "To be announced" blocks (Content tab > To be announced): a heading
 *        such as "Europe" with a "Dates to be announced" label and a short
 *        text, placed in the year by date and listed in the itinerary.
 *
 * 1.3.1: first version delivered through the GitHub updater (no code change).
 *
 * WHAT CHANGED IN 1.3.0
 *
 * Updates now come from GitHub (AllGoodVajra/cr-teaching-schedule): a new
 * version shows up on the Plugins screen with an Update now link, and installs
 * itself when auto-updates are on. No more uploading zips.
 *
 * WHAT CHANGED IN 1.2.0
 *
 * Until 1.1.1 each teaching was drawn by a JetEngine listing template (the
 * Teaching Card and the Course Card). From 1.2.0 the widget draws each
 * teaching itself, as an accordion row: date, title, venue and time on one
 * line, and a panel that opens to When, Where, Contact, Registration, Online,
 * Website and Notes. Empty fields are left out. The listing templates are no
 * longer used by this widget (the Next teaching band may still use one).
 *
 * The data still comes from the Schedule Custom Content Type through the
 * Query Builder query chosen in the widget, exactly as before.
 * ---------------------------------------------------------------------------
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CR_TEACHING_SCHEDULE_VERSION', '1.7.0' );
define( 'CR_TEACHING_SCHEDULE_FILE', __FILE__ );

/* ========================================================================== *
 * 0. BLACK BOX RECORDER
 *
 * Anything this plugin does wrong is written to the option cr_sched_errors,
 * which can be read straight out of the database. The shutdown handler still
 * runs after a fatal error that no try/catch can reach.
 * ========================================================================== */

if ( ! function_exists( 'cr_sched_record' ) ) {
	function cr_sched_record( $where, $message, $file = '', $line = 0 ) {

		$log = get_option( 'cr_sched_errors', array() );

		if ( ! is_array( $log ) ) {
			$log = array();
		}

		$log[] = array(
			'at'      => gmdate( 'Y-m-d H:i:s' ),
			'where'   => (string) $where,
			'message' => (string) $message,
			'file'    => (string) $file,
			'line'    => (int) $line,
			'url'     => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
		);

		if ( count( $log ) > 20 ) {
			$log = array_slice( $log, -20 );
		}

		update_option( 'cr_sched_errors', $log, false );
	}
}

if ( ! function_exists( 'cr_sched_catch_throwable' ) ) {
	function cr_sched_catch_throwable( $where, $e ) {
		cr_sched_record( $where, get_class( $e ) . ': ' . $e->getMessage(), $e->getFile(), $e->getLine() );
	}
}

register_shutdown_function( function () {

	$error = error_get_last();

	if ( ! $error || empty( $error['file'] ) ) {
		return;
	}

	if ( false === strpos( $error['file'], 'cr-teaching-schedule' ) ) {
		return;
	}

	if ( ! in_array( $error['type'], array( E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR, E_USER_ERROR ), true ) ) {
		return;
	}

	if ( function_exists( 'cr_sched_record' ) ) {
		cr_sched_record( 'fatal', $error['message'], $error['file'], $error['line'] );
	}
} );

/* ========================================================================== *
 * 1. ASSETS
 *
 * The stylesheet carries the approved design as its defaults, so the widget
 * looks right the moment it is dropped on a page. Every Style tab control
 * writes a more specific rule (scoped to the widget), so anything set there
 * wins over these defaults.
 * ========================================================================== */

if ( ! function_exists( 'cr_sched_assets' ) ) {
	function cr_sched_assets() {

		$css = <<<'CSS'
.cr-sched{ display:flex; align-items:flex-start; gap:32px; font-family:Inter, system-ui, -apple-system, "Segoe UI", sans-serif; font-size:14px; line-height:1.45; color:#1C1C1D; }
.cr-sched *, .cr-sched *::before, .cr-sched *::after{ box-sizing:border-box; }
.cr-sched--sidebar-right{ flex-direction:row-reverse; }
.cr-sched .cr-sched__aside{ flex:0 0 auto; width:220px; align-self:flex-start; }
.cr-sched .cr-sched__aside--sticky{ position:sticky; top:24px; }
.cr-sched .cr-sched__aside-title{ margin:0 0 12px; font-size:12px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:#73022D; }
.cr-sched .cr-sched__nav{ display:flex; flex-direction:column; gap:2px; }
.cr-sched .cr-sched__nav-link{ display:block; text-decoration:none; padding:6px 0 6px 12px; border-left:2px solid #ECE4DC; color:#3A3330; }
.cr-sched .cr-sched__nav-link:hover{ color:#73022D; }
.cr-sched .cr-sched__nav-link.is-current{ color:#73022D; border-left-color:#73022D; font-weight:600; }
.cr-sched .cr-sched__nav-link.is-empty{ opacity:.35; pointer-events:none; }
.cr-sched .cr-sched__nav-dates{ display:block; font-size:12px; color:#6B625C; font-weight:400; }
.cr-sched .cr-sched__main{ flex:1 1 auto; min-width:0; }
.cr-sched .cr-sched__toolbar{ display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin-bottom:32px; }
.cr-sched .cr-sched__search{ flex:1 1 220px; min-width:0; }
.cr-sched .cr-sched__search input{ width:100%; font:inherit; font-size:15px; color:#1C1C1D; background:#FFFFFF; border:1px solid #DCD2C8; border-radius:6px; padding:10px 14px; }
.cr-sched .cr-sched__search input:focus{ outline:none; border-color:#73022D; }
.cr-sched .cr-sched__sort{ flex:0 0 auto; }
.cr-sched .cr-sched__sort select{ font:inherit; font-size:15px; color:#1C1C1D; background-color:#FFFFFF; border:1px solid #DCD2C8; border-radius:6px; padding:10px 14px; }
.cr-sched .cr-sched__sort select:focus{ outline:none; border-color:#73022D; }
.cr-sched .cr-sched__group{ scroll-margin-top:100px; }
.cr-sched .cr-sched__group + .cr-sched__group{ margin-top:56px; }
.cr-sched .cr-sched__group[hidden]{ display:none !important; }
.cr-sched .cr-sched__heading-row{ display:flex; flex-wrap:wrap; align-items:baseline; justify-content:space-between; gap:8px 16px; padding-bottom:14px; border-bottom:3px solid #73022D; }
.cr-sched .cr-sched__heading{ margin:0; font-family:Marcellus, Georgia, serif; font-weight:400; font-size:38px; line-height:1.1; color:#73022D; }
.cr-sched .cr-sched__heading-meta{ display:inline-flex; flex-wrap:wrap; align-items:center; gap:8px 12px; }
.cr-sched .cr-sched__range{ display:inline-block; font-size:13px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#73022D; background:#F7E9EE; padding:7px 14px; border-radius:999px; }
.cr-sched .cr-sched__count{ display:inline-block; font-size:13px; color:#6B625C; }
.cr-sched .cr-sched__group.is-flash .cr-sched__heading-row{ animation:crSchedFlash 1.8s ease-out; }
@keyframes crSchedFlash{ 0%{ background-color:#FDF0D2; } 100%{ background-color:transparent; } }
.cr-sched .cr-sched__range--tba{ color:#6B4A00; background:#FDF0D2; }
.cr-sched .cr-sched__tba{ padding:18px 8px; border-bottom:1px solid #ECE4DC; }
.cr-sched .cr-sched__tba-text{ margin:0; font-size:14px; line-height:1.5; color:#6B625C; }
.cr-sched .cr-sched__cards{ display:flex; flex-direction:column; }
.cr-sched .cr-sched__city{ display:block; scroll-margin-top:100px; }
.cr-sched .cr-sched__city[hidden]{ display:none !important; }
.cr-sched .cr-sched__city-cards{ display:flex; flex-direction:column; }
.cr-sched .cr-sched__city-heading{ margin:0; padding:26px 8px 10px; font-family:inherit; font-size:12px; font-weight:400; line-height:1.45; letter-spacing:.1em; text-transform:uppercase; color:#1C1C1D; }
.cr-sched .cr-sched__card{ display:block; }
.cr-sched .cr-sched__card[hidden]{ display:none !important; }
.cr-sched .cr-sched__empty{ display:none; padding:40px 0; text-align:center; color:#6B625C; font-size:16px; }
.cr-sched.is-empty .cr-sched__empty{ display:block; }

/* --- A teaching: the accordion row ------------------------------------- */
/* Every rule starts with .cr-sched so the theme and the Elementor kit (h2, h3, h4, button styles) cannot win over the design. */
.cr-sched .cr-row{ border-bottom:1px solid #ECE4DC; }
.cr-sched .cr-row__head{ display:grid; grid-template-columns:var(--cr-date-w,128px) minmax(0,1fr) var(--cr-time-w,210px) var(--cr-icon-col,32px); gap:20px; align-items:center; width:100%; margin:0; padding:18px 8px; border:0; border-radius:0; background:transparent; box-shadow:none; text-align:left; cursor:pointer; font:inherit; color:inherit; line-height:inherit; text-transform:none; letter-spacing:normal; white-space:normal; user-select:auto; transition:background-color .15s ease; }
.cr-sched .cr-row__head:hover, .cr-sched .cr-row__head:focus{ background:#FCF7F2; color:inherit; border:0; }
.cr-sched .cr-row__head:focus-visible{ outline:2px solid #73022D; outline-offset:-2px; }
.cr-sched .cr-row.is-open .cr-row__head{ background:#FBF6EE; }
.cr-sched .cr-row__when{ display:block; font-variant-numeric:tabular-nums; }
.cr-sched .cr-row__date{ display:block; font-size:15px; font-weight:700; color:#73022D; }
.cr-sched .cr-row__days{ display:block; font-size:12.5px; color:#6B625C; }
.cr-sched .cr-row__main{ display:flex; flex-direction:column; gap:4px; min-width:0; }
.cr-sched .cr-row__title{ display:block; font-size:16.5px; font-weight:600; line-height:1.3; color:#1C1C1D; transition:color .15s ease; }
.cr-sched .cr-row__meta{ display:flex; flex-wrap:wrap; align-items:center; gap:6px 10px; }
.cr-sched .cr-row__place{ font-size:13.5px; color:#6B625C; }
.cr-sched .cr-row__time{ font-size:13.5px; font-weight:500; color:#3A3330; font-variant-numeric:tabular-nums; }
.cr-sched .cr-row__time--col{ display:block; text-align:right; }
.cr-sched .cr-row__time--inline{ display:none; align-items:center; gap:6px; }
.cr-sched .cr-row__time-icon{ display:inline-flex; color:#73022D; font-size:13px; line-height:1; }
.cr-sched .cr-row__time-icon svg{ width:1em; height:1em; }
.cr-sched .cr-tag{ display:inline-block; font-size:11px; font-weight:700; line-height:1.4; letter-spacing:.05em; text-transform:uppercase; padding:3px 8px; border-radius:999px; }
.cr-sched .cr-tag--reg{ color:#73022D; background:#F7E9EE; }
.cr-sched .cr-tag--drop{ color:#6B4A00; background:#FDF0D2; }
.cr-sched .cr-tag--live{ color:#0E5A4A; background:#DDF2EC; }
.cr-sched .cr-row__icon{ justify-self:end; display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:50%; border:1.5px solid #73022D; color:#73022D; background:transparent; font-size:12px; line-height:1; transition:background-color .2s ease, color .2s ease, border-color .2s ease, transform .2s ease; }
.cr-sched .cr-row__icon svg{ width:1em; height:1em; fill:currentColor; }
.cr-sched .cr-row__icon i{ font-size:1em; }
.cr-sched .cr-ic{ display:inline-flex; }
.cr-sched .cr-ic--open{ display:none; }
.cr-sched .cr-row.is-open .cr-row__icon{ background:#73022D; color:#FFFFFF; }
.cr-sched .cr-row.is-open .cr-ic--closed{ display:none; }
.cr-sched .cr-row.is-open .cr-ic--open{ display:inline-flex; }

.cr-sched .cr-row__panel{ display:grid; grid-template-rows:0fr; background:#FBF6EE; transition:grid-template-rows .3s ease; }
.cr-sched .cr-row.is-open .cr-row__panel{ grid-template-rows:1fr; }
.cr-sched .cr-row__panel-inner{ min-height:0; overflow:hidden; visibility:hidden; transition:visibility 0s linear .3s; }
.cr-sched .cr-row.is-open .cr-row__panel-inner{ visibility:visible; transition:visibility 0s; }
.cr-sched .cr-row__details{ display:grid; grid-template-columns:repeat(auto-fit, minmax(var(--cr-col-min,220px), 1fr)); gap:22px 36px; padding:22px 32px 26px var(--cr-indent,156px); }
.cr-sched .cr-row__block{ min-width:0; }
.cr-sched .cr-row__label{ margin:0 0 6px; font-family:inherit; font-size:11px; font-weight:700; line-height:1.4; letter-spacing:.08em; text-transform:uppercase; color:#73022D; }
.cr-sched .cr-row__text{ margin:0; font-size:14px; color:#1C1C1D; overflow-wrap:anywhere; }
.cr-sched .cr-row__text + .cr-row__text{ margin-top:0; }
.cr-sched .cr-row__venue{ font-weight:600; }
.cr-sched .cr-row__addr{ color:#3A3330; }
.cr-sched .cr-row__details a:not(.cr-btn){ color:#73022D; text-decoration:underline; text-underline-offset:2px; }
.cr-sched .cr-row__details a:not(.cr-btn):hover{ color:#4A0019; }
.cr-sched .cr-row__block--action{ display:flex; flex-direction:column; align-items:flex-start; gap:8px; }
.cr-sched .cr-row__block--action .cr-row__label{ margin:0; }
.cr-sched .cr-btn{ display:inline-flex; align-items:center; gap:8px; min-height:40px; padding:0 18px; border-radius:8px; font-weight:600; font-size:14px; line-height:1.2; text-decoration:none; transition:background-color .15s ease, color .15s ease; }
.cr-sched .cr-btn--reg{ background:#73022D; color:#FFFFFF; }
.cr-sched .cr-btn--reg:hover, .cr-sched .cr-btn--reg:focus{ background:#4A0019; color:#FFFFFF; }
.cr-sched .cr-btn--live{ background:#DDF2EC; color:#0E5A4A; }
.cr-sched .cr-btn--live:hover, .cr-sched .cr-btn--live:focus{ background:#C8EADF; color:#0E5A4A; }
.cr-sched .cr-btn svg{ width:12px; height:12px; fill:currentColor; }
.cr-sched .cr-row__notes{ grid-column:1 / -1; border-top:1px solid #EADFD3; padding-top:16px; }
.cr-sched .cr-row__notes .cr-row__text{ max-width:72ch; margin-bottom:4px; }

/* Tablet (Elementor's tablet breakpoint) */
@media (max-width:1024px){
	.cr-sched .cr-row__head{ grid-template-columns:var(--cr-date-w,104px) minmax(0,1fr) var(--cr-icon-col,32px); gap:18px; padding:18px 6px; }
	.cr-sched .cr-row__when{ align-self:start; }
	.cr-sched .cr-row__time--col{ display:none; }
	.cr-sched .cr-row__time--inline{ display:inline-flex; }
	.cr-sched .cr-row__details{ grid-template-columns:repeat(auto-fit, minmax(var(--cr-col-min,200px), 1fr)); gap:20px 28px; padding:20px 24px 24px var(--cr-indent,128px); }
	.cr-sched .cr-sched__heading{ font-size:34px; }
}

/* Phone (Elementor's mobile breakpoint) */
@media (max-width:767px){
	.cr-sched{ display:block; }
	.cr-sched .cr-sched__aside{ width:auto; position:static; margin-bottom:24px; }
	.cr-sched .cr-sched__nav{ flex-direction:row; flex-wrap:wrap; gap:4px 16px; }
	.cr-sched .cr-sched__nav-link{ border-left:0; padding:4px 0; }
	.cr-sched .cr-sched__group + .cr-sched__group{ margin-top:40px; }
	.cr-sched .cr-sched__heading-row{ flex-direction:column; align-items:flex-start; gap:8px; padding-bottom:12px; }
	.cr-sched .cr-sched__heading{ font-size:30px; }
	.cr-sched .cr-sched__range{ font-size:12px; padding:5px 11px; }
	.cr-sched .cr-sched__city-heading{ padding:22px 2px 8px; }
	.cr-sched .cr-row__head{ grid-template-columns:minmax(0,1fr) var(--cr-icon-col,32px); gap:5px 12px; align-items:start; padding:16px 2px; }
	.cr-sched .cr-row__when{ grid-column:1; grid-row:1; display:flex; flex-wrap:wrap; align-items:baseline; gap:0 6px; }
	.cr-sched .cr-row__date{ display:inline; font-size:13px; }
	.cr-sched .cr-row__days{ display:inline; font-size:13px; font-weight:700; color:#73022D; }
	.cr-sched .cr-row__days::before{ content:"\00b7"; margin-right:6px; }
	.cr-sched .cr-row__main{ grid-column:1; grid-row:2; gap:5px; }
	.cr-sched .cr-row__title{ font-size:16px; }
	.cr-sched .cr-row__icon{ grid-column:2; grid-row:1 / span 2; }
	.cr-sched .cr-row__details{ display:flex; flex-direction:column; gap:16px; padding:18px 16px 20px; }
	.cr-sched .cr-row__notes{ padding-top:14px; }
}

@media (prefers-reduced-motion:reduce){
	.cr-sched .cr-row__panel, .cr-sched .cr-row__panel-inner, .cr-sched .cr-row__icon, .cr-sched .cr-row__head, .cr-sched .cr-btn{ transition:none; }
}

/* --- Kept from 1.1.x for listing cards used elsewhere (Next teaching band) */
.cr-itinerary__title{ margin:0 0 12px; }
.cr-itinerary__nav{ display:flex; flex-direction:column; }
.cr-itinerary__link{ display:block; text-decoration:none; }
.cr-itinerary__link.is-empty{ opacity:.35; pointer-events:none; }
.cr-itinerary__dates{ display:block; }
.cr-itinerary--inline .cr-itinerary__dates{ display:inline; }
.cr-itinerary__sep{ white-space:pre; }
.cr-itinerary--sticky{ position:sticky; top:24px; }
@media (max-width:767px){
	.cr-itinerary--sticky{ position:static; }
	.cr-itinerary__nav{ flex-direction:row; flex-wrap:wrap; }
	.cr-itinerary--inline .cr-itinerary__nav{ flex-direction:column; flex-wrap:nowrap; }
}
.cr-card__details{ max-height:0; opacity:0; visibility:hidden; overflow:hidden; transition:max-height .3s ease, opacity .25s ease, visibility 0s linear .3s; }
.cr-card__details.is-open{ opacity:1; visibility:visible; transition:max-height .3s ease, opacity .25s ease, visibility 0s; }
.cr-card__inline > .cr-is-blank{ display:none !important; }
.cr-card__inline > .cr-sep::before{ content:"\00b7"; margin-right:.5em; opacity:.55; }
.cr-card__more{ cursor:pointer; }
.cr-card__more .elementor-button-icon, .cr-card__more i, .cr-card__more svg{ transition:transform .25s ease; }
.cr-card__more.is-open .elementor-button-icon, .cr-card__more.is-open i, .cr-card__more.is-open svg{ transform:rotate(180deg); }
body.elementor-editor-active .cr-card__details, body.elementor-editor-preview .cr-card__details{ max-height:none; opacity:1; visibility:visible; overflow:visible; }
CSS;

		$js = <<<'JS'
(function(){
	"use strict";

	function norm(s){ return (s||"").toString().toLowerCase(); }

	function navsFor(root){
		var found = [];
		var inside = root.querySelector(".cr-sched__nav");
		if(inside){ found.push(inside); }
		var id = root.getAttribute("data-schedule");
		if(id){
			Array.prototype.forEach.call(
				document.querySelectorAll('.cr-itinerary[data-schedule="' + id + '"] .cr-itinerary__nav'),
				function(n){ found.push(n); }
			);
		}
		return found;
	}

	function init(root){
		if(!root || root.getAttribute("data-cr-sched-ready")==="1"){ return; }
		root.setAttribute("data-cr-sched-ready","1");

		var groups = Array.prototype.slice.call(root.querySelectorAll(".cr-sched__group"));
		var search = root.querySelector(".cr-sched__search input");
		var sort   = root.querySelector(".cr-sched__sort select");
		var navs   = navsFor(root);
		var main   = root.querySelector(".cr-sched__main");

		function eachLink(groupId, fn){
			navs.forEach(function(n){
				var link = n.querySelector('[data-group="' + groupId + '"]');
				if(link){ fn(link, n); }
			});
		}

		function applySearch(){
			var q = norm(search ? search.value : "").trim();
			var anyVisible = false;

			groups.forEach(function(group){
				if(group.getAttribute("data-tba") === "1"){
					// Not a teaching: shown with the full list, hidden while searching.
					group.hidden = !!q;
					eachLink(group.id, function(link){ link.classList.toggle("is-empty", !!q); });
					return;
				}
				var shown = 0;
				Array.prototype.forEach.call(group.querySelectorAll(".cr-sched__card"), function(card){
					var hit = !q || norm(card.getAttribute("data-search")).indexOf(q) !== -1;
					card.hidden = !hit;
					if(hit){ shown++; }
				});
				Array.prototype.forEach.call(group.querySelectorAll(".cr-sched__city"), function(city){
					var visible = 0;
					Array.prototype.forEach.call(city.querySelectorAll(".cr-sched__card"), function(card){
						if(!card.hidden){ visible++; }
					});
					city.hidden = visible === 0;
				});
				group.hidden = shown === 0;
				if(shown){ anyVisible = true; }

				var counter = group.querySelector(".cr-sched__count");
				if(counter){
					var tpl = shown === 1
						? (counter.getAttribute("data-template-one") || counter.getAttribute("data-template"))
						: counter.getAttribute("data-template");
					counter.textContent = (tpl || "%d").replace("%d", shown);
				}
				eachLink(group.id, function(link){ link.classList.toggle("is-empty", shown === 0); });
			});

			root.classList.toggle("is-empty", !anyVisible);
		}

		function num(el, attr){ return parseInt(el.getAttribute(attr) || "0", 10); }

		/* A "to be announced" block is not in the Schedule data, so a separate
		   Teaching Itinerary widget cannot know about it. Add its link here,
		   then put every link in the order of the blocks on the page. */
		groups.forEach(function(group){
			if(group.getAttribute("data-tba") !== "1" || group.getAttribute("data-nav") !== "1"){ return; }
			navs.forEach(function(n){
				if(n.querySelector('[data-group="' + group.id + '"]')){ return; }
				var it   = n.classList.contains("cr-itinerary__nav");
				var link = document.createElement("a");
				link.className = it ? "cr-itinerary__link" : "cr-sched__nav-link";
				link.href = "#" + group.id;
				link.setAttribute("data-group", group.id);
				var label = document.createElement("span");
				label.className = it ? "cr-itinerary__label" : "cr-sched__nav-label";
				label.textContent = group.getAttribute("data-country") || "";
				link.appendChild(label);
				var datesClass = it ? "cr-itinerary__dates" : "cr-sched__nav-dates";
				if(n.querySelector("." + datesClass) && group.getAttribute("data-dates")){
					var dates = document.createElement("span");
					dates.className = datesClass;
					dates.textContent = group.getAttribute("data-dates");
					link.appendChild(dates);
				}
				n.appendChild(link);
			});
		});
		groups.forEach(function(group){
			eachLink(group.id, function(link, n){ n.appendChild(link); });
		});

		function applySort(){
			if(!sort || !main){ return; }
			var mode = sort.value;

			groups.forEach(function(group){
				Array.prototype.forEach.call(group.querySelectorAll('[data-sort="cards"]'), function(wrap){
					var items = Array.prototype.slice.call(wrap.children);
					items.sort(function(a,b){
						if(mode === "date_desc"){ return num(b,"data-date") - num(a,"data-date"); }
						return num(a,"data-date") - num(b,"data-date");
					});
					items.forEach(function(item){ wrap.appendChild(item); });
				});
				Array.prototype.forEach.call(group.querySelectorAll('[data-sort="cities"]'), function(wrap){
					var blocks = Array.prototype.slice.call(wrap.children);
					blocks.sort(function(a,b){
						if(mode === "date_desc"){ return num(b,"data-last") - num(a,"data-last"); }
						return num(a,"data-first") - num(b,"data-first");
					});
					blocks.forEach(function(block){ wrap.appendChild(block); });
				});
			});

			var ordered = groups.slice();
			ordered.sort(function(a,b){
				if(mode === "country"){
					return (a.getAttribute("data-country")||"").localeCompare(b.getAttribute("data-country")||"");
				}
				if(mode === "date_desc"){ return num(b,"data-last") - num(a,"data-last"); }
				return num(a,"data-first") - num(b,"data-first");
			});
			var empty = root.querySelector(".cr-sched__empty");
			ordered.forEach(function(group){
				if(empty && empty.parentNode === main){ main.insertBefore(group, empty); } else { main.appendChild(group); }
			});
			ordered.forEach(function(group){
				eachLink(group.id, function(link, n){ n.appendChild(link); });
			});
		}

		if(search){
			search.addEventListener("input", applySearch);
			search.addEventListener("search", applySearch);
		}
		if(sort){ sort.addEventListener("change", applySort); }

		navs.forEach(function(n){
			n.addEventListener("click", function(e){
				var link = e.target.closest(".cr-sched__nav-link, .cr-itinerary__link");
				if(!link){ return; }
				var target = document.getElementById(link.getAttribute("data-group"));
				if(!target){ return; }
				e.preventDefault();
				target.scrollIntoView({ behavior:"smooth", block:"start" });
				history.replaceState(null, "", "#" + target.id);
			});
		});

		if(navs.length && window.IntersectionObserver){
			var seen = new IntersectionObserver(function(entries){
				entries.forEach(function(entry){
					if(!entry.isIntersecting){ return; }
					navs.forEach(function(n){
						Array.prototype.forEach.call(
							n.querySelectorAll(".cr-sched__nav-link, .cr-itinerary__link"),
							function(l){ l.classList.remove("is-current"); }
						);
					});
					eachLink(entry.target.id, function(link){ link.classList.add("is-current"); });
				});
			}, { rootMargin:"-20% 0px -70% 0px" });
			groups.forEach(function(group){ seen.observe(group); });
		}

		applySearch();
		if(sort && sort.value !== "date_asc"){ applySort(); }

		if(window.location.hash){
			var deep = document.getElementById(window.location.hash.slice(1));
			if(deep && root.contains(deep)){
				setTimeout(function(){ deep.scrollIntoView({ block:"start" }); }, 200);
			}
		}
	}

	/* --- Accordion rows: one listener for every row on the page ---------- */
	function setRow(row, open){
		row.classList.toggle("is-open", open);
		var head = row.querySelector(".cr-row__head");
		if(head){ head.setAttribute("aria-expanded", open ? "true" : "false"); }
	}

	document.addEventListener("click", function(e){
		var t = e.target;
		if(!t || !t.closest){ return; }

		var head = t.closest(".cr-row__head");
		if(head){
			var row = head.closest(".cr-row");
			if(!row){ return; }
			var open = !row.classList.contains("is-open");
			var root = row.closest(".cr-sched");
			if(open && root && root.getAttribute("data-single") === "1"){
				Array.prototype.forEach.call(root.querySelectorAll(".cr-row.is-open"), function(other){
					if(other !== row){ setRow(other, false); }
				});
			}
			setRow(row, open);
			return;
		}

		/* Listing cards used outside this widget (kept from 1.1.x) */
		var btn = t.closest(".cr-card__more");
		if(!btn){ return; }
		e.preventDefault();
		var panel = panelFor(btn);
		if(!panel){ return; }
		setDetails(panel, btn, !panel.classList.contains("is-open"));
	});

	function panelFor(btn){
		var scope = btn.parentElement;
		while(scope){
			var found = scope.querySelector(".cr-card__details");
			if(found){ return found; }
			scope = scope.parentElement;
		}
		return null;
	}

	function setDetails(panel, btn, open){
		if(open){
			panel.classList.add("is-open");
			panel.style.maxHeight = panel.scrollHeight + "px";
			panel.addEventListener("transitionend", function done(ev){
				if(ev.propertyName !== "max-height"){ return; }
				panel.removeEventListener("transitionend", done);
				if(panel.classList.contains("is-open")){ panel.style.maxHeight = "none"; }
			});
		} else {
			panel.style.maxHeight = panel.scrollHeight + "px";
			void panel.offsetHeight;
			panel.classList.remove("is-open");
			panel.style.maxHeight = "0px";
		}
		btn.classList.toggle("is-open", open);
		var control = ( btn.matches && btn.matches("a,button") ) ? btn : btn.querySelector("a,button");
		if(control){ control.setAttribute("aria-expanded", open ? "true" : "false"); }
		var holder = btn.hasAttribute("data-open-text") ? btn : control;
		if(holder && holder.getAttribute("data-open-text")){
			var label = ( control && control.querySelector(".elementor-button-text") ) || control || btn;
			var swap  = holder.getAttribute("data-open-text");
			holder.setAttribute("data-open-text", label.textContent);
			label.textContent = swap;
		}
	}

	function inlineRows(scope){
		var rows = (scope || document).querySelectorAll(".cr-card__inline");
		Array.prototype.forEach.call(rows, function(row){
			var first = true;
			Array.prototype.forEach.call(row.children, function(kid){
				var blank = !kid.textContent.replace(/\s+/g, "");
				kid.classList.toggle("cr-is-blank", blank);
				kid.classList.remove("cr-sep");
				if(blank){ return; }
				if(!first){ kid.classList.add("cr-sep"); }
				first = false;
			});
		});
	}

	function boot(){
		Array.prototype.forEach.call(document.querySelectorAll(".cr-sched"), init);
		inlineRows(document);
	}

	if(document.readyState === "loading"){
		document.addEventListener("DOMContentLoaded", boot);
	} else {
		boot();
	}

	if(window.jQuery){
		jQuery(window).on("elementor/frontend/init", function(){
			if(window.elementorFrontend && elementorFrontend.hooks){
				elementorFrontend.hooks.addAction("frontend/element_ready/cr-teaching-schedule.default", function($scope){
					init($scope[0].querySelector(".cr-sched"));
				});
				elementorFrontend.hooks.addAction("frontend/element_ready/global", function($scope){
					inlineRows($scope[0]);
				});
			}
		});
	}
})();
JS;

		return array(
			'css' => $css,
			'js'  => $js,
		);
	}
}

if ( ! function_exists( 'cr_globe_css' ) ) {
	/** The Teaching Globe's built-in design. The Style tab writes stronger rules over it. */
	function cr_globe_css() {
		return <<<'CSS'
.cr-globe{ --crg-size:560px; display:grid; grid-template-columns:minmax(0,1fr) min(var(--crg-size), 100%); grid-template-areas:"head visual" "list visual"; column-gap:56px; row-gap:22px; align-content:center; align-items:start; font-family:Inter, system-ui, -apple-system, "Segoe UI", sans-serif; font-size:14px; line-height:1.45; color:#1C1C1D; }
.cr-globe *, .cr-globe *::before, .cr-globe *::after{ box-sizing:border-box; }
.cr-globe.cr-globe--left{ grid-template-columns:min(var(--crg-size), 100%) minmax(0,1fr); grid-template-areas:"visual head" "visual list"; }
.cr-globe.cr-globe--stack{ grid-template-columns:minmax(0,1fr); grid-template-areas:"head" "visual" "list"; }
.cr-globe .cr-globe__head{ grid-area:head; display:flex; flex-direction:column; gap:22px; align-self:end; min-width:0; }
.cr-globe .cr-globe__eyebrow{ font-size:12px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:#73022D; }
.cr-globe .cr-globe__title{ margin:0; font-family:Marcellus, Georgia, serif; font-weight:400; font-size:52px; line-height:1.08; color:#73022D; }
.cr-globe .cr-globe__intro{ margin:0; max-width:46ch; font-size:16px; color:#3A3330; }
.cr-globe .cr-globe__list{ grid-area:list; display:flex; flex-direction:column; border-top:1px solid #ECE4DC; align-self:start; min-width:0; }
.cr-globe .cr-globe__item{ --crg-dot:10px; display:grid; grid-template-columns:22px minmax(0,1fr) auto; gap:12px; align-items:center; padding:11px 4px; border-bottom:1px solid #ECE4DC; text-decoration:none; color:#1C1C1D; transition:background-color .15s ease, color .15s ease; }
.cr-globe .cr-globe__item:hover, .cr-globe .cr-globe__item:focus{ background-color:#FCF7F2; color:#1C1C1D; }
.cr-globe .cr-globe__item:focus-visible{ outline:2px solid #73022D; outline-offset:-2px; }
.cr-globe .cr-globe__item.is-next, .cr-globe .cr-globe__item.is-now{ background-color:#FCF7F2; }
.cr-globe .cr-globe__item.is-past{ color:#9A8F87; }
.cr-globe .cr-globe__name{ font-weight:600; min-width:0; }
.cr-globe .cr-globe__dates{ font-variant-numeric:tabular-nums; color:#6B625C; text-align:right; }
.cr-globe .cr-globe__item.is-next .cr-globe__dates, .cr-globe .cr-globe__item.is-now .cr-globe__dates{ color:#73022D; font-weight:600; }
.cr-globe .cr-globe__item.is-tba .cr-globe__dates{ color:#6B4A00; font-size:13px; }
.cr-globe .cr-globe__dot{ display:block; justify-self:center; width:var(--crg-dot, 10px); height:var(--crg-dot, 10px); border-radius:50%; background:#73022D; }
.cr-globe .is-next > .cr-globe__dot, .cr-globe .is-now > .cr-globe__dot, .cr-globe .cr-globe__next > .cr-globe__dot{ background:#D99400; box-shadow:0 0 0 4px #F7E3B5; }
.cr-globe .is-tba > .cr-globe__dot{ background:transparent; border:1.5px dashed #B98A2E; }
.cr-globe .is-past > .cr-globe__dot{ background:#CDBFB2; }
.cr-globe .cr-globe__badge{ display:inline-block; margin-left:6px; font-size:11px; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#6B4A00; background:#FDF0D2; padding:2px 7px; border-radius:999px; vertical-align:1px; }
.cr-globe .cr-globe__visual{ grid-area:visual; display:flex; flex-direction:column; align-items:center; gap:8px; min-width:0; }
.cr-globe .cr-globe__stage{ --crg-ocean:#FBF6EE; --crg-ocean-edge:#F1E6D8; --crg-land:#E7DDD1; --crg-border:#FFFFFF; --crg-grid:#EADFD3; --crg-visit:#73022D; --crg-past:#CDBFB2; --crg-next:#D99400; --crg-tba:#F3E3C3; --crg-tba-line:#B98A2E; --crg-line:#73022D; --crg-rim:#E2D4C3; --crg-line-width:1.6; --crg-fade:.7; --crg-fade-width:.22; position:relative; width:100%; max-width:var(--crg-size); aspect-ratio:1 / 1; }
.cr-globe .cr-globe__canvas{ position:absolute; inset:0; width:100%; height:100%; display:block; cursor:grab; touch-action:pan-y; }
.cr-globe .cr-globe__canvas.is-over{ cursor:pointer; }
.cr-globe .cr-globe__canvas.is-dragging{ cursor:grabbing; }
.cr-globe .cr-globe__card{ position:absolute; left:0; top:0; z-index:2; width:228px; max-width:80%; padding:14px 16px; background:#FFFFFF; border:1px solid #EADFD3; border-radius:12px; box-shadow:0 10px 30px rgba(74,0,25,.12); display:flex; flex-direction:column; gap:4px; }
.cr-globe .cr-globe__card[hidden], .cr-globe .cr-globe__card [hidden]{ display:none; }
.cr-globe .cr-globe__card-eyebrow{ font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:#6B4A00; }
.cr-globe .cr-globe__card-name{ font-family:Marcellus, Georgia, serif; font-size:22px; line-height:1.15; color:#73022D; }
.cr-globe .cr-globe__card-dates{ font-size:13px; color:#3A3330; }
.cr-globe .cr-globe__card-link{ margin-top:4px; font-size:13px; font-weight:600; color:#73022D; text-decoration:underline; text-underline-offset:2px; }
.cr-globe .cr-globe__card-link:hover{ color:#4A0019; }
.cr-globe .cr-globe__hint{ margin:0; text-align:center; font-size:12.5px; color:#6B625C; }
.cr-globe .cr-globe__next{ display:none; }
.cr-globe.cr-globe--no-map .cr-globe__stage, .cr-globe.cr-globe--no-map .cr-globe__hint{ display:none; }
@media (max-width:1024px){
	.cr-globe{ --crg-size:420px; column-gap:36px; }
	.cr-globe .cr-globe__title{ font-size:40px; }
}
@media (max-width:767px){
	.cr-globe, .cr-globe.cr-globe--left, .cr-globe.cr-globe--stack{ --crg-size:280px; grid-template-columns:minmax(0,1fr); grid-template-areas:"head" "visual" "list"; row-gap:16px; }
	.cr-globe .cr-globe__head{ gap:14px; align-self:start; }
	.cr-globe .cr-globe__title{ font-size:32px; line-height:1.1; }
	.cr-globe .cr-globe__intro{ font-size:15px; }
	.cr-globe .cr-globe__hint{ display:none; }
	.cr-globe .cr-globe__visual{ gap:16px; }
	.cr-globe .cr-globe__next{ display:flex; align-items:center; gap:12px; width:100%; padding:12px 14px; background:#FCF7F2; border:1px solid #EADFD3; border-radius:12px; text-decoration:none; color:#1C1C1D; }
	.cr-globe .cr-globe__next > .cr-globe__dot{ flex:0 0 auto; width:12px; height:12px; }
	.cr-globe .cr-globe__next-text{ display:flex; flex-direction:column; gap:1px; min-width:0; flex:1 1 auto; }
	.cr-globe .cr-globe__next-label{ font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:#6B4A00; }
	.cr-globe .cr-globe__next-name{ font-weight:600; }
	.cr-globe .cr-globe__next-link{ flex:0 0 auto; font-size:13px; font-weight:600; color:#73022D; }
	.cr-globe .cr-globe__list{ flex-direction:row; gap:8px; overflow-x:auto; border-top:0; padding-bottom:4px; }
	.cr-globe .cr-globe__item{ display:inline-flex; flex:0 0 auto; padding:7px 12px; border:0; border-radius:999px; background-color:#F7E9EE; color:#73022D; font-size:13px; font-weight:600; }
	.cr-globe .cr-globe__item:hover, .cr-globe .cr-globe__item:focus{ background-color:#EED5DE; color:#73022D; }
	.cr-globe .cr-globe__item .cr-globe__dot, .cr-globe .cr-globe__item .cr-globe__dates, .cr-globe .cr-globe__item .cr-globe__badge{ display:none; }
	.cr-globe .cr-globe__item.is-next, .cr-globe .cr-globe__item.is-now{ background-color:#73022D; color:#FFFFFF; }
	.cr-globe .cr-globe__item.is-tba{ background-color:transparent; border:1.5px dashed #B98A2E; color:#6B4A00; padding:6px 11px; }
	.cr-globe .cr-globe__item.is-past{ opacity:.6; }
}
@media (prefers-reduced-motion:reduce){ .cr-globe .cr-globe__item{ transition:none; } }
CSS;
	}
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$a = cr_sched_assets();

		wp_register_style( 'cr-sched', false, array(), CR_TEACHING_SCHEDULE_VERSION );
		wp_enqueue_style( 'cr-sched' );
		wp_add_inline_style( 'cr-sched', $a['css'] );

		wp_register_script( 'cr-sched', false, array(), CR_TEACHING_SCHEDULE_VERSION, true );
		wp_enqueue_script( 'cr-sched' );
		wp_add_inline_script( 'cr-sched', $a['js'] );

		// The two fonts of the approved design. Only enqueued by a widget that
		// asks for them (the "Load the design fonts" switch).
		wp_register_style( 'cr-sched-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Marcellus&display=swap', array(), null );

		// The Teaching Globe. Registered here, loaded only on pages that use it.
		wp_register_script( 'cr-globe-lib', plugins_url( 'assets/globe/geo-lib.js', CR_TEACHING_SCHEDULE_FILE ), array(), CR_TEACHING_SCHEDULE_VERSION, true );
		wp_register_script( 'cr-globe', plugins_url( 'assets/globe/globe.js', CR_TEACHING_SCHEDULE_FILE ), array( 'cr-globe-lib' ), CR_TEACHING_SCHEDULE_VERSION, true );
		wp_register_style( 'cr-globe', false, array(), CR_TEACHING_SCHEDULE_VERSION );
		wp_add_inline_style( 'cr-globe', cr_globe_css() );
	},
	20
);

/* ========================================================================== *
 * 1b. SHARED READING OF THE SCHEDULE
 *
 * The list widget and the itinerary widget must group the rows identically,
 * or their anchors would not match. Both go through these.
 * ========================================================================== */

if ( ! function_exists( 'cr_sched_rows' ) ) {
	/**
	 * The rows of the Schedule content type, through a Query Builder query.
	 * JetEngine returns each CCT row as an object whose properties are the
	 * CCT's columns (topic, start_date, location, city, ...).
	 */
	function cr_sched_rows( $query_id ) {

		cr_sched_tag_page();

		$query_id = absint( $query_id );

		if ( ! $query_id || ! class_exists( '\Jet_Engine\Query_Builder\Manager' ) ) {
			return array();
		}

		try {
			$query = \Jet_Engine\Query_Builder\Manager::instance()->get_query_by_id( $query_id );

			if ( ! $query || ! method_exists( $query, 'get_items' ) ) {
				return array();
			}

			$items = $query->get_items();

			return is_array( $items ) ? $items : array();

		} catch ( \Throwable $e ) {
			cr_sched_catch_throwable( 'rows', $e );
			return array();
		}
	}
}

if ( ! function_exists( 'cr_sched_value' ) ) {
	function cr_sched_value( $item, $key ) {

		if ( is_object( $item ) && isset( $item->$key ) ) {
			return $item->$key;
		}

		if ( is_array( $item ) && isset( $item[ $key ] ) ) {
			return $item[ $key ];
		}

		return '';
	}
}

if ( ! function_exists( 'cr_sched_text' ) ) {
	/** A field as a trimmed string, whatever shape it arrives in. */
	function cr_sched_text( $item, $key ) {
		$value = cr_sched_value( $item, $key );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}

if ( ! function_exists( 'cr_sched_country' ) ) {
	function cr_sched_country( $item, $fallback ) {

		$raw = cr_sched_value( $item, 'location' );

		if ( is_array( $raw ) ) {
			$raw = reset( $raw );
		}

		if ( is_numeric( $raw ) && (int) $raw > 0 ) {
			$term = get_term( (int) $raw );
			if ( $term && ! is_wp_error( $term ) ) {
				return $term->name;
			}
		}

		if ( is_string( $raw ) && '' !== $raw ) {
			return $raw;
		}

		return $fallback;
	}
}

if ( ! function_exists( 'cr_sched_group_label' ) ) {
	function cr_sched_group_label( $item, $group_by, $other ) {

		if ( 'month' === $group_by ) {
			$start = (int) cr_sched_value( $item, 'start_date' );
			return $start ? wp_date( 'F Y', $start ) : __( 'Date to be confirmed', 'cr-teaching-schedule' );
		}

		if ( 'none' === $group_by ) {
			return '';
		}

		return cr_sched_country( $item, $other );
	}
}

if ( ! function_exists( 'cr_sched_runs' ) ) {
	/**
	 * Split date-ordered items into consecutive runs of the same label, so a
	 * country visited twice in one year keeps two separate blocks, each in its
	 * own place in the calendar.
	 */
	function cr_sched_runs( $items, $labeller ) {

		$runs = array();
		$seen = array();
		$prev = null;
		$key  = null;

		foreach ( $items as $item ) {

			$start = (int) cr_sched_value( $item, 'start_date' );
			$end   = (int) cr_sched_value( $item, 'end_date' );
			$label = call_user_func( $labeller, $item );
			$until = ( $end > $start ) ? $end : $start;

			if ( null === $prev || $label !== $prev ) {

				$slug = $label ? sanitize_title( $label ) : 'all';

				$seen[ $slug ] = isset( $seen[ $slug ] ) ? $seen[ $slug ] + 1 : 1;
				$key           = ( 1 === $seen[ $slug ] ) ? $slug : $slug . '-' . $seen[ $slug ];

				$runs[ $key ] = array(
					'label' => $label,
					'first' => $start ? $start : PHP_INT_MAX,
					'last'  => $until,
					'items' => array(),
				);

				$prev = $label;
			}

			if ( $start && $start < $runs[ $key ]['first'] ) {
				$runs[ $key ]['first'] = $start;
			}

			if ( $until > $runs[ $key ]['last'] ) {
				$runs[ $key ]['last'] = $until;
			}

			$runs[ $key ]['items'][] = $item;
		}

		return $runs;
	}
}

if ( ! function_exists( 'cr_sched_date_range' ) ) {
	/**
	 * A visit's dates: "Jul 4", "Jul 1 – 23", "Feb 28 – Mar 3",
	 * "Dec 30, 2026 – Jan 4, 2027". The year is left off within the current
	 * year and added as soon as it is not.
	 */
	function cr_sched_date_range( $first, $last, $month = 'M', $with_year = true ) {

		$first = (int) $first;
		$last  = (int) $last;

		if ( ! $first || PHP_INT_MAX === $first ) {
			return '';
		}

		if ( ! $last || $last < $first ) {
			$last = $first;
		}

		$dash       = html_entity_decode( '&#8211;', ENT_QUOTES, 'UTF-8' );
		$same_day   = wp_date( 'Y-m-d', $first ) === wp_date( 'Y-m-d', $last );
		$same_month = wp_date( 'Y-m', $first ) === wp_date( 'Y-m', $last );
		$same_year  = wp_date( 'Y', $first ) === wp_date( 'Y', $last );
		$current    = wp_date( 'Y' ) === wp_date( 'Y', $first );

		$suffix = ( $same_year && ( $current || ! $with_year ) ) ? '' : ', Y';

		if ( $same_day ) {
			return wp_date( $month . ' j' . $suffix, $first );
		}

		if ( $same_month ) {
			return wp_date( $month . ' j', $first ) . ' ' . $dash . ' ' . wp_date( 'j' . $suffix, $last );
		}

		if ( $same_year ) {
			return wp_date( $month . ' j', $first ) . ' ' . $dash . ' ' . wp_date( $month . ' j' . $suffix, $last );
		}

		return wp_date( $month . ' j, Y', $first ) . ' ' . $dash . ' ' . wp_date( $month . ' j, Y', $last );
	}
}

if ( ! function_exists( 'cr_sched_journey_dates' ) ) {
	/**
	 * Journey dates set by hand: Settings > Teaching journeys, one line per
	 * country, "USA | 2027-02-10 | 2027-03-30". They replace the dates worked
	 * out from the teachings (first start to last end) for that country's
	 * heading, itinerary link and globe entry, so a visit can show the whole
	 * stay and not only the days with a teaching. Returns
	 * lowercase label => array( first, last ) as timestamps.
	 */
	function cr_sched_journey_dates( $text = null ) {

		if ( null === $text ) {
			$text = function_exists( 'get_option' ) ? (string) get_option( 'cr_sched_journey_dates', '' ) : '';
		}

		$tz  = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
		$out = array();

		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {

			$parts = array_map( 'trim', explode( '|', $line ) );

			if ( count( $parts ) < 2 || '' === $parts[0] ) {
				continue;
			}

			$from = DateTimeImmutable::createFromFormat( '!Y-m-d', $parts[1], $tz );
			$to   = ( isset( $parts[2] ) && '' !== $parts[2] ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $parts[2], $tz ) : $from;

			if ( ! $from || ! $to ) {
				continue;
			}

			$first = $from->getTimestamp();
			$last  = max( $first, $to->getTimestamp() );

			$out[ strtolower( $parts[0] ) ] = array( $first, $last );
		}

		return $out;
	}
}

if ( ! function_exists( 'cr_sched_apply_journey_dates' ) ) {
	/** Puts the hand-set journey dates onto the matching groups. */
	function cr_sched_apply_journey_dates( $groups, $dates = null ) {

		$dates = ( null === $dates ) ? cr_sched_journey_dates() : $dates;

		if ( empty( $dates ) ) {
			return $groups;
		}

		foreach ( $groups as $key => $group ) {
			$label = strtolower( trim( (string) ( isset( $group['label'] ) ? $group['label'] : '' ) ) );
			if ( '' !== $label && isset( $dates[ $label ] ) ) {
				$groups[ $key ]['first'] = $dates[ $label ][0];
				$groups[ $key ]['last']  = $dates[ $label ][1];
			}
		}

		return $groups;
	}
}

if ( ! function_exists( 'cr_sched_group_rows' ) ) {
	function cr_sched_group_rows( $items, $group_by, $other, $sub_group_by = 'none' ) {

		$items = array_values( (array) $items );

		usort( $items, function ( $a, $b ) {

			$x = (int) cr_sched_value( $a, 'start_date' );
			$y = (int) cr_sched_value( $b, 'start_date' );

			if ( ! $x ) { $x = PHP_INT_MAX; }
			if ( ! $y ) { $y = PHP_INT_MAX; }

			return $x <=> $y;
		} );

		$groups = cr_sched_runs( $items, function ( $item ) use ( $group_by, $other ) {
			return cr_sched_group_label( $item, $group_by, $other );
		} );

		if ( 'country' === $group_by ) {
			$groups = cr_sched_apply_journey_dates( $groups );
		}

		if ( 'city' === $sub_group_by ) {
			foreach ( $groups as $key => $group ) {
				$groups[ $key ]['cities'] = cr_sched_runs( $group['items'], function ( $item ) {
					return trim( (string) cr_sched_value( $item, 'city' ) );
				} );
			}
		}

		return $groups;
	}
}

if ( ! function_exists( 'cr_sched_tba_groups' ) ) {
	/**
	 * The "to be announced" blocks as groups, each with the date that
	 * places it in the year (or the very end when no date is given).
	 */
	function cr_sched_tba_groups( $s ) {

		$out = array();

		if ( empty( $s['tba_items'] ) || ! is_array( $s['tba_items'] ) ) {
			return $out;
		}

		foreach ( $s['tba_items'] as $i => $row ) {

			$title = isset( $row['tba_title'] ) ? trim( (string) $row['tba_title'] ) : '';

			if ( '' === $title ) {
				continue;
			}

			$when = ! empty( $row['tba_date'] ) ? strtotime( (string) $row['tba_date'] . ' UTC' ) : false;
			$at   = $when ? (int) $when : 4102444800; // no date: after everything (year 2100)

			$key = 'tba-' . sanitize_title( $title );
			if ( isset( $out[ $key ] ) ) {
				$key .= '-' . ( $i + 1 );
			}

			$out[ $key ] = array(
				'tba'   => true,
				'label' => $title,
				'badge' => isset( $row['tba_badge'] ) ? trim( (string) $row['tba_badge'] ) : '',
				'text'  => isset( $row['tba_text'] ) ? trim( (string) $row['tba_text'] ) : '',
				'nav'   => isset( $row['tba_nav'] ) && 'yes' === $row['tba_nav'],
				'first' => $at,
				'last'  => $at,
				'items' => array(),
			);
		}

		uasort( $out, function ( $a, $b ) {
			return $a['first'] <=> $b['first'];
		} );

		return $out;
	}
}

if ( ! function_exists( 'cr_sched_merge_tba' ) ) {
	/** Put the "to be announced" groups among the real ones, by date. */
	function cr_sched_merge_tba( $groups, $tba ) {

		if ( ! $tba ) {
			return $groups;
		}

		$merged = array();

		foreach ( $groups as $key => $group ) {
			$start = ( PHP_INT_MAX === $group['first'] ) ? PHP_INT_MAX - 1 : (int) $group['first'];
			foreach ( $tba as $tkey => $t ) {
				if ( $t['first'] < $start ) {
					$merged[ $tkey ] = $t;
					unset( $tba[ $tkey ] );
				}
			}
			$merged[ $key ] = $group;
		}

		foreach ( $tba as $tkey => $t ) {
			$merged[ $tkey ] = $t;
		}

		return $merged;
	}
}

if ( ! function_exists( 'cr_sched_find_schedule' ) ) {
	/** The saved settings of the first Teaching Schedule widget in an Elementor tree, or null. */
	function cr_sched_find_schedule( $elements ) {

		foreach ( (array) $elements as $element ) {

			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'] ) && 'cr-teaching-schedule' === $element['widgetType'] ) {
				return ( isset( $element['settings'] ) && is_array( $element['settings'] ) ) ? $element['settings'] : array();
			}

			$found = empty( $element['elements'] ) ? null : cr_sched_find_schedule( $element['elements'] );

			if ( null !== $found ) {
				return $found;
			}
		}

		return null;
	}
}

if ( ! function_exists( 'cr_sched_page_settings' ) ) {
	/**
	 * What the Teaching Schedule widget on another page is set to, so that a
	 * list elsewhere shows the same query and the same tours to be announced.
	 * These are the raw saved settings: Elementor leaves out a value that was
	 * never changed, so the defaults that matter are put back here.
	 */
	function cr_sched_page_settings( $post_id ) {

		$post_id = absint( $post_id );

		if ( ! $post_id || ! class_exists( '\Elementor\Plugin' ) || 'publish' !== get_post_status( $post_id ) ) {
			return array();
		}

		try {
			$document = \Elementor\Plugin::$instance->documents->get( $post_id );
			$settings = $document ? cr_sched_find_schedule( $document->get_elements_data() ) : null;
		} catch ( \Throwable $e ) {
			cr_sched_catch_throwable( 'page-settings', $e );
			return array();
		}

		if ( null === $settings ) {
			return array();
		}

		if ( ! empty( $settings['tba_items'] ) && is_array( $settings['tba_items'] ) ) {
			foreach ( $settings['tba_items'] as $i => $row ) {
				$settings['tba_items'][ $i ] = array_merge(
					array(
						'tba_title' => __( 'Europe', 'cr-teaching-schedule' ),
						'tba_badge' => __( 'Dates to be announced', 'cr-teaching-schedule' ),
						'tba_nav'   => 'yes',
					),
					(array) $row
				);
			}
		}

		return $settings;
	}
}

/* ========================================================================== *
 * 1b. KEEPING CACHED PAGES FRESH
 *
 * Pages that show the schedule carry the LiteSpeed tag cr_sched. When a
 * teaching, the journey dates or an Elementor page is saved, every page with
 * that tag is rebuilt on its next visit. Without LiteSpeed these do nothing.
 * ========================================================================== */

if ( ! function_exists( 'cr_sched_tag_page' ) ) {
	function cr_sched_tag_page() {
		do_action( 'litespeed_tag_add', 'cr_sched' );
	}
}

if ( ! function_exists( 'cr_sched_purge_pages' ) ) {
	function cr_sched_purge_pages() {
		do_action( 'litespeed_purge', 'cr_sched' );
	}
}

foreach ( array( 'created-item', 'updated-item', 'delete-item' ) as $cr_sched_event ) {
	add_action( 'jet-engine/custom-content-types/' . $cr_sched_event . '/schedule', 'cr_sched_purge_pages', 10, 0 );
}
unset( $cr_sched_event );

add_action( 'update_option_cr_sched_journey_dates', 'cr_sched_purge_pages', 10, 0 );
add_action( 'elementor/document/after_save', 'cr_sched_purge_pages', 10, 0 );

/* ========================================================================== *
 * 1c. HOW ONE TEACHING IS WRITTEN OUT
 *
 * Plain functions, so they can be tested on their own.
 * ========================================================================== */

if ( ! function_exists( 'cr_sched_day_span' ) ) {
	/** Calendar days between two timestamps, in the site's timezone (0 = same day). */
	function cr_sched_day_span( $start, $end ) {

		$start = (int) $start;
		$end   = (int) $end;

		if ( ! $start || ! $end || $end <= $start ) {
			return 0;
		}

		$a = strtotime( wp_date( 'Y-m-d', $start ) . ' 00:00:00 UTC' );
		$b = strtotime( wp_date( 'Y-m-d', $end ) . ' 00:00:00 UTC' );

		return ( $a && $b && $b > $a ) ? (int) round( ( $b - $a ) / DAY_IN_SECONDS ) : 0;
	}
}

if ( ! function_exists( 'cr_sched_short_dates' ) ) {
	/** "Mar 8", "Mar 6 – 7", "May 3 – Jun 25": a teaching's own dates, no year. */
	function cr_sched_short_dates( $start, $end ) {

		$start = (int) $start;
		$end   = (int) $end;

		if ( ! $start ) {
			return '';
		}

		$dash = html_entity_decode( '&#8211;', ENT_QUOTES, 'UTF-8' );

		if ( ! cr_sched_day_span( $start, $end ) ) {
			return wp_date( 'M j', $start );
		}

		if ( wp_date( 'Y-m', $start ) === wp_date( 'Y-m', $end ) ) {
			return wp_date( 'M j', $start ) . ' ' . $dash . ' ' . wp_date( 'j', $end );
		}

		return wp_date( 'M j', $start ) . ' ' . $dash . ' ' . wp_date( 'M j', $end );
	}
}

if ( ! function_exists( 'cr_sched_weekdays' ) ) {
	/**
	 * The weekdays a teaching falls on. Short: "Monday", "Sat & Sun",
	 * "Fri – Sun". Long: "Monday", "Saturday & Sunday", "Friday to Sunday".
	 */
	function cr_sched_weekdays( $start, $end, $long = false ) {

		$start = (int) $start;

		if ( ! $start ) {
			return '';
		}

		$span = cr_sched_day_span( $start, $end );

		if ( ! $span ) {
			return wp_date( 'l', $start );
		}

		$fmt = $long ? 'l' : 'D';
		$a   = wp_date( $fmt, $start );
		$b   = wp_date( $fmt, (int) $end );

		if ( 1 === $span ) {
			return $a . ' & ' . $b;
		}

		return $long ? $a . ' ' . __( 'to', 'cr-teaching-schedule' ) . ' ' . $b : $a . ' ' . html_entity_decode( '&#8211;', ENT_QUOTES, 'UTF-8' ) . ' ' . $b;
	}
}

if ( ! function_exists( 'cr_sched_times' ) ) {
	/** "19:00-21:00" written with an en dash and spaces: "19:00 – 21:00". */
	function cr_sched_times( $text ) {
		$dash = html_entity_decode( '&#8211;', ENT_QUOTES, 'UTF-8' );
		$days = '(?:Mon|Tue|Wed|Thu|Fri|Sat|Sun)[a-z]*';
		$text = preg_replace( '/(\d{1,2}[:.]\d{2})\s*-\s*(\d{1,2}[:.]\d{2})/', '$1 ' . $dash . ' $2', (string) $text );
		$text = preg_replace( '/\b(' . $days . ')\s*-\s*(' . $days . ')\b/', '$1 ' . $dash . ' $2', $text );
		return trim( $text );
	}
}

if ( ! function_exists( 'cr_sched_split' ) ) {
	/** Split a field into lines on "|", <br> or line breaks; drop list markers and blanks. */
	function cr_sched_split( $text, $pipes = true ) {

		$text  = (string) $text;
		$parts = preg_split( $pipes ? '/\s*\|\s*|<br\s*\/?>|\r\n|\r|\n/i' : '/<br\s*\/?>|\r\n|\r|\n/i', $text );
		$out   = array();

		foreach ( (array) $parts as $part ) {
			$part = trim( wp_strip_all_tags( $part ) );
			$part = trim( preg_replace( '/^[\*\-\x{2022}]\s*/u', '', $part ) );
			if ( '' !== $part ) {
				$out[] = $part;
			}
		}

		return $out;
	}
}

if ( ! function_exists( 'cr_sched_time_summary' ) ) {
	/**
	 * What fits in the time column of the closed row. One time stays as it is;
	 * several days with their own times become "4 sessions"; anything that
	 * cannot be counted honestly becomes the "See times" wording.
	 */
	function cr_sched_time_summary( $session_times, $sessions_tpl, $vary_text ) {

		$parts = cr_sched_split( $session_times );

		if ( ! $parts ) {
			return '';
		}

		if ( 1 === count( $parts ) ) {
			return cr_sched_times( $parts[0] );
		}

		$days = '(mon|tue|wed|thu|fri|sat|sun)[a-z]*';

		foreach ( $parts as $part ) {
			if ( preg_match( '/\b' . $days . '\s*[-' . html_entity_decode( '&#8211;', ENT_QUOTES, 'UTF-8' ) . ']\s*' . $days . '\b/iu', $part ) ) {
				return $vary_text;
			}
		}

		$count = preg_match_all( '/\d{1,2}[:.]\d{2}\s*-\s*\d{1,2}[:.]\d{2}/', implode( ' ', $parts ) );

		if ( $count >= 2 && false !== strpos( (string) $sessions_tpl, '%d' ) ) {
			return str_replace( '%d', (string) $count, $sessions_tpl );
		}

		return $vary_text;
	}
}

if ( ! function_exists( 'cr_sched_is_on' ) ) {
	/** A JetEngine switcher field: stored as "true" / "false". */
	function cr_sched_is_on( $value ) {
		return in_array( strtolower( trim( (string) $value ) ), array( 'true', '1', 'yes', 'on' ), true );
	}
}

if ( ! function_exists( 'cr_sched_url_label' ) ) {
	/** "https://www.openway.org/" shown as "openway.org". */
	function cr_sched_url_label( $url ) {
		$label = preg_replace( '#^https?://(www\.)?#i', '', trim( (string) $url ) );
		return rtrim( $label, '/' );
	}
}

if ( ! function_exists( 'cr_sched_link' ) ) {
	/** A link that may have been typed without https:// in front. */
	function cr_sched_link( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) {
			$url = 'https://' . ltrim( $url, '/' );
		}
		return esc_url( $url );
	}
}

/* ========================================================================== *
 * 1d. UPDATES FROM GITHUB
 *
 * The plugin lives at https://github.com/AllGoodVajra/cr-teaching-schedule
 * (public). Each new version pushed there becomes a release, and WordPress
 * shows it on the Plugins screen like any other update: "Update now", or
 * automatic when auto-updates are on for this plugin. No reinstalling.
 *
 * Same updater as the Teaching Video plugin, renamed so the two never clash.
 * ========================================================================== */

if ( ! class_exists( 'CR_Sched_GitHub_Updater' ) ) {

	class CR_Sched_GitHub_Updater {

		private $file;
		private $slug;    // cr-teaching-video/cr-teaching-video.php
		private $folder;  // cr-teaching-video
		private $repo;    // owner/name
		private $version;
		private $cache_key;
		private $token;

		public function __construct( $file, $repo, $version ) {
			$this->file      = $file;
			$this->slug      = plugin_basename( $file );
			$this->folder    = dirname( $this->slug );
			$this->repo      = trim( (string) $repo, "/ \t\n\r" );
			$this->version   = $version;
			$this->cache_key = 'cr_sched_gh_' . md5( $this->repo );
			$this->token     = defined( 'CR_SCHED_GITHUB_TOKEN' ) ? trim( (string) CR_SCHED_GITHUB_TOKEN ) : '';

			add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject' ) );
			add_filter( 'plugins_api', array( $this, 'details' ), 10, 3 );
			add_filter( 'upgrader_source_selection', array( $this, 'fix_folder' ), 10, 4 );
			add_filter( 'upgrader_pre_download', array( $this, 'pre_download' ), 10, 4 );
			add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
			add_action( 'upgrader_process_complete', array( $this, 'flush' ), 10, 2 );
			add_action( 'admin_init', array( $this, 'manual_check' ) );
		}

		private function ua() {
			return 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url();
		}

		private function api_headers() {
			$headers = array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => $this->ua(),
			);
			if ( '' !== $this->token ) {
				$headers['Authorization'] = 'Bearer ' . $this->token;
			}
			return $headers;
		}

		/** The latest release, cached for six hours. */
		private function remote() {

			$cached = get_transient( $this->cache_key );

			if ( 'none' === $cached ) {
				return null;
			}
			if ( is_array( $cached ) ) {
				return $cached;
			}

			$response = wp_remote_get(
				'https://api.github.com/repos/' . $this->repo . '/releases/latest',
				array(
					'timeout' => 10,
					'headers' => $this->api_headers(),
				)
			);

			if ( ! is_wp_error( $response ) && 404 === (int) wp_remote_retrieve_response_code( $response ) && '' === $this->token ) {
				// No release published yet: fall back to the newest tag.
				$tags = wp_remote_get(
					'https://api.github.com/repos/' . $this->repo . '/tags?per_page=1',
					array( 'timeout' => 10, 'headers' => $this->api_headers() )
				);
				if ( ! is_wp_error( $tags ) && 200 === (int) wp_remote_retrieve_response_code( $tags ) ) {
					$list = json_decode( wp_remote_retrieve_body( $tags ), true );
					if ( ! empty( $list[0]['name'] ) && ! empty( $list[0]['zipball_url'] ) ) {
						$data = array(
							'version'   => ltrim( (string) $list[0]['name'], 'vV' ),
							'zip'       => (string) $list[0]['zipball_url'],
							'notes'     => '',
							'published' => '',
							'url'       => 'https://github.com/' . $this->repo,
						);
						set_transient( $this->cache_key, $data, 3 * HOUR_IN_SECONDS );
						return $data;
					}
				}
			}

			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
				// A private repository with a missing, wrong or expired token
				// answers 401 or 404. Say so rather than failing in silence.
				if ( in_array( $code, array( 401, 403, 404 ), true ) ) {
					set_transient( $this->cache_key . '_err', $code, DAY_IN_SECONDS );
				}
				set_transient( $this->cache_key, 'none', 2 * HOUR_IN_SECONDS );
				return null;
			}

			delete_transient( $this->cache_key . '_err' );

			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( empty( $body['tag_name'] ) ) {
				set_transient( $this->cache_key, 'none', 2 * HOUR_IN_SECONDS );
				return null;
			}

			$data = array(
				'version'   => ltrim( (string) $body['tag_name'], 'vV' ),
				'zip'       => '',
				'notes'     => isset( $body['body'] ) ? (string) $body['body'] : '',
				'published' => isset( $body['published_at'] ) ? (string) $body['published_at'] : '',
				'url'       => isset( $body['html_url'] ) ? (string) $body['html_url'] : '',
			);

			// A zip attached to the release is preferred, because it already has
			// the right folder name inside. The source zip is the fallback.
			//
			// On a private repository the public browser_download_url is not
			// reachable, so the asset's API address is used instead. That one
			// accepts the token and hands back a signed link.
			if ( ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
				foreach ( $body['assets'] as $asset ) {
					if ( empty( $asset['browser_download_url'] )
						|| ! preg_match( '/\.zip$/i', $asset['browser_download_url'] ) ) {
						continue;
					}
					$data['zip'] = ( '' !== $this->token && ! empty( $asset['url'] ) )
						? $asset['url']
						: $asset['browser_download_url'];
					break;
				}
			}
			if ( '' === $data['zip'] && ! empty( $body['zipball_url'] ) ) {
				$data['zip'] = $body['zipball_url'];
			}

			set_transient( $this->cache_key, $data, 3 * HOUR_IN_SECONDS );

			return $data;
		}

		/** Tell WordPress an update is waiting. */
		public function inject( $transient ) {

			if ( ! is_object( $transient ) ) {
				return $transient;
			}

			$data = $this->remote();

			if ( ! $data || '' === $data['zip'] ) {
				return $transient;
			}

			$item = (object) array(
				'id'            => 'github.com/' . $this->repo,
				'slug'          => $this->folder,
				'plugin'        => $this->slug,
				'new_version'   => $data['version'],
				'url'           => $data['url'],
				'package'       => $data['zip'],
				'tested'        => get_bloginfo( 'version' ),
				'requires_php'  => '7.4',
				'icons'         => array(),
				'banners'       => array(),
				'compatibility' => new stdClass(),
			);

			if ( version_compare( $data['version'], $this->version, '>' ) ) {
				$transient->response[ $this->slug ] = $item;
				unset( $transient->no_update[ $this->slug ] );
			} else {
				$transient->no_update[ $this->slug ] = $item;
			}

			return $transient;
		}

		/** Fill in the "View details" panel. */
		public function details( $result, $action, $args ) {

			if ( 'plugin_information' !== $action ) {
				return $result;
			}
			if ( empty( $args->slug ) || $args->slug !== $this->folder ) {
				return $result;
			}

			$data = $this->remote();

			if ( ! $data ) {
				return $result;
			}

			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$plugin = get_plugin_data( $this->file, false, false );

			return (object) array(
				'name'           => $plugin['Name'],
				'slug'           => $this->folder,
				'version'        => $data['version'],
				'author'         => $plugin['Author'],
				'homepage'       => $plugin['PluginURI'],
				'download_link'  => $data['zip'],
				'trunk'          => $data['zip'],
				'requires'       => '6.0',
				'requires_php'   => '7.4',
				'tested'         => get_bloginfo( 'version' ),
				'last_updated'   => $data['published'],
				'sections'       => array(
					'description' => wpautop( esc_html( $plugin['Description'] ) ),
					'changelog'   => wpautop( esc_html( $data['notes'] ) ),
				),
			);
		}

		/**
		 * WordPress downloads update files without our authorisation header, so
		 * on a private repository it would be handed a 404. Fetch the file here
		 * instead and pass back a local path.
		 */
		public function pre_download( $reply, $package, $upgrader, $hook_extra = array() ) {

			if ( '' === $this->token || ! is_string( $package ) || '' === $package ) {
				return $reply;
			}
			if ( false === strpos( $package, 'github.com' ) ) {
				return $reply;
			}
			if ( ! empty( $hook_extra['plugin'] ) && $hook_extra['plugin'] !== $this->slug ) {
				return $reply;
			}

			$tmp = wp_tempnam( 'cr-teaching-schedule.zip' );

			if ( ! $tmp ) {
				return new WP_Error( 'cr_sched_tmp', __( 'Could not create a temporary file for the update.', 'cr-teaching-schedule' ) );
			}

			$headers = array(
				'Accept'        => 'application/octet-stream',
				'User-Agent'    => $this->ua(),
				'Authorization' => 'Bearer ' . $this->token,
			);

			// Ask without following the redirect, because GitHub hands back a
			// pre-signed link that rejects a request carrying a second set of
			// credentials.
			$probe = wp_remote_get(
				$package,
				array(
					'timeout'     => 30,
					'redirection' => 0,
					'headers'     => $headers,
				)
			);

			if ( is_wp_error( $probe ) ) {
				unlink( $tmp );
				return $probe;
			}

			$code     = (int) wp_remote_retrieve_response_code( $probe );
			$location = wp_remote_retrieve_header( $probe, 'location' );

			if ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) && $location ) {
				$final       = is_array( $location ) ? end( $location ) : $location;
				$final_heads = array( 'User-Agent' => $this->ua() );
			} elseif ( 200 === $code ) {
				$final       = $package;
				$final_heads = $headers;
			} else {
				unlink( $tmp );
				return new WP_Error(
					'cr_sched_download',
					sprintf(
						/* translators: %d: HTTP status code */
						__( 'GitHub answered %d when asked for the update file. Check that CR_SCHED_GITHUB_TOKEN is set and has not expired.', 'cr-teaching-schedule' ),
						$code
					)
				);
			}

			$result = wp_remote_get(
				$final,
				array(
					'timeout'  => 300,
					'stream'   => true,
					'filename' => $tmp,
					'headers'  => $final_heads,
				)
			);

			if ( is_wp_error( $result ) ) {
				unlink( $tmp );
				return $result;
			}

			if ( 200 !== (int) wp_remote_retrieve_response_code( $result ) ) {
				unlink( $tmp );
				return new WP_Error( 'cr_sched_download', __( 'The update file could not be downloaded from GitHub.', 'cr-teaching-schedule' ) );
			}

			return $tmp;
		}

		/**
		 * GitHub's own source zip unpacks to a folder like
		 * "owner-cr-teaching-video-a1b2c3", which WordPress would install as a
		 * separate plugin. Rename it back before the files are moved into place.
		 */
		public function fix_folder( $source, $remote_source, $upgrader, $args = array() ) {

			global $wp_filesystem;

			if ( ! $wp_filesystem ) {
				return $source;
			}

			$name      = basename( untrailingslashit( $source ) );
			$repo_name = substr( $this->repo, strpos( $this->repo, '/' ) + 1 );

			$is_ours = ( ! empty( $args['plugin'] ) && $args['plugin'] === $this->slug )
				|| ( '' !== $repo_name && false !== stripos( $name, $repo_name ) );

			if ( ! $is_ours || $name === $this->folder ) {
				return $source;
			}

			$desired = trailingslashit( $remote_source ) . $this->folder;

			if ( $wp_filesystem->move( $source, $desired, true ) ) {
				return trailingslashit( $desired );
			}

			return new WP_Error(
				'cr_sched_rename_failed',
				__( 'The update was downloaded but its folder could not be renamed.', 'cr-teaching-schedule' )
			);
		}

		/** A "Check for updates" link on the Plugins screen. */
		public function row_meta( $links, $file ) {
			if ( $file !== $this->slug || ! current_user_can( 'update_plugins' ) ) {
				return $links;
			}
			$links[] = sprintf(
				'<a href="%s">%s</a>',
				esc_url(
					wp_nonce_url(
						add_query_arg( 'cr-sched-check', '1', admin_url( 'plugins.php' ) ),
						'cr-sched-check'
					)
				),
				esc_html__( 'Check for updates', 'cr-teaching-schedule' )
			);
			$links[] = sprintf(
				'<a href="%s" target="_blank" rel="noopener">%s</a>',
				esc_url( 'https://github.com/' . $this->repo ),
				esc_html__( 'Source on GitHub', 'cr-teaching-schedule' )
			);
			return $links;
		}

		public function manual_check() {
			if ( empty( $_GET['cr-sched-check'] ) || ! current_user_can( 'update_plugins' ) ) {
				return;
			}
			if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'cr-sched-check' ) ) {
				return;
			}
			delete_transient( $this->cache_key );
			delete_transient( $this->cache_key . '_err' );
			delete_site_transient( 'update_plugins' );
			wp_safe_redirect( admin_url( 'plugins.php?cr-sched-checked=1' ) );
			exit;
		}

		public function flush( $upgrader, $options ) {
			if ( isset( $options['action'], $options['type'] )
				&& 'update' === $options['action'] && 'plugin' === $options['type'] ) {
				delete_transient( $this->cache_key );
			}
		}
	}
}

add_action(
	'init',
	function () {

		// Registered on init, not admin_init, so the automatic background
		// updates (which run from WP-Cron, outside the admin) also see it.
		if ( ! is_admin() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		// Set the repository either in wp-config.php with
		// define( 'CR_SCHED_GITHUB_REPO', 'AllGoodVajra/cr-teaching-schedule' );
		// or in the "GitHub Plugin URI" header at the top of this file.
		$repo = defined( 'CR_SCHED_GITHUB_REPO' ) ? CR_SCHED_GITHUB_REPO : '';

		if ( '' === $repo ) {
			$header = get_file_data( __FILE__, array( 'repo' => 'GitHub Plugin URI' ) );
			$repo   = isset( $header['repo'] ) ? $header['repo'] : '';
		}

		$repo = trim( preg_replace( '#^https?://github\.com/#i', '', (string) $repo ), '/ ' );

		// The placeholder is ignored, so an unconfigured copy stays silent.
		if ( '' === $repo || false !== stripos( $repo, 'your-github-username' ) || false === strpos( $repo, '/' ) ) {
			return;
		}

		new CR_Sched_GitHub_Updater( __FILE__, $repo, CR_TEACHING_SCHEDULE_VERSION );
	},
	5
);

add_action(
	'admin_notices',
	function () {

		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && in_array( $screen->id, array( 'plugins', 'update-core' ), true ) ) {
			$repo = defined( 'CR_SCHED_GITHUB_REPO' ) ? CR_SCHED_GITHUB_REPO : '';
			if ( '' === $repo ) {
				$header = get_file_data( __FILE__, array( 'repo' => 'GitHub Plugin URI' ) );
				$repo   = isset( $header['repo'] ) ? $header['repo'] : '';
			}
			$repo = trim( preg_replace( '#^https?://github\.com/#i', '', (string) $repo ), '/ ' );

			if ( '' !== $repo && false === stripos( $repo, 'your-github-username' ) ) {
				$err = get_transient( 'cr_sched_gh_' . md5( $repo ) . '_err' );
				if ( $err ) {
					printf(
						'<div class="notice notice-warning"><p><strong>%s</strong> %s</p></div>',
						esc_html__( 'Teaching Schedule:', 'cr-teaching-schedule' ),
						esc_html(
							sprintf(
								/* translators: %d: HTTP status code */
								__( 'GitHub answered %d when checking for updates. If the repository is private, add or renew CR_SCHED_GITHUB_TOKEN in wp-config.php.', 'cr-teaching-schedule' ),
								(int) $err
							)
						)
					);
				}
			}
		}

		if ( ! empty( $_GET['cr-sched-checked'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__( 'Teaching Schedule: checked GitHub for a newer release.', 'cr-teaching-schedule' )
				. '</p></div>';
		}
	}
);


/* ========================================================================== *
 * 2. THE WIDGETS
 *
 * Every helper method in these classes starts with cr_. Elementor declares
 * some plain names final (get_items, get_settings, get_id ...) and overriding
 * one of those is a compile-time fatal that takes every Elementor page down.
 * ========================================================================== */

/* ========================================================================== *
 * Journey dates: Settings > Teaching journeys
 * ========================================================================== */

add_action(
	'admin_init',
	function () {
		register_setting(
			'cr_sched_journeys',
			'cr_sched_journey_dates',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
				'default'           => '',
			)
		);
	}
);

add_action(
	'init',
	function () {
		// First run of 1.6.0: the USA visit, as Nimrod asked on Dec 8, 2026. Runs once.
		if ( ! get_option( 'cr_sched_journey_seeded' ) ) {
			if ( false === get_option( 'cr_sched_journey_dates', false ) ) {
				add_option( 'cr_sched_journey_dates', 'USA | 2027-02-10 | 2027-03-30' );
			}
			add_option( 'cr_sched_journey_seeded', '1' );
		}
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'Teaching journeys', 'cr-teaching-schedule' ),
			__( 'Teaching journeys', 'cr-teaching-schedule' ),
			'manage_options',
			'cr-sched-journeys',
			function () {
				echo '<div class="wrap"><h1>' . esc_html__( 'Teaching journeys', 'cr-teaching-schedule' ) . '</h1>';
				echo '<p>' . esc_html__( 'Normally a country shows the dates from its first teaching to its last. To show other dates (the whole visit), add a line: Country | first day | last day, for example: USA | 2027-02-10 | 2027-03-30. The country must be spelled as on the schedule. Delete the line to go back to the teaching dates.', 'cr-teaching-schedule' ) . '</p>';
				echo '<form method="post" action="options.php">';
				settings_fields( 'cr_sched_journeys' );
				printf(
					'<textarea name="cr_sched_journey_dates" rows="10" class="large-text code">%s</textarea>',
					esc_textarea( (string) get_option( 'cr_sched_journey_dates', '' ) )
				);
				submit_button();
				echo '</form></div>';
			}
		);
	}
);

add_action( 'elementor/widgets/register', function ( $widgets_manager ) {

	try {

	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}

	if ( ! trait_exists( 'CR_Sched_Controls' ) ) {

		/** Style-tab helpers shared by the widgets. */
		trait CR_Sched_Controls {

			/**
			 * The standard set of style controls for one visible part:
			 * typography, colours (normal and hover), background, border,
			 * corners, shadow, CSS filters, padding, margin and alignment.
			 * Each can be switched off for parts where it makes no sense.
			 */
			private function cr_part_controls( $prefix, $selector, $args = array() ) {

				$args = array_merge(
					array(
						'typography' => true,
						'color'      => true,
						'hover'      => '',
						'background' => true,
						'border'     => true,
						'radius'     => true,
						'shadow'     => true,
						'filters'    => false,
						'padding'    => true,
						'margin'     => true,
						'align'      => false,
						'text_shadow'=> false,
					),
					$args
				);

				$cm = '\Elementor\Controls_Manager';

				if ( $args['typography'] ) {
					$this->add_group_control(
						\Elementor\Group_Control_Typography::get_type(),
						array( 'name' => $prefix . '_typo', 'selector' => $selector )
					);
				}

				if ( $args['text_shadow'] ) {
					$this->add_group_control(
						\Elementor\Group_Control_Text_Shadow::get_type(),
						array( 'name' => $prefix . '_tshadow', 'selector' => $selector )
					);
				}

				if ( $args['align'] ) {
					$this->add_responsive_control(
						$prefix . '_align',
						array(
							'label'     => __( 'Alignment', 'cr-teaching-schedule' ),
							'type'      => $cm::CHOOSE,
							'options'   => array(
								'left'   => array( 'title' => __( 'Left', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-left' ),
								'center' => array( 'title' => __( 'Centre', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-center' ),
								'right'  => array( 'title' => __( 'Right', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-right' ),
							),
							'selectors' => array( $selector => 'text-align: {{VALUE}};' ),
						)
					);
				}

				if ( $args['hover'] ) {
					$this->start_controls_tabs( $prefix . '_tabs' );
					$this->start_controls_tab( $prefix . '_tab_normal', array( 'label' => __( 'Normal', 'cr-teaching-schedule' ) ) );
				}

				if ( $args['color'] ) {
					$this->add_control(
						$prefix . '_color',
						array(
							'label'     => __( 'Text colour', 'cr-teaching-schedule' ),
							'type'      => $cm::COLOR,
							'selectors' => array( $selector => 'color: {{VALUE}};' ),
						)
					);
				}

				if ( $args['background'] ) {
					$this->add_control(
						$prefix . '_bg',
						array(
							'label'     => __( 'Background', 'cr-teaching-schedule' ),
							'type'      => $cm::COLOR,
							'selectors' => array( $selector => 'background-color: {{VALUE}};' ),
						)
					);
				}

				if ( $args['hover'] ) {
					$this->end_controls_tab();
					$this->start_controls_tab( $prefix . '_tab_hover', array( 'label' => __( 'Hover', 'cr-teaching-schedule' ) ) );

					if ( $args['color'] ) {
						$this->add_control(
							$prefix . '_color_hover',
							array(
								'label'     => __( 'Text colour', 'cr-teaching-schedule' ),
								'type'      => $cm::COLOR,
								'selectors' => array( $args['hover'] => 'color: {{VALUE}};' ),
							)
						);
					}

					if ( $args['background'] ) {
						$this->add_control(
							$prefix . '_bg_hover',
							array(
								'label'     => __( 'Background', 'cr-teaching-schedule' ),
								'type'      => $cm::COLOR,
								'selectors' => array( $args['hover'] => 'background-color: {{VALUE}};' ),
							)
						);
					}

					if ( $args['border'] ) {
						$this->add_control(
							$prefix . '_border_color_hover',
							array(
								'label'     => __( 'Border colour', 'cr-teaching-schedule' ),
								'type'      => $cm::COLOR,
								'selectors' => array( $args['hover'] => 'border-color: {{VALUE}};' ),
							)
						);
					}

					$this->add_control(
						$prefix . '_transition',
						array(
							'label'      => __( 'Transition (seconds)', 'cr-teaching-schedule' ),
							'type'       => $cm::SLIDER,
							'size_units' => array( 's' ),
							'range'      => array( 's' => array( 'min' => 0, 'max' => 2, 'step' => 0.05 ) ),
							'selectors'  => array( $selector => 'transition-duration: {{SIZE}}s;' ),
						)
					);

					$this->end_controls_tab();
					$this->end_controls_tabs();
				}

				if ( $args['border'] ) {
					$this->add_group_control(
						\Elementor\Group_Control_Border::get_type(),
						array( 'name' => $prefix . '_border', 'selector' => $selector, 'separator' => 'before' )
					);
				}

				if ( $args['radius'] ) {
					$this->add_responsive_control(
						$prefix . '_radius',
						array(
							'label'      => __( 'Corner rounding', 'cr-teaching-schedule' ),
							'type'       => $cm::DIMENSIONS,
							'size_units' => array( 'px', '%', 'em' ),
							'selectors'  => array( $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
						)
					);
				}

				if ( $args['shadow'] ) {
					$this->add_group_control(
						\Elementor\Group_Control_Box_Shadow::get_type(),
						array( 'name' => $prefix . '_shadow', 'selector' => $selector )
					);
				}

				if ( $args['filters'] ) {
					$this->add_group_control(
						\Elementor\Group_Control_Css_Filter::get_type(),
						array( 'name' => $prefix . '_filters', 'selector' => $selector )
					);
				}

				if ( $args['padding'] ) {
					$this->add_responsive_control(
						$prefix . '_padding',
						array(
							'label'      => __( 'Padding', 'cr-teaching-schedule' ),
							'type'       => $cm::DIMENSIONS,
							'size_units' => array( 'px', 'em', '%' ),
							'selectors'  => array( $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
						)
					);
				}

				if ( $args['margin'] ) {
					$this->add_responsive_control(
						$prefix . '_margin',
						array(
							'label'      => __( 'Margin', 'cr-teaching-schedule' ),
							'type'       => $cm::DIMENSIONS,
							'size_units' => array( 'px', 'em', '%' ),
							'selectors'  => array( $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
						)
					);
				}
			}

			/** A slider written straight into one CSS property. */
			private function cr_slider( $key, $label, $selector, $property, $max = 100, $units = array( 'px' ), $responsive = true ) {

				$args = array(
					'label'      => $label,
					'type'       => \Elementor\Controls_Manager::SLIDER,
					'size_units' => $units,
					'range'      => array(
						'px' => array( 'min' => 0, 'max' => $max ),
						'em' => array( 'min' => 0, 'max' => 10, 'step' => 0.1 ),
						'%'  => array( 'min' => 0, 'max' => 100 ),
					),
					'selectors'  => array( $selector => $property . ': {{SIZE}}{{UNIT}};' ),
				);

				if ( $responsive ) {
					$this->add_responsive_control( $key, $args );
				} else {
					$this->add_control( $key, $args );
				}
			}

			private function cr_section( $id, $label, $style = true ) {
				$args = array( 'label' => $label );
				if ( $style ) {
					$args['tab'] = \Elementor\Controls_Manager::TAB_STYLE;
				}
				$this->start_controls_section( $id, $args );
			}

			private function cr_switch( $key, $label, $default = 'yes', $extra = array() ) {
				$this->add_control(
					$key,
					array_merge(
						array(
							'label'        => $label,
							'type'         => \Elementor\Controls_Manager::SWITCHER,
							'label_on'     => __( 'Yes', 'cr-teaching-schedule' ),
							'label_off'    => __( 'No', 'cr-teaching-schedule' ),
							'return_value' => 'yes',
							'default'      => $default,
						),
						$extra
					)
				);
			}

			private function cr_text( $key, $label, $default, $extra = array() ) {
				$this->add_control(
					$key,
					array_merge(
						array(
							'label'   => $label,
							'type'    => \Elementor\Controls_Manager::TEXT,
							'default' => $default,
						),
						$extra
					)
				);
			}
		}
	}

	if ( ! class_exists( 'CR_Teaching_Schedule_Widget' ) ) {

		class CR_Teaching_Schedule_Widget extends \Elementor\Widget_Base {

			use CR_Sched_Controls;

			public function get_name() {
				return 'cr-teaching-schedule';
			}

			public function get_title() {
				return __( 'Teaching Schedule', 'cr-teaching-schedule' );
			}

			public function get_icon() {
				return 'eicon-calendar';
			}

			public function get_categories() {
				return array( 'general' );
			}

			public function get_keywords() {
				return array( 'schedule', 'teaching', 'itinerary', 'country', 'events', 'accordion' );
			}

			public function get_style_depends() {
				return array( 'cr-sched' );
			}

			public function get_script_depends() {
				return array( 'cr-sched' );
			}

			/** Never cache this widget's HTML: the schedule changes. */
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

			/** Everything a visitor might type to find this teaching. */
			private function cr_search_text( $item, $country ) {

				$parts = array( $country );

				foreach ( array( 'topic', 'venue_name', 'city', 'venue_address', 'notes', 'session_times', 'days' ) as $key ) {
					$value = cr_sched_text( $item, $key );
					if ( '' !== $value ) {
						$parts[] = $value;
					}
				}

				return wp_strip_all_tags( implode( ' ', $parts ) );
			}

			/** An icon from the library if one is chosen, else the built-in one. */
			private function cr_icon( $s, $key, $fallback_svg ) {

				if ( ! empty( $s[ $key ]['value'] ) && class_exists( '\Elementor\Icons_Manager' ) ) {
					ob_start();
					\Elementor\Icons_Manager::render_icon( $s[ $key ], array( 'aria-hidden' => 'true' ) );
					$html = ob_get_clean();
					if ( '' !== trim( (string) $html ) ) {
						return $html;
					}
				}

				return $fallback_svg;
			}

			/* ---------------- one teaching ---------------- */

			private function cr_row( $item, $other, $s, $uid, $open ) {

				$id      = absint( cr_sched_value( $item, '_ID' ) );
				$start   = (int) cr_sched_value( $item, 'start_date' );
				$end     = (int) cr_sched_value( $item, 'end_date' );
				$country = cr_sched_country( $item, $other );

				$topic   = cr_sched_text( $item, 'topic' );
				$venue   = cr_sched_text( $item, 'venue_name' );
				$address = cr_sched_text( $item, 'venue_address' );
				$days    = cr_sched_text( $item, 'days' );
				$times   = cr_sched_text( $item, 'session_times' );
				$email   = cr_sched_text( $item, 'contact_email' );
				$phones  = cr_sched_split( cr_sched_text( $item, 'contact_phone_number' ) );
				$website = cr_sched_text( $item, 'website' );
				$stream  = cr_sched_text( $item, 'streaming_url' );
				$reg_url = cr_sched_text( $item, 'registration_url' );
				$notes   = cr_sched_split( cr_sched_value( $item, 'notes' ), false );
				$reg     = cr_sched_is_on( cr_sched_value( $item, 'registration_required' ) );
				$drop_in = false !== stripos( $topic . ' ' . implode( ' ', $notes ), 'drop-in' );

				$place      = '' !== $venue ? $venue : $address;
				$dates      = cr_sched_short_dates( $start, $end );
				$weekdays   = cr_sched_weekdays( $start, $end, false );
				$time_short = cr_sched_time_summary(
					$times,
					$this->cr_txt( $s, 'text_sessions', __( '%d sessions', 'cr-teaching-schedule' ) ),
					$this->cr_txt( $s, 'text_times_vary', __( 'See times', 'cr-teaching-schedule' ) )
				);

				$panel_id = $uid . '-t' . ( $id ? $id : wp_rand( 1000, 999999 ) );

				printf(
					'<div class="cr-sched__card" data-date="%1$d" data-search="%2$s">',
					$start,
					esc_attr( $this->cr_search_text( $item, $country ) )
				);

				printf( '<div class="cr-row%s">', $open ? ' is-open' : '' );

				/* ---- the closed row ---- */
				printf(
					'<button type="button" class="cr-row__head" aria-expanded="%1$s" aria-controls="%2$s">',
					$open ? 'true' : 'false',
					esc_attr( $panel_id )
				);

				echo '<span class="cr-row__when">';
				if ( '' !== $dates ) {
					echo '<span class="cr-row__date">' . esc_html( $dates ) . '</span>';
				}
				if ( '' !== $weekdays ) {
					echo '<span class="cr-row__days">' . esc_html( $weekdays ) . '</span>';
				}
				echo '</span>';

				echo '<span class="cr-row__main">';
				echo '<span class="cr-row__title">' . esc_html( $topic ) . '</span>';

				$tags = '';
				if ( $reg && $this->cr_on( $s, 'show_tag_reg' ) ) {
					$tags .= '<span class="cr-tag cr-tag--reg">' . esc_html( $this->cr_txt( $s, 'text_tag_reg', __( 'Registration required', 'cr-teaching-schedule' ) ) ) . '</span>';
				}
				if ( $drop_in && $this->cr_on( $s, 'show_tag_drop' ) ) {
					$tags .= '<span class="cr-tag cr-tag--drop">' . esc_html( $this->cr_txt( $s, 'text_tag_drop', __( 'Drop-in', 'cr-teaching-schedule' ) ) ) . '</span>';
				}
				if ( '' !== $stream && $this->cr_on( $s, 'show_tag_live' ) ) {
					$tags .= '<span class="cr-tag cr-tag--live">' . esc_html( $this->cr_txt( $s, 'text_tag_live', __( 'Live-streamed', 'cr-teaching-schedule' ) ) ) . '</span>';
				}

				if ( '' !== $place || '' !== $tags ) {
					echo '<span class="cr-row__meta">';
					if ( '' !== $place ) {
						echo '<span class="cr-row__place">' . esc_html( $place ) . '</span>';
					}
					echo $tags; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
					echo '</span>';
				}

				if ( '' !== $time_short ) {
					$clock = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="8" cy="8" r="6.5" stroke="currentColor" stroke-width="1.5"/><path d="M8 4.5V8l2.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
					echo '<span class="cr-row__time cr-row__time--inline">';
					if ( $this->cr_on( $s, 'show_time_icon' ) ) {
						echo '<span class="cr-row__time-icon">' . $this->cr_icon( $s, 'icon_time', $clock ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
					}
					echo '<span class="cr-row__time-text">' . esc_html( $time_short ) . '</span></span>';
				}

				echo '</span>'; // main

				echo '<span class="cr-row__time cr-row__time--col">' . esc_html( $time_short ) . '</span>';

				$plus  = '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1.5v9M1.5 6h9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/></svg>';
				$minus = '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1.5 6h9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/></svg>';

				echo '<span class="cr-row__icon" aria-hidden="true">';
				echo '<span class="cr-ic cr-ic--closed">' . $this->cr_icon( $s, 'icon_closed', $plus ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<span class="cr-ic cr-ic--open">' . $this->cr_icon( $s, 'icon_open', $minus ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</span>';

				echo '</button>';

				/* ---- the open panel ---- */
				printf(
					'<div class="cr-row__panel" id="%1$s" role="region" aria-label="%2$s"><div class="cr-row__panel-inner"><div class="cr-row__details">',
					esc_attr( $panel_id ),
					esc_attr( $topic )
				);

				// When
				$when = array();
				if ( '' !== $days ) {
					$when[] = $days;
				} elseif ( $start ) {
					$when[] = cr_sched_weekdays( $start, $end, true );
				}
				foreach ( cr_sched_split( $times ) as $line ) {
					$when[] = cr_sched_times( $line );
				}
				if ( $when ) {
					$this->cr_block_open( $s, 'label_when', __( 'When', 'cr-teaching-schedule' ), 'when' );
					foreach ( $when as $line ) {
						echo '<p class="cr-row__text">' . esc_html( $line ) . '</p>';
					}
					echo '</div>';
				}

				// Where
				if ( '' !== $venue || '' !== $address ) {
					$this->cr_block_open( $s, 'label_where', __( 'Where', 'cr-teaching-schedule' ), 'where' );
					if ( '' !== $venue ) {
						echo '<p class="cr-row__text cr-row__venue">' . esc_html( $venue ) . '</p>';
					}
					if ( '' !== $address ) {
						echo '<p class="cr-row__text cr-row__addr">' . esc_html( $address ) . '</p>';
					}
					echo '</div>';
				}

				// Contact
				if ( '' !== $email || $phones ) {
					$this->cr_block_open( $s, 'label_contact', __( 'Contact', 'cr-teaching-schedule' ), 'contact' );
					if ( '' !== $email && is_email( $email ) ) {
						printf( '<p class="cr-row__text"><a href="mailto:%1$s">%2$s</a></p>', esc_attr( $email ), esc_html( $email ) );
					} elseif ( '' !== $email ) {
						echo '<p class="cr-row__text">' . esc_html( $email ) . '</p>';
					}
					foreach ( $phones as $phone ) {
						echo '<p class="cr-row__text cr-row__phone">' . esc_html( $phone ) . '</p>';
					}
					echo '</div>';
				}

				// Registration
				if ( $reg || '' !== $reg_url ) {
					$this->cr_block_open( $s, 'label_registration', __( 'Registration', 'cr-teaching-schedule' ), 'registration', true );

					if ( '' !== $reg_url && is_email( $reg_url ) ) {
						printf(
							'<p class="cr-row__text">%1$s <a href="mailto:%2$s">%3$s</a></p>',
							esc_html( $this->cr_txt( $s, 'text_book_email', __( 'Book by email:', 'cr-teaching-schedule' ) ) ),
							esc_attr( $reg_url ),
							esc_html( $reg_url )
						);
					} elseif ( '' !== $reg_url ) {
						if ( $reg ) {
							echo '<p class="cr-row__text">' . esc_html( $this->cr_txt( $s, 'text_reg_required', __( 'Registration required.', 'cr-teaching-schedule' ) ) ) . '</p>';
						}
						printf(
							'<a class="cr-btn cr-btn--reg" href="%1$s" target="_blank" rel="noopener">%2$s</a>',
							cr_sched_link( $reg_url ),
							esc_html( $this->cr_txt( $s, 'text_btn_register', __( 'Register', 'cr-teaching-schedule' ) ) )
						);
					} elseif ( '' !== $email && is_email( $email ) ) {
						printf(
							'<p class="cr-row__text">%1$s <a href="mailto:%2$s">%3$s</a></p>',
							esc_html( $this->cr_txt( $s, 'text_book_email', __( 'Book by email:', 'cr-teaching-schedule' ) ) ),
							esc_attr( $email ),
							esc_html( $email )
						);
					} else {
						echo '<p class="cr-row__text">' . esc_html( $this->cr_txt( $s, 'text_reg_required', __( 'Registration required.', 'cr-teaching-schedule' ) ) ) . '</p>';
					}
					echo '</div>';
				}

				// Online
				if ( '' !== $stream ) {
					$this->cr_block_open( $s, 'label_online', __( 'Online', 'cr-teaching-schedule' ), 'online', true );
					printf(
						'<a class="cr-btn cr-btn--live" href="%1$s" target="_blank" rel="noopener"><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M3 1.8v8.4L10 6 3 1.8Z"/></svg>%2$s</a>',
						cr_sched_link( $stream ),
						esc_html( $this->cr_txt( $s, 'text_btn_watch', __( 'Watch live', 'cr-teaching-schedule' ) ) )
					);
					echo '</div>';
				}

				// Website
				if ( '' !== $website ) {
					$this->cr_block_open( $s, 'label_website', __( 'Website', 'cr-teaching-schedule' ), 'website' );
					printf(
						'<p class="cr-row__text"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
						cr_sched_link( $website ),
						esc_html( cr_sched_url_label( $website ) )
					);
					echo '</div>';
				}

				// Notes
				if ( $notes ) {
					$this->cr_block_open( $s, 'label_notes', __( 'Notes', 'cr-teaching-schedule' ), 'notes' );
					foreach ( $notes as $note ) {
						echo '<p class="cr-row__text">' . esc_html( cr_sched_times( $note ) ) . '</p>';
					}
					echo '</div>';
				}

				echo '</div></div></div>'; // details, panel-inner, panel
				echo '</div>'; // row
				echo '</div>'; // card
			}

			/** Open one detail block with its label; the caller closes it. */
			private function cr_block_open( $s, $label_key, $fallback, $kind, $action = false ) {

				$classes = 'cr-row__block cr-row__block--' . $kind;

				if ( $action ) {
					$classes .= ' cr-row__block--action';
				}

				if ( 'notes' === $kind ) {
					$classes .= ' cr-row__notes';
				}

				echo '<div class="' . esc_attr( $classes ) . '">';

				$label = $this->cr_txt( $s, $label_key, $fallback );

				if ( $this->cr_on( $s, 'show_labels' ) && '' !== $label ) {
					echo '<h4 class="cr-row__label">' . esc_html( $label ) . '</h4>';
				}
			}

			/* ---------------- controls ---------------- */

			protected function register_controls() {

				$sections = array(
					'cr_controls_content',
					'cr_controls_rows',
					'cr_controls_wording',
					'cr_controls_sidebar_content',
					'cr_controls_toolbar_content',
					'cr_controls_tba',
					'cr_style_layout',
					'cr_style_sidebar',
					'cr_style_toolbar',
					'cr_style_heading',
					'cr_style_city',
					'cr_style_row',
					'cr_style_row_text',
					'cr_style_tags',
					'cr_style_toggle',
					'cr_style_panel',
					'cr_style_panel_text',
					'cr_style_buttons',
					'cr_style_notes',
					'cr_style_tba',
					'cr_style_empty',
				);

				foreach ( $sections as $section ) {
					try {
						$this->$section();
					} catch ( \Throwable $e ) {
						cr_sched_catch_throwable( 'controls:' . $section, $e );
					}
				}
			}

			/* ---- Content tab ---- */

			private function cr_controls_content() {

				$this->cr_section( 'section_source', __( 'Source', 'cr-teaching-schedule' ), false );

				$this->add_control(
					'query_id',
					array(
						'label'       => __( 'Query', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::SELECT,
						'options'     => $this->cr_query_options(),
						'default'     => '',
						'description' => __( 'The Query Builder query that returns the teachings from the Schedule content type (All Teachings).', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'group_by',
					array(
						'label'   => __( 'Group the teachings by', 'cr-teaching-schedule' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'country',
						'options' => array(
							'country' => __( 'Country', 'cr-teaching-schedule' ),
							'month'   => __( 'Month', 'cr-teaching-schedule' ),
							'none'    => __( 'Do not group', 'cr-teaching-schedule' ),
						),
					)
				);

				$this->add_control(
					'sub_group_by',
					array(
						'label'       => __( 'Group again inside each country by', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::SELECT,
						'default'     => 'city',
						'options'     => array(
							'none' => __( 'Do not group', 'cr-teaching-schedule' ),
							'city' => __( 'City', 'cr-teaching-schedule' ),
						),
						'condition'   => array( 'group_by' => 'country' ),
					)
				);

				$this->add_control(
					'heading_tag',
					array(
						'label'     => __( 'Country heading tag', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::SELECT,
						'default'   => 'h2',
						'options'   => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div' ),
						'condition' => array( 'group_by!' => 'none' ),
					)
				);

				$this->add_control(
					'city_heading_tag',
					array(
						'label'     => __( 'City heading tag', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::SELECT,
						'default'   => 'h3',
						'options'   => array( 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'div' => 'div' ),
						'condition' => array( 'sub_group_by' => 'city', 'group_by' => 'country' ),
					)
				);

				$this->cr_switch( 'show_range', __( 'Show the dates beside the country', 'cr-teaching-schedule' ), 'yes', array( 'condition' => array( 'group_by!' => 'none' ) ) );
				$this->cr_switch( 'show_count', __( 'Show how many teachings', 'cr-teaching-schedule' ), '', array( 'condition' => array( 'group_by!' => 'none' ) ) );
				$this->cr_text( 'count_template', __( 'Count wording', 'cr-teaching-schedule' ), __( '%d teachings', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_count' => 'yes', 'group_by!' => 'none' ) ) );
				$this->cr_text( 'count_template_one', __( 'Count wording for one', 'cr-teaching-schedule' ), __( '%d teaching', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_count' => 'yes', 'group_by!' => 'none' ) ) );

				$this->cr_text(
					'schedule_id',
					__( 'Schedule name', 'cr-teaching-schedule' ),
					'main',
					array(
						'description' => __( 'A short name for this schedule. Put the same name in the Teaching Itinerary widget so the two find each other.', 'cr-teaching-schedule' ),
						'separator'   => 'before',
					)
				);

				$this->cr_text( 'other_label', __( 'Wording for rows with no country', 'cr-teaching-schedule' ), __( 'Not yet placed', 'cr-teaching-schedule' ), array( 'condition' => array( 'group_by' => 'country' ) ) );

				$this->cr_switch(
					'load_fonts',
					__( 'Load the design fonts (Inter and Marcellus)', 'cr-teaching-schedule' ),
					'yes',
					array(
						'separator'   => 'before',
						'description' => __( 'Loads them from Google Fonts. Switch off if you set your own fonts in the Style tab.', 'cr-teaching-schedule' ),
					)
				);

				$this->end_controls_section();
			}

			private function cr_controls_rows() {

				$this->cr_section( 'section_rows', __( 'Teaching rows', 'cr-teaching-schedule' ), false );

				$this->cr_switch( 'single_open', __( 'Close the others when one opens', 'cr-teaching-schedule' ), 'yes' );
				$this->cr_switch( 'open_first', __( 'Open the first teaching', 'cr-teaching-schedule' ), '' );
				$this->cr_switch( 'show_labels', __( 'Show the detail labels (When, Where ...)', 'cr-teaching-schedule' ), 'yes' );
				$this->cr_switch( 'show_tag_reg', __( 'Tag: Registration required', 'cr-teaching-schedule' ), 'yes', array( 'separator' => 'before' ) );
				$this->cr_switch( 'show_tag_drop', __( 'Tag: Drop-in', 'cr-teaching-schedule' ), 'yes', array( 'description' => __( 'Shown when the topic or notes mention "drop-in".', 'cr-teaching-schedule' ) ) );
				$this->cr_switch( 'show_tag_live', __( 'Tag: Live-streamed', 'cr-teaching-schedule' ), 'yes', array( 'description' => __( 'Shown when the teaching has a Streaming URL.', 'cr-teaching-schedule' ) ) );
				$this->cr_switch( 'show_time_icon', __( 'Clock icon before the time (tablet and phone)', 'cr-teaching-schedule' ), 'yes' );

				$this->add_control(
					'icon_closed',
					array(
						'label'       => __( 'Icon when closed', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::ICONS,
						'separator'   => 'before',
						'description' => __( 'Leave empty for the built-in plus sign.', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'icon_open',
					array(
						'label'       => __( 'Icon when open', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::ICONS,
						'description' => __( 'Leave empty for the built-in minus sign.', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'icon_time',
					array(
						'label'       => __( 'Time icon', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::ICONS,
						'description' => __( 'Leave empty for the built-in clock.', 'cr-teaching-schedule' ),
						'condition'   => array( 'show_time_icon' => 'yes' ),
					)
				);

				$this->end_controls_section();
			}

			private function cr_controls_wording() {

				$this->cr_section( 'section_wording', __( 'Wording', 'cr-teaching-schedule' ), false );

				$this->cr_text( 'label_when', __( 'Label: When', 'cr-teaching-schedule' ), __( 'When', 'cr-teaching-schedule' ) );
				$this->cr_text( 'label_where', __( 'Label: Where', 'cr-teaching-schedule' ), __( 'Where', 'cr-teaching-schedule' ) );
				$this->cr_text( 'label_contact', __( 'Label: Contact', 'cr-teaching-schedule' ), __( 'Contact', 'cr-teaching-schedule' ) );
				$this->cr_text( 'label_registration', __( 'Label: Registration', 'cr-teaching-schedule' ), __( 'Registration', 'cr-teaching-schedule' ) );
				$this->cr_text( 'label_online', __( 'Label: Online', 'cr-teaching-schedule' ), __( 'Online', 'cr-teaching-schedule' ) );
				$this->cr_text( 'label_website', __( 'Label: Website', 'cr-teaching-schedule' ), __( 'Website', 'cr-teaching-schedule' ) );
				$this->cr_text( 'label_notes', __( 'Label: Notes', 'cr-teaching-schedule' ), __( 'Notes', 'cr-teaching-schedule' ) );
				$this->cr_text( 'text_tag_reg', __( 'Tag: Registration required', 'cr-teaching-schedule' ), __( 'Registration required', 'cr-teaching-schedule' ), array( 'separator' => 'before' ) );
				$this->cr_text( 'text_tag_drop', __( 'Tag: Drop-in', 'cr-teaching-schedule' ), __( 'Drop-in', 'cr-teaching-schedule' ) );
				$this->cr_text( 'text_tag_live', __( 'Tag: Live-streamed', 'cr-teaching-schedule' ), __( 'Live-streamed', 'cr-teaching-schedule' ) );
				$this->cr_text( 'text_btn_register', __( 'Button: Register', 'cr-teaching-schedule' ), __( 'Register', 'cr-teaching-schedule' ), array( 'separator' => 'before' ) );
				$this->cr_text( 'text_btn_watch', __( 'Button: Watch live', 'cr-teaching-schedule' ), __( 'Watch live', 'cr-teaching-schedule' ) );
				$this->cr_text( 'text_book_email', __( 'Booking by email', 'cr-teaching-schedule' ), __( 'Book by email:', 'cr-teaching-schedule' ) );
				$this->cr_text( 'text_reg_required', __( 'Registration with no link', 'cr-teaching-schedule' ), __( 'Registration required.', 'cr-teaching-schedule' ) );
				$this->cr_text( 'text_sessions', __( 'Several sessions', 'cr-teaching-schedule' ), __( '%d sessions', 'cr-teaching-schedule' ), array( 'separator' => 'before', 'description' => __( 'Shown in the time column when a teaching has several times. %d is the number.', 'cr-teaching-schedule' ) ) );
				$this->cr_text( 'text_times_vary', __( 'Times that vary', 'cr-teaching-schedule' ), __( 'See times', 'cr-teaching-schedule' ) );

				$this->end_controls_section();
			}

			private function cr_controls_sidebar_content() {

				$this->cr_section( 'section_sidebar', __( 'Itinerary sidebar', 'cr-teaching-schedule' ), false );

				$this->cr_switch( 'show_sidebar', __( 'Show the sidebar', 'cr-teaching-schedule' ), '', array( 'description' => __( 'Or use the separate Teaching Itinerary widget for more freedom.', 'cr-teaching-schedule' ) ) );
				$this->cr_text( 'sidebar_title', __( 'Sidebar title', 'cr-teaching-schedule' ), __( 'Itinerary', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_sidebar' => 'yes' ) ) );

				$this->add_control(
					'sidebar_side',
					array(
						'label'     => __( 'Sidebar side', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::SELECT,
						'default'   => 'left',
						'options'   => array(
							'left'  => __( 'Left', 'cr-teaching-schedule' ),
							'right' => __( 'Right', 'cr-teaching-schedule' ),
						),
						'condition' => array( 'show_sidebar' => 'yes' ),
					)
				);

				$this->cr_switch( 'sidebar_sticky', __( 'Keep it in view while scrolling', 'cr-teaching-schedule' ), 'yes', array( 'condition' => array( 'show_sidebar' => 'yes' ) ) );

				$this->add_responsive_control(
					'sidebar_sticky_offset',
					array(
						'label'      => __( 'Distance from the top when stuck', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::SLIDER,
						'size_units' => array( 'px' ),
						'range'      => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
						'selectors'  => array( '{{WRAPPER}} .cr-sched__aside--sticky' => 'top: {{SIZE}}{{UNIT}};' ),
						'condition'  => array( 'show_sidebar' => 'yes', 'sidebar_sticky' => 'yes' ),
					)
				);

				$this->add_responsive_control(
					'scroll_offset',
					array(
						'label'       => __( 'Stop below the header when jumping', 'cr-teaching-schedule' ),
						'description' => __( 'Leaves room for a sticky header so a country heading is not hidden behind it.', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::SLIDER,
						'size_units'  => array( 'px' ),
						'range'       => array( 'px' => array( 'min' => 0, 'max' => 400 ) ),
						'selectors'   => array( '{{WRAPPER}} .cr-sched__group, {{WRAPPER}} .cr-sched__city' => 'scroll-margin-top: {{SIZE}}{{UNIT}};' ),
					)
				);

				$this->end_controls_section();
			}

			private function cr_controls_toolbar_content() {

				$this->cr_section( 'section_toolbar', __( 'Search and sort', 'cr-teaching-schedule' ), false );

				$this->cr_switch( 'show_search', __( 'Show the search box', 'cr-teaching-schedule' ), 'yes' );
				$this->cr_text( 'search_placeholder', __( 'Search placeholder', 'cr-teaching-schedule' ), __( 'Search teachings, venues and cities', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_search' => 'yes' ) ) );
				$this->cr_switch( 'show_sort', __( 'Show the sort dropdown', 'cr-teaching-schedule' ), 'yes' );
				$this->cr_text( 'sort_date_asc_label', __( 'Wording: earliest first', 'cr-teaching-schedule' ), __( 'Date, earliest first', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_sort' => 'yes' ) ) );
				$this->cr_text( 'sort_date_desc_label', __( 'Wording: latest first', 'cr-teaching-schedule' ), __( 'Date, latest first', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_sort' => 'yes' ) ) );
				$this->cr_text( 'sort_country_label', __( 'Wording: by country', 'cr-teaching-schedule' ), __( 'Country, A to Z', 'cr-teaching-schedule' ), array( 'condition' => array( 'show_sort' => 'yes' ) ) );
				$this->cr_text( 'empty_text', __( 'Wording when nothing matches', 'cr-teaching-schedule' ), __( 'No teachings match that search.', 'cr-teaching-schedule' ) );

				$this->end_controls_section();
			}

			/* ---- Style tab ---- */

			private function cr_style_layout() {

				$this->cr_section( 'style_layout', __( 'Layout', 'cr-teaching-schedule' ) );

				$this->add_group_control(
					\Elementor\Group_Control_Typography::get_type(),
					array(
						'name'        => 'base_typo',
						'label'       => __( 'Base font', 'cr-teaching-schedule' ),
						'selector'    => '{{WRAPPER}} .cr-sched',
						'description' => __( 'The font everything inherits unless a part sets its own.', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'base_color',
					array(
						'label'     => __( 'Base text colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-sched' => 'color: {{VALUE}};' ),
					)
				);

				$this->cr_slider( 'layout_gap', __( 'Space between sidebar and list', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-sched', 'gap', 120 );
				$this->cr_slider( 'sidebar_width', __( 'Sidebar width', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-sched__aside', 'width', 500 );
				$this->cr_slider( 'group_gap', __( 'Space between countries', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-sched__group + .cr-sched__group', 'margin-top', 200 );

				$this->end_controls_section();
			}

			private function cr_style_sidebar() {

				$this->cr_section( 'style_sidebar', __( 'Sidebar', 'cr-teaching-schedule' ) );

				$this->add_control( 'sb_title_heading', array( 'label' => __( 'Title', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
				$this->cr_part_controls( 'sb_title', '{{WRAPPER}} .cr-sched__aside-title', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'align' => true ) );

				$this->add_control( 'sb_link_heading', array( 'label' => __( 'Country links', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'sb_link', '{{WRAPPER}} .cr-sched__nav-link', array( 'hover' => '{{WRAPPER}} .cr-sched__nav-link:hover', 'align' => true ) );

				$this->add_control(
					'sb_link_current_color',
					array(
						'label'     => __( 'Colour of the country in view', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-sched__nav-link.is-current' => 'color: {{VALUE}}; border-color: {{VALUE}};' ),
					)
				);

				$this->cr_slider( 'sb_link_gap', __( 'Space between links', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-sched__nav', 'gap', 40 );

				$this->add_control( 'sb_dates_heading', array( 'label' => __( 'Dates under each country', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'sb_dates', '{{WRAPPER}} .cr-sched__nav-dates', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false ) );

				$this->end_controls_section();
			}

			private function cr_style_toolbar() {

				$this->cr_section( 'style_toolbar', __( 'Search and sort', 'cr-teaching-schedule' ) );

				$this->cr_slider( 'tb_gap', __( 'Space between search and sort', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-sched__toolbar', 'gap', 60 );
				$this->cr_slider( 'tb_space', __( 'Space below', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-sched__toolbar', 'margin-bottom', 120 );

				$this->add_control( 'tb_search_heading', array( 'label' => __( 'Search box', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'tb_search', '{{WRAPPER}} .cr-sched__search input', array( 'hover' => '{{WRAPPER}} .cr-sched__search input:focus', 'margin' => false ) );

				$this->add_control(
					'tb_search_placeholder_color',
					array(
						'label'     => __( 'Placeholder colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-sched__search input::placeholder' => 'color: {{VALUE}};' ),
					)
				);

				$this->add_control( 'tb_sort_heading', array( 'label' => __( 'Sort dropdown', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'tb_sort', '{{WRAPPER}} .cr-sched__sort select', array( 'hover' => '{{WRAPPER}} .cr-sched__sort select:focus', 'margin' => false ) );

				$this->end_controls_section();
			}

			private function cr_style_heading() {

				$this->cr_section( 'style_heading', __( 'Country heading', 'cr-teaching-schedule' ) );

				$this->add_control( 'hd_row_heading', array( 'label' => __( 'Heading row (line underneath)', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
				$this->cr_part_controls( 'hd_row', '{{WRAPPER}} .cr-sched__heading-row', array( 'typography' => false, 'color' => false ) );

				$this->add_responsive_control(
					'hd_row_layout',
					array(
						'label'     => __( 'Dates position', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::CHOOSE,
						'options'   => array(
							'space-between' => array( 'title' => __( 'Opposite end', 'cr-teaching-schedule' ), 'icon' => 'eicon-justify-space-between-h' ),
							'flex-start'    => array( 'title' => __( 'Next to the name', 'cr-teaching-schedule' ), 'icon' => 'eicon-justify-start-h' ),
						),
						'selectors' => array( '{{WRAPPER}} .cr-sched__heading-row' => 'justify-content: {{VALUE}};' ),
					)
				);

				$this->add_control( 'hd_name_heading', array( 'label' => __( 'Country name', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'hd_name', '{{WRAPPER}} .cr-sched__heading', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'text_shadow' => true ) );

				$this->add_control( 'hd_range_heading', array( 'label' => __( 'Dates', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'hd_range', '{{WRAPPER}} .cr-sched__range' );

				$this->add_control( 'hd_count_heading', array( 'label' => __( 'Count', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'hd_count', '{{WRAPPER}} .cr-sched__count', array( 'shadow' => false ) );

				$this->end_controls_section();
			}

			private function cr_style_city() {

				$this->cr_section( 'style_city', __( 'City heading', 'cr-teaching-schedule' ) );
				$this->cr_part_controls( 'city', '{{WRAPPER}} .cr-sched__city-heading', array( 'align' => true, 'text_shadow' => true ) );
				$this->end_controls_section();
			}

			private function cr_style_row() {

				$this->cr_section( 'style_row', __( 'Teaching row', 'cr-teaching-schedule' ) );

				$this->add_control( 'row_box_heading', array( 'label' => __( 'The row', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
				$this->cr_part_controls( 'row', '{{WRAPPER}} .cr-row', array( 'typography' => false, 'color' => false, 'padding' => false ) );

				$this->add_control( 'row_head_heading', array( 'label' => __( 'The closed line', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'row_head', '{{WRAPPER}} .cr-row__head', array( 'typography' => false, 'color' => false, 'hover' => '{{WRAPPER}} .cr-row__head:hover', 'margin' => false ) );

				$this->add_control(
					'row_head_open_bg',
					array(
						'label'     => __( 'Background while open', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-row.is-open .cr-row__head' => 'background-color: {{VALUE}};' ),
					)
				);

				$this->add_control( 'row_cols_heading', array( 'label' => __( 'Columns', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_slider( 'row_date_width', __( 'Date column width', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__head', '--cr-date-w', 300 );
				$this->cr_slider( 'row_time_width', __( 'Time column width (desktop)', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__head', '--cr-time-w', 400 );
				$this->cr_slider( 'row_col_gap', __( 'Space between columns', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__head', 'column-gap', 80 );
				$this->cr_slider( 'row_line_gap', __( 'Space between lines', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__main', 'gap', 30 );

				$this->add_responsive_control(
					'row_valign',
					array(
						'label'     => __( 'Vertical alignment', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::CHOOSE,
						'options'   => array(
							'start'  => array( 'title' => __( 'Top', 'cr-teaching-schedule' ), 'icon' => 'eicon-v-align-top' ),
							'center' => array( 'title' => __( 'Middle', 'cr-teaching-schedule' ), 'icon' => 'eicon-v-align-middle' ),
						),
						'selectors' => array( '{{WRAPPER}} .cr-row__head' => 'align-items: {{VALUE}};' ),
					)
				);

				$this->end_controls_section();
			}

			private function cr_style_row_text() {

				$this->cr_section( 'style_row_text', __( 'Teaching row: text', 'cr-teaching-schedule' ) );

				$parts = array(
					'rt_date'  => array( __( 'Date', 'cr-teaching-schedule' ), '.cr-row__date', array() ),
					'rt_days'  => array( __( 'Weekdays', 'cr-teaching-schedule' ), '.cr-row__days', array() ),
					'rt_title' => array( __( 'Title', 'cr-teaching-schedule' ), '.cr-row__title', array( 'hover' => '{{WRAPPER}} .cr-row__head:hover .cr-row__title' ) ),
					'rt_place' => array( __( 'Venue', 'cr-teaching-schedule' ), '.cr-row__place', array() ),
					'rt_time'  => array( __( 'Time', 'cr-teaching-schedule' ), '.cr-row__time', array( 'align' => true ) ),
				);

				$first = true;

				foreach ( $parts as $prefix => $part ) {
					$this->add_control(
						$prefix . '_heading',
						array(
							'label'     => $part[0],
							'type'      => \Elementor\Controls_Manager::HEADING,
							'separator' => $first ? 'none' : 'before',
						)
					);
					$this->cr_part_controls(
						$prefix,
						'{{WRAPPER}} ' . $part[1],
						array_merge( array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false ), $part[2] )
					);
					$first = false;
				}

				$this->add_control(
					'rt_time_icon_color',
					array(
						'label'     => __( 'Time icon colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-row__time-icon' => 'color: {{VALUE}};', '{{WRAPPER}} .cr-row__time-icon svg' => 'fill: none;' ),
					)
				);

				$this->cr_slider( 'rt_time_icon_size', __( 'Time icon size', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__time-icon', 'font-size', 40 );

				$this->end_controls_section();
			}

			private function cr_style_tags() {

				$this->cr_section( 'style_tags', __( 'Tags', 'cr-teaching-schedule' ) );

				$this->add_control( 'tag_all_heading', array( 'label' => __( 'All tags', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
				$this->cr_part_controls( 'tag', '{{WRAPPER}} .cr-tag', array( 'color' => false, 'background' => false, 'filters' => true ) );

				$tags = array(
					'tag_reg'  => array( __( 'Registration required', 'cr-teaching-schedule' ), '.cr-tag--reg' ),
					'tag_drop' => array( __( 'Drop-in', 'cr-teaching-schedule' ), '.cr-tag--drop' ),
					'tag_live' => array( __( 'Live-streamed', 'cr-teaching-schedule' ), '.cr-tag--live' ),
				);

				foreach ( $tags as $prefix => $tag ) {
					$this->add_control( $prefix . '_heading', array( 'label' => $tag[0], 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
					$this->add_control(
						$prefix . '_color',
						array(
							'label'     => __( 'Text colour', 'cr-teaching-schedule' ),
							'type'      => \Elementor\Controls_Manager::COLOR,
							'selectors' => array( '{{WRAPPER}} ' . $tag[1] => 'color: {{VALUE}};' ),
						)
					);
					$this->add_control(
						$prefix . '_bg',
						array(
							'label'     => __( 'Background', 'cr-teaching-schedule' ),
							'type'      => \Elementor\Controls_Manager::COLOR,
							'selectors' => array( '{{WRAPPER}} ' . $tag[1] => 'background-color: {{VALUE}};' ),
						)
					);
					$this->add_control(
						$prefix . '_border_color',
						array(
							'label'     => __( 'Border colour', 'cr-teaching-schedule' ),
							'type'      => \Elementor\Controls_Manager::COLOR,
							'selectors' => array( '{{WRAPPER}} ' . $tag[1] => 'border-color: {{VALUE}};' ),
						)
					);
				}

				$this->end_controls_section();
			}

			private function cr_style_toggle() {

				$this->cr_section( 'style_toggle', __( 'Open / close icon', 'cr-teaching-schedule' ) );

				$this->cr_slider( 'tg_box', __( 'Circle size', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__icon', 'width', 80 );
				$this->cr_slider( 'tg_box_h', __( 'Circle height', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__icon', 'height', 80 );
				$this->cr_slider( 'tg_size', __( 'Icon size', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__icon', 'font-size', 60 );
				$this->cr_slider( 'tg_col', __( 'Icon column width', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__head', '--cr-icon-col', 120 );

				$this->start_controls_tabs( 'tg_tabs' );

				foreach ( array(
					'normal' => array( __( 'Closed', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__icon' ),
					'hover'  => array( __( 'Hover', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__head:hover .cr-row__icon' ),
					'open'   => array( __( 'Open', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row.is-open .cr-row__icon' ),
				) as $state => $info ) {

					$this->start_controls_tab( 'tg_tab_' . $state, array( 'label' => $info[0] ) );

					$this->add_control( 'tg_color_' . $state, array( 'label' => __( 'Icon colour', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( $info[1] => 'color: {{VALUE}};' ) ) );
					$this->add_control( 'tg_bg_' . $state, array( 'label' => __( 'Background', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( $info[1] => 'background-color: {{VALUE}};' ) ) );
					$this->add_control( 'tg_border_color_' . $state, array( 'label' => __( 'Border colour', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( $info[1] => 'border-color: {{VALUE}};' ) ) );

					$this->add_control(
						'tg_rotate_' . $state,
						array(
							'label'      => __( 'Rotate', 'cr-teaching-schedule' ),
							'type'       => \Elementor\Controls_Manager::SLIDER,
							'size_units' => array( 'deg' ),
							'range'      => array( 'deg' => array( 'min' => -180, 'max' => 180 ) ),
							'selectors'  => array( $info[1] => 'transform: rotate({{SIZE}}deg);' ),
						)
					);

					$this->end_controls_tab();
				}

				$this->end_controls_tabs();

				$this->add_group_control(
					\Elementor\Group_Control_Border::get_type(),
					array( 'name' => 'tg_border', 'selector' => '{{WRAPPER}} .cr-row__icon', 'separator' => 'before' )
				);

				$this->add_responsive_control(
					'tg_radius',
					array(
						'label'      => __( 'Corner rounding', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', '%' ),
						'selectors'  => array( '{{WRAPPER}} .cr-row__icon' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
					)
				);

				$this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array( 'name' => 'tg_shadow', 'selector' => '{{WRAPPER}} .cr-row__icon' ) );
				$this->add_group_control( \Elementor\Group_Control_Css_Filter::get_type(), array( 'name' => 'tg_filters', 'selector' => '{{WRAPPER}} .cr-row__icon' ) );

				$this->end_controls_section();
			}

			private function cr_style_panel() {

				$this->cr_section( 'style_panel', __( 'Details panel', 'cr-teaching-schedule' ) );

				$this->cr_part_controls( 'pn', '{{WRAPPER}} .cr-row__panel', array( 'typography' => false, 'color' => false, 'padding' => false, 'margin' => false ) );

				$this->add_responsive_control(
					'pn_padding',
					array(
						'label'      => __( 'Padding', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', 'em', '%' ),
						'selectors'  => array( '{{WRAPPER}} .cr-row__details' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
						'description'=> __( 'The left padding lines the details up under the title.', 'cr-teaching-schedule' ),
					)
				);

				$this->cr_slider( 'pn_col_min', __( 'Narrowest column', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__details', '--cr-col-min', 500 );
				$this->cr_slider( 'pn_col_gap', __( 'Space between columns', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__details', 'column-gap', 100 );
				$this->cr_slider( 'pn_row_gap', __( 'Space between rows', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__details', 'row-gap', 100 );

				$this->add_control(
					'pn_speed',
					array(
						'label'      => __( 'Open / close speed (seconds)', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::SLIDER,
						'size_units' => array( 's' ),
						'range'      => array( 's' => array( 'min' => 0, 'max' => 2, 'step' => 0.05 ) ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-row__panel'                   => 'transition-duration: {{SIZE}}s;',
							'{{WRAPPER}} .cr-row__panel-inner'             => 'transition-delay: {{SIZE}}s;',
							'{{WRAPPER}} .cr-row.is-open .cr-row__panel-inner' => 'transition-delay: 0s;',
						),
						'separator'  => 'before',
					)
				);

				$this->end_controls_section();
			}

			private function cr_style_panel_text() {

				$this->cr_section( 'style_panel_text', __( 'Details panel: text', 'cr-teaching-schedule' ) );

				$this->add_control( 'pt_label_heading', array( 'label' => __( 'Labels (When, Where ...)', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
				$this->cr_part_controls( 'pt_label', '{{WRAPPER}} .cr-row__label', array( 'shadow' => false, 'align' => true ) );

				$this->add_control( 'pt_text_heading', array( 'label' => __( 'Text', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'pt_text', '{{WRAPPER}} .cr-row__text', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'align' => true ) );

				$this->add_control( 'pt_venue_heading', array( 'label' => __( 'Venue name', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'pt_venue', '{{WRAPPER}} .cr-row__venue', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'margin' => false ) );

				$this->add_control( 'pt_link_heading', array( 'label' => __( 'Links', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );

				$this->add_group_control(
					\Elementor\Group_Control_Typography::get_type(),
					array( 'name' => 'pt_link_typo', 'selector' => '{{WRAPPER}} .cr-row__details a:not(.cr-btn)' )
				);

				$this->add_control( 'pt_link_color', array( 'label' => __( 'Link colour', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .cr-row__details a:not(.cr-btn)' => 'color: {{VALUE}};' ) ) );
				$this->add_control( 'pt_link_color_hover', array( 'label' => __( 'Link colour on hover', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .cr-row__details a:not(.cr-btn):hover' => 'color: {{VALUE}};' ) ) );

				$this->end_controls_section();
			}

			private function cr_style_buttons() {

				$this->cr_section( 'style_buttons', __( 'Buttons (Register, Watch live)', 'cr-teaching-schedule' ) );

				$this->add_control( 'bt_reg_heading', array( 'label' => __( 'Register', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING ) );
				$this->cr_part_controls( 'bt_reg', '{{WRAPPER}} .cr-btn--reg', array( 'hover' => '{{WRAPPER}} .cr-btn--reg:hover', 'filters' => true ) );

				$this->add_control( 'bt_live_heading', array( 'label' => __( 'Watch live', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'bt_live', '{{WRAPPER}} .cr-btn--live', array( 'hover' => '{{WRAPPER}} .cr-btn--live:hover', 'filters' => true ) );

				$this->end_controls_section();
			}

			private function cr_style_notes() {

				$this->cr_section( 'style_notes', __( 'Notes', 'cr-teaching-schedule' ) );
				$this->cr_part_controls( 'nt', '{{WRAPPER}} .cr-row__notes', array( 'align' => true ) );
				$this->cr_slider( 'nt_line_gap', __( 'Space between lines', 'cr-teaching-schedule' ), '{{WRAPPER}} .cr-row__notes .cr-row__text', 'margin-bottom', 40 );
				$this->end_controls_section();
			}

			/** Blocks for a tour whose dates are not known yet ("Europe, to be announced"). */
			private function cr_controls_tba() {

				$this->cr_section( 'section_tba', __( 'To be announced', 'cr-teaching-schedule' ), false );

				$rep = new \Elementor\Repeater();

				$rep->add_control(
					'tba_title',
					array(
						'label'       => __( 'Heading', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'default'     => __( 'Europe', 'cr-teaching-schedule' ),
						'label_block' => true,
					)
				);

				$rep->add_control(
					'tba_badge',
					array(
						'label'       => __( 'Label beside the heading', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'default'     => __( 'Dates to be announced', 'cr-teaching-schedule' ),
						'label_block' => true,
					)
				);

				$rep->add_control(
					'tba_text',
					array(
						'label'       => __( 'Text under the heading', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::TEXTAREA,
						'rows'        => 3,
						'default'     => __( 'The countries and dates of the Europe tour will be announced here.', 'cr-teaching-schedule' ),
						'description' => __( 'Leave empty to show only the heading.', 'cr-teaching-schedule' ),
					)
				);

				$rep->add_control(
					'tba_date',
					array(
						'label'          => __( 'Place it in the year at', 'cr-teaching-schedule' ),
						'type'           => \Elementor\Controls_Manager::DATE_TIME,
						'picker_options' => array( 'enableTime' => false ),
						'description'    => __( 'The block appears after the teachings that start before this date. Leave empty to put it at the end.', 'cr-teaching-schedule' ),
					)
				);

				$rep->add_control(
					'tba_nav',
					array(
						'label'        => __( 'Show it in the itinerary', 'cr-teaching-schedule' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'label_on'     => __( 'Yes', 'cr-teaching-schedule' ),
						'label_off'    => __( 'No', 'cr-teaching-schedule' ),
						'return_value' => 'yes',
						'default'      => 'yes',
					)
				);

				$this->add_control(
					'tba_items',
					array(
						'label'       => __( 'Tours still to be announced', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::REPEATER,
						'fields'      => $rep->get_controls(),
						'default'     => array(),
						'title_field' => '{{{ tba_title }}}',
						'description' => __( 'A heading for a tour with no teachings entered yet, such as Europe. It disappears from view while a visitor is searching.', 'cr-teaching-schedule' ),
					)
				);

				$this->end_controls_section();
			}

			private function cr_style_tba() {

				$this->cr_section( 'style_tba', __( 'To be announced', 'cr-teaching-schedule' ) );

				$this->add_control( 'tba_badge_heading', array( 'label' => __( 'Label beside the heading', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'description' => __( 'The heading itself follows the Country heading styles.', 'cr-teaching-schedule' ) ) );
				$this->cr_part_controls( 'tba_badge', '{{WRAPPER}} .cr-sched__range--tba', array( 'filters' => true ) );

				$this->add_control( 'tba_box_heading', array( 'label' => __( 'Box under the heading', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'tba_box', '{{WRAPPER}} .cr-sched__tba', array( 'typography' => false, 'color' => false ) );

				$this->add_control( 'tba_text_heading', array( 'label' => __( 'Text', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'tba_text', '{{WRAPPER}} .cr-sched__tba-text', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false, 'align' => true, 'text_shadow' => true ) );

				$this->end_controls_section();
			}

			private function cr_style_empty() {

				$this->cr_section( 'style_empty', __( 'Nothing found message', 'cr-teaching-schedule' ) );
				$this->cr_part_controls( 'empty', '{{WRAPPER}} .cr-sched__empty', array( 'align' => true ) );
				$this->end_controls_section();
			}

			/* ---------------- render ---------------- */

			protected function render() {
				try {
					$this->cr_render_schedule();
				} catch ( \Throwable $e ) {
					cr_sched_catch_throwable( 'render', $e );
				}
			}

			/** One "to be announced" block. */
			private function cr_render_tba( $group, $id, $tag ) {

				printf(
					'<section class="cr-sched__group cr-sched__group--tba" id="%1$s" data-tba="1" data-nav="%2$s" data-country="%3$s" data-dates="%4$s" data-first="%5$d" data-last="%5$d">',
					esc_attr( $id ),
					$group['nav'] ? '1' : '0',
					esc_attr( $group['label'] ),
					esc_attr( $group['badge'] ),
					(int) $group['first']
				);

				echo '<div class="cr-sched__heading-row">';
				printf( '<%1$s class="cr-sched__heading">%2$s</%1$s>', esc_attr( $tag ), esc_html( $group['label'] ) );

				if ( '' !== $group['badge'] ) {
					echo '<span class="cr-sched__heading-meta"><span class="cr-sched__range cr-sched__range--tba">' . esc_html( $group['badge'] ) . '</span></span>';
				}

				echo '</div>';

				if ( '' !== $group['text'] ) {
					echo '<div class="cr-sched__tba"><p class="cr-sched__tba-text">' . nl2br( esc_html( $group['text'] ) ) . '</p></div>';
				}

				echo '</section>';
			}

			private function cr_render_schedule() {

				$s     = $this->get_settings_for_display();
				$items = cr_sched_rows( ! empty( $s['query_id'] ) ? $s['query_id'] : 0 );
				$edit  = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();

				if ( empty( $s['query_id'] ) ) {
					if ( $edit ) {
						echo '<p>' . esc_html__( 'Pick the query (All Teachings) in the Source section to see the schedule.', 'cr-teaching-schedule' ) . '</p>';
					}
					return;
				}

				if ( empty( $items ) ) {
					if ( $edit ) {
						echo '<p>' . esc_html__( 'That query returned no teachings yet.', 'cr-teaching-schedule' ) . '</p>';
					}
					return;
				}

				if ( $this->cr_on( $s, 'load_fonts' ) && function_exists( 'wp_enqueue_style' ) ) {
					wp_enqueue_style( 'cr-sched-fonts' );
				}

				$group_by = ! empty( $s['group_by'] ) ? $s['group_by'] : 'country';
				$other    = $this->cr_txt( $s, 'other_label', __( 'Not yet placed', 'cr-teaching-schedule' ) );
				$schedule = ! empty( $s['schedule_id'] ) ? sanitize_title( $s['schedule_id'] ) : 'main';
				$uid      = 'cr-sched-' . $schedule;

				$sub_group = ( ! empty( $s['sub_group_by'] ) && 'country' === $group_by ) ? $s['sub_group_by'] : 'none';
				$groups    = cr_sched_group_rows( $items, $group_by, $other, $sub_group );
				$groups    = cr_sched_merge_tba( $groups, cr_sched_tba_groups( $s ) );

				$classes = array( 'cr-sched' );

				if ( $this->cr_on( $s, 'show_sidebar' ) && isset( $s['sidebar_side'] ) && 'right' === $s['sidebar_side'] ) {
					$classes[] = 'cr-sched--sidebar-right';
				}

				printf(
					'<div class="%1$s" data-schedule="%2$s" data-single="%3$s">',
					esc_attr( implode( ' ', $classes ) ),
					esc_attr( $schedule ),
					$this->cr_on( $s, 'single_open' ) ? '1' : '0'
				);

				/* sidebar */
				if ( $this->cr_on( $s, 'show_sidebar' ) && 'none' !== $group_by ) {

					$aside_classes = array( 'cr-sched__aside' );

					if ( $this->cr_on( $s, 'sidebar_sticky' ) ) {
						$aside_classes[] = 'cr-sched__aside--sticky';
					}

					echo '<nav class="' . esc_attr( implode( ' ', $aside_classes ) ) . '" aria-label="' . esc_attr__( 'Itinerary', 'cr-teaching-schedule' ) . '">';

					if ( ! empty( $s['sidebar_title'] ) ) {
						echo '<div class="cr-sched__aside-title">' . esc_html( $s['sidebar_title'] ) . '</div>';
					}

					echo '<div class="cr-sched__nav">';

					foreach ( $groups as $key => $group ) {
						if ( ! empty( $group['tba'] ) && empty( $group['nav'] ) ) {
							continue;
						}
						if ( ! empty( $group['tba'] ) ) {
							$nav_dates = $this->cr_on( $s, 'show_range' ) ? $group['badge'] : '';
						} else {
							$nav_dates = $this->cr_on( $s, 'show_range' ) ? cr_sched_date_range( $group['first'], $group['last'] ) : '';
						}
						printf(
							'<a class="cr-sched__nav-link" href="#%1$s" data-group="%1$s"><span class="cr-sched__nav-label">%2$s</span>%3$s</a>',
							esc_attr( $uid . '-' . $key ),
							esc_html( $group['label'] ),
							$nav_dates ? '<span class="cr-sched__nav-dates">' . esc_html( $nav_dates ) . '</span>' : ''
						);
					}

					echo '</div></nav>';
				}

				/* main column */
				echo '<div class="cr-sched__main">';

				if ( $this->cr_on( $s, 'show_search' ) || $this->cr_on( $s, 'show_sort' ) ) {

					echo '<div class="cr-sched__toolbar">';

					if ( $this->cr_on( $s, 'show_search' ) ) {
						printf(
							'<div class="cr-sched__search"><label class="screen-reader-text" for="%1$s">%2$s</label><input type="search" id="%1$s" placeholder="%3$s" autocomplete="off"></div>',
							esc_attr( $uid . '-search' ),
							esc_html__( 'Search teachings', 'cr-teaching-schedule' ),
							esc_attr( $this->cr_txt( $s, 'search_placeholder', __( 'Search teachings, venues and cities', 'cr-teaching-schedule' ) ) )
						);
					}

					if ( $this->cr_on( $s, 'show_sort' ) ) {
						printf(
							'<div class="cr-sched__sort"><label class="screen-reader-text" for="%1$s">%2$s</label><select id="%1$s"><option value="date_asc">%3$s</option><option value="date_desc">%4$s</option><option value="country">%5$s</option></select></div>',
							esc_attr( $uid . '-sort' ),
							esc_html__( 'Sort teachings', 'cr-teaching-schedule' ),
							esc_html( $this->cr_txt( $s, 'sort_date_asc_label', __( 'Date, earliest first', 'cr-teaching-schedule' ) ) ),
							esc_html( $this->cr_txt( $s, 'sort_date_desc_label', __( 'Date, latest first', 'cr-teaching-schedule' ) ) ),
							esc_html( $this->cr_txt( $s, 'sort_country_label', __( 'Country, A to Z', 'cr-teaching-schedule' ) ) )
						);
					}

					echo '</div>';
				}

				$tag = ! empty( $s['heading_tag'] ) ? $s['heading_tag'] : 'h2';
				$tag = in_array( $tag, array( 'h2', 'h3', 'h4', 'div' ), true ) ? $tag : 'h2';

				$city_tag = ! empty( $s['city_heading_tag'] ) ? $s['city_heading_tag'] : 'h3';
				$city_tag = in_array( $city_tag, array( 'h3', 'h4', 'h5', 'div' ), true ) ? $city_tag : 'h3';

				$open_first = $this->cr_on( $s, 'open_first' );

				foreach ( $groups as $key => $group ) {

					if ( ! empty( $group['tba'] ) ) {
						$this->cr_render_tba( $group, $uid . '-' . $key, $tag );
						continue;
					}

					printf(
						'<section class="cr-sched__group" id="%1$s" data-country="%2$s" data-first="%3$d" data-last="%4$d">',
						esc_attr( $uid . '-' . $key ),
						esc_attr( $group['label'] ),
						(int) ( PHP_INT_MAX === $group['first'] ? 0 : $group['first'] ),
						(int) $group['last']
					);

					if ( 'none' !== $group_by ) {

						echo '<div class="cr-sched__heading-row">';
						printf( '<%1$s class="cr-sched__heading">%2$s</%1$s>', esc_attr( $tag ), esc_html( $group['label'] ) );

						$meta = '';

						if ( $this->cr_on( $s, 'show_range' ) ) {
							$range = cr_sched_date_range( $group['first'], $group['last'] );
							if ( $range ) {
								$meta .= '<span class="cr-sched__range">' . esc_html( $range ) . '</span>';
							}
						}

						if ( $this->cr_on( $s, 'show_count' ) ) {
							$count    = count( $group['items'] );
							$template = $this->cr_txt( $s, 'count_template', '%d' );
							$one      = $this->cr_txt( $s, 'count_template_one', $template );
							$use      = ( 1 === $count ) ? $one : $template;

							$meta .= sprintf(
								'<span class="cr-sched__count" data-template="%1$s" data-template-one="%2$s">%3$s</span>',
								esc_attr( $template ),
								esc_attr( $one ),
								esc_html( str_replace( '%d', (string) $count, $use ) )
							);
						}

						if ( '' !== $meta ) {
							echo '<span class="cr-sched__heading-meta">' . $meta . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
						}

						echo '</div>';
					}

					$cities = ! empty( $group['cities'] ) ? $group['cities'] : false;

					printf( '<div class="cr-sched__cards" data-sort="%s">', $cities ? 'cities' : 'cards' );

					if ( $cities ) {

						foreach ( $cities as $city_key => $city ) {

							printf(
								'<section class="cr-sched__city" id="%1$s" data-city="%2$s" data-first="%3$d" data-last="%4$d">',
								esc_attr( $uid . '-' . $key . '-' . $city_key ),
								esc_attr( $city['label'] ),
								(int) ( PHP_INT_MAX === $city['first'] ? 0 : $city['first'] ),
								(int) $city['last']
							);

							if ( '' !== $city['label'] ) {
								printf( '<%1$s class="cr-sched__city-heading">%2$s</%1$s>', esc_attr( $city_tag ), esc_html( $city['label'] ) );
							}

							echo '<div class="cr-sched__city-cards" data-sort="cards">';

							foreach ( $city['items'] as $item ) {
								$this->cr_row( $item, $other, $s, $uid, $open_first );
								$open_first = false;
							}

							echo '</div></section>';
						}
					} else {
						foreach ( $group['items'] as $item ) {
							$this->cr_row( $item, $other, $s, $uid, $open_first );
							$open_first = false;
						}
					}

					echo '</div></section>';
				}

				printf(
					'<div class="cr-sched__empty">%s</div>',
					esc_html( $this->cr_txt( $s, 'empty_text', __( 'No teachings match that search.', 'cr-teaching-schedule' ) ) )
				);

				echo '</div>'; // main
				echo '</div>'; // cr-sched
			}
		}
	}

	if ( ! class_exists( 'CR_Teaching_Itinerary_Widget' ) ) {

		/**
		 * The itinerary on its own, to place anywhere on the schedule page, or
		 * on another page such as the home page (see Schedule page).
		 */
		class CR_Teaching_Itinerary_Widget extends \Elementor\Widget_Base {

			use CR_Sched_Controls;

			public function get_name() {
				return 'cr-teaching-itinerary';
			}

			public function get_title() {
				return __( 'Teaching Itinerary', 'cr-teaching-schedule' );
			}

			public function get_icon() {
				return 'eicon-bullet-list';
			}

			public function get_categories() {
				return array( 'general' );
			}

			public function get_keywords() {
				return array( 'schedule', 'itinerary', 'country', 'navigation' );
			}

			public function get_style_depends() {
				return array( 'cr-sched' );
			}

			public function get_script_depends() {
				return array( 'cr-sched' );
			}

			public function is_dynamic_content(): bool {
				return true;
			}

			private function cr_on( $s, $key ) {
				return isset( $s[ $key ] ) && 'yes' === $s[ $key ];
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

			protected function register_controls() {

				foreach ( array( 'cr_controls', 'cr_style_box', 'cr_style_title', 'cr_style_links', 'cr_style_dates' ) as $section ) {
					try {
						$this->$section();
					} catch ( \Throwable $e ) {
						cr_sched_catch_throwable( 'itinerary:' . $section, $e );
					}
				}
			}

			private function cr_controls() {

				$this->start_controls_section(
					'section_itinerary',
					array( 'label' => __( 'Itinerary', 'cr-teaching-schedule' ) )
				);

				$this->add_control(
					'schedule_id',
					array(
						'label'       => __( 'Schedule name', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::TEXT,
						'default'     => 'main',
						'description' => __( 'Must match the Schedule name set in the Teaching Schedule widget on this page.', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'source_page',
					array(
						'label'       => __( 'Schedule page', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::URL,
						'options'     => false,
						'default'     => array( 'url' => '' ),
						'description' => __( 'Only when this list stands on another page than the schedule, such as the home page. The list then follows the schedule on that page, and each country links to its place there.', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'query_id',
					array(
						'label'       => __( 'Query', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::SELECT,
						'options'     => $this->cr_query_options(),
						'default'     => '',
						'description' => __( 'The same query the schedule uses, so both lists agree.', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'group_by',
					array(
						'label'   => __( 'Listed by', 'cr-teaching-schedule' ),
						'type'    => \Elementor\Controls_Manager::SELECT,
						'default' => 'country',
						'options' => array(
							'country' => __( 'Country', 'cr-teaching-schedule' ),
							'month'   => __( 'Month', 'cr-teaching-schedule' ),
						),
					)
				);

				$this->add_control(
					'other_label',
					array(
						'label'   => __( 'Wording for rows with no country', 'cr-teaching-schedule' ),
						'type'    => \Elementor\Controls_Manager::TEXT,
						'default' => __( 'Not yet placed', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'show_range',
					array(
						'label'        => __( 'Show the dates under each country', 'cr-teaching-schedule' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'label_on'     => __( 'Show', 'cr-teaching-schedule' ),
						'label_off'    => __( 'Hide', 'cr-teaching-schedule' ),
						'return_value' => 'yes',
						'default'      => '',
						'description'  => __( 'Worth turning on: a country visited twice appears twice, and the dates are what tells the two apart.', 'cr-teaching-schedule' ),
					)
				);

				$this->cr_switch( 'full_months', __( 'Write the months in full', 'cr-teaching-schedule' ), '', array( 'condition' => array( 'show_range' => 'yes' ) ) );
				$this->cr_switch( 'hide_year', __( 'Leave the year out of the dates', 'cr-teaching-schedule' ), '', array( 'condition' => array( 'show_range' => 'yes' ) ) );
				$this->cr_switch( 'one_line', __( 'Country and dates on one line', 'cr-teaching-schedule' ), '', array( 'condition' => array( 'show_range' => 'yes' ) ) );
				$this->cr_text( 'separator', __( 'Between country and dates', 'cr-teaching-schedule' ), '|', array( 'condition' => array( 'show_range' => 'yes', 'one_line' => 'yes' ) ) );
				$this->cr_switch( 'hide_past', __( 'Hide visits that are over', 'cr-teaching-schedule' ), '' );

				$this->add_control(
					'title',
					array(
						'label'   => __( 'Title', 'cr-teaching-schedule' ),
						'type'    => \Elementor\Controls_Manager::TEXT,
						'default' => __( 'Itinerary', 'cr-teaching-schedule' ),
					)
				);

				$this->add_control(
					'sticky',
					array(
						'label'        => __( 'Keep it in view while scrolling', 'cr-teaching-schedule' ),
						'type'         => \Elementor\Controls_Manager::SWITCHER,
						'return_value' => 'yes',
						'default'      => 'yes',
					)
				);

				$this->add_responsive_control(
					'sticky_offset',
					array(
						'label'      => __( 'Distance from the top when stuck', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::SLIDER,
						'size_units' => array( 'px' ),
						'range'      => array( 'px' => array( 'min' => 0, 'max' => 300 ) ),
						'default'    => array( 'unit' => 'px', 'size' => 24 ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-itinerary--sticky' => 'top: {{SIZE}}{{UNIT}};',
						),
						'condition'  => array( 'sticky' => 'yes' ),
					)
				);

				$this->end_controls_section();
			}

			private function cr_style_box() {

				$this->start_controls_section(
					'style_box',
					array(
						'label' => __( 'Box', 'cr-teaching-schedule' ),
						'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
					)
				);

				$this->add_group_control(
					\Elementor\Group_Control_Background::get_type(),
					array( 'name' => 'box_bg', 'selector' => '{{WRAPPER}} .cr-itinerary' )
				);

				$this->add_control(
					'box_border_style',
					array(
						'label'     => __( 'Border style', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::SELECT,
						'default'   => 'none',
						'options'   => array(
							'none'   => __( 'None', 'cr-teaching-schedule' ),
							'solid'  => __( 'Solid', 'cr-teaching-schedule' ),
							'dashed' => __( 'Dashed', 'cr-teaching-schedule' ),
							'dotted' => __( 'Dotted', 'cr-teaching-schedule' ),
						),
						'selectors' => array(
							'{{WRAPPER}} .cr-itinerary' => 'border-style: {{VALUE}};',
						),
					)
				);

				$this->add_responsive_control(
					'box_border_width',
					array(
						'label'       => __( 'Border width', 'cr-teaching-schedule' ),
						'description' => __( 'Responsive, so the divider can be switched off on phones where the itinerary sits above the list.', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::DIMENSIONS,
						'size_units'  => array( 'px' ),
						'selectors'   => array(
							'{{WRAPPER}} .cr-itinerary' => 'border-width: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
						),
						'condition'   => array( 'box_border_style!' => 'none' ),
					)
				);

				$this->add_control(
					'box_border_color',
					array(
						'label'     => __( 'Border colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array(
							'{{WRAPPER}} .cr-itinerary' => 'border-color: {{VALUE}};',
						),
						'condition' => array( 'box_border_style!' => 'none' ),
					)
				);

				$this->add_responsive_control(
					'box_radius',
					array(
						'label'      => __( 'Corner rounding', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', '%' ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-itinerary' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
						),
					)
				);

				$this->add_group_control(
					\Elementor\Group_Control_Box_Shadow::get_type(),
					array( 'name' => 'box_shadow', 'selector' => '{{WRAPPER}} .cr-itinerary' )
				);

				$this->add_responsive_control(
					'box_padding',
					array(
						'label'      => __( 'Padding', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', 'em' ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-itinerary' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
						),
					)
				);

				$this->end_controls_section();
			}

			private function cr_style_title() {

				$this->start_controls_section(
					'style_title',
					array(
						'label' => __( 'Title', 'cr-teaching-schedule' ),
						'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
					)
				);

				$this->add_group_control(
					\Elementor\Group_Control_Typography::get_type(),
					array( 'name' => 'title_typography', 'selector' => '{{WRAPPER}} .cr-itinerary__title' )
				);

				$this->add_control(
					'title_color',
					array(
						'label'     => __( 'Colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array(
							'{{WRAPPER}} .cr-itinerary__title' => 'color: {{VALUE}};',
						),
					)
				);

				$this->add_responsive_control(
					'title_align',
					array(
						'label'     => __( 'Alignment', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::CHOOSE,
						'options'   => array(
							'left'   => array( 'title' => __( 'Left', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-left' ),
							'center' => array( 'title' => __( 'Centre', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-center' ),
							'right'  => array( 'title' => __( 'Right', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-right' ),
						),
						'selectors' => array(
							'{{WRAPPER}} .cr-itinerary__title' => 'text-align: {{VALUE}};',
						),
					)
				);

				$this->add_responsive_control(
					'title_spacing',
					array(
						'label'      => __( 'Space below', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::SLIDER,
						'size_units' => array( 'px' ),
						'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-itinerary__title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
						),
					)
				);

				$this->end_controls_section();
			}

			private function cr_style_links() {

				$this->start_controls_section(
					'style_links',
					array(
						'label' => __( 'Country links', 'cr-teaching-schedule' ),
						'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
					)
				);

				$this->add_group_control(
					\Elementor\Group_Control_Typography::get_type(),
					array( 'name' => 'link_typography', 'selector' => '{{WRAPPER}} .cr-itinerary__link' )
				);

				$this->add_responsive_control(
					'link_align',
					array(
						'label'     => __( 'Alignment', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::CHOOSE,
						'options'   => array(
							'left'   => array( 'title' => __( 'Left', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-left' ),
							'center' => array( 'title' => __( 'Centre', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-center' ),
							'right'  => array( 'title' => __( 'Right', 'cr-teaching-schedule' ), 'icon' => 'eicon-text-align-right' ),
						),
						'selectors' => array(
							'{{WRAPPER}} .cr-itinerary__link' => 'text-align: {{VALUE}};',
						),
					)
				);

				$this->add_responsive_control(
					'link_padding',
					array(
						'label'      => __( 'Link padding', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::DIMENSIONS,
						'size_units' => array( 'px', 'em' ),
						'default'    => array( 'unit' => 'px', 'top' => '7', 'right' => '10', 'bottom' => '7', 'left' => '12', 'isLinked' => false ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-itinerary__link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
						),
					)
				);

				$this->add_responsive_control(
					'link_gap',
					array(
						'label'      => __( 'Space between links', 'cr-teaching-schedule' ),
						'type'       => \Elementor\Controls_Manager::SLIDER,
						'size_units' => array( 'px' ),
						'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
						'default'    => array( 'unit' => 'px', 'size' => 2 ),
						'selectors'  => array(
							'{{WRAPPER}} .cr-itinerary__nav' => 'gap: {{SIZE}}{{UNIT}};',
						),
					)
				);

				$this->start_controls_tabs( 'link_tabs' );

				$this->start_controls_tab( 'link_normal', array( 'label' => __( 'Normal', 'cr-teaching-schedule' ) ) );

				$this->add_control(
					'link_color',
					array(
						'label'     => __( 'Colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link' => 'color: {{VALUE}};' ),
					)
				);

				$this->add_control(
					'link_bg',
					array(
						'label'     => __( 'Background', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link' => 'background-color: {{VALUE}};' ),
					)
				);

				$this->add_group_control(
					\Elementor\Group_Control_Border::get_type(),
					array( 'name' => 'link_border', 'selector' => '{{WRAPPER}} .cr-itinerary__link' )
				);

				$this->end_controls_tab();

				$this->start_controls_tab( 'link_hover', array( 'label' => __( 'Hover', 'cr-teaching-schedule' ) ) );

				$this->add_control(
					'link_color_hover',
					array(
						'label'     => __( 'Colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link:hover' => 'color: {{VALUE}};' ),
					)
				);

				$this->add_control(
					'link_bg_hover',
					array(
						'label'     => __( 'Background', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link:hover' => 'background-color: {{VALUE}};' ),
					)
				);

				$this->add_control(
					'link_border_color_hover',
					array(
						'label'     => __( 'Border colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link:hover' => 'border-color: {{VALUE}};' ),
					)
				);

				$this->end_controls_tab();

				$this->start_controls_tab( 'link_current', array( 'label' => __( 'In view', 'cr-teaching-schedule' ) ) );

				$this->add_control(
					'link_color_current',
					array(
						'label'       => __( 'Colour', 'cr-teaching-schedule' ),
						'description' => __( 'Applies to the country currently on screen in the schedule.', 'cr-teaching-schedule' ),
						'type'        => \Elementor\Controls_Manager::COLOR,
						'selectors'   => array( '{{WRAPPER}} .cr-itinerary__link.is-current' => 'color: {{VALUE}};' ),
					)
				);

				$this->add_control(
					'link_bg_current',
					array(
						'label'     => __( 'Background', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link.is-current' => 'background-color: {{VALUE}};' ),
					)
				);

				$this->add_control(
					'link_border_color_current',
					array(
						'label'     => __( 'Border colour', 'cr-teaching-schedule' ),
						'type'      => \Elementor\Controls_Manager::COLOR,
						'selectors' => array( '{{WRAPPER}} .cr-itinerary__link.is-current' => 'border-color: {{VALUE}};' ),
					)
				);

				$this->end_controls_tab();

				$this->end_controls_tabs();

				$this->end_controls_section();
			}

			private function cr_style_dates() {

				$this->cr_section( 'style_dates', __( 'Dates', 'cr-teaching-schedule' ) );
				$this->cr_part_controls( 'dates', '{{WRAPPER}} .cr-itinerary__dates', array( 'hover' => '{{WRAPPER}} .cr-itinerary__link:hover .cr-itinerary__dates' ) );
				$this->add_control( 'sep_heading', array( 'label' => __( 'Sign between country and dates', 'cr-teaching-schedule' ), 'type' => \Elementor\Controls_Manager::HEADING, 'separator' => 'before' ) );
				$this->cr_part_controls( 'sep', '{{WRAPPER}} .cr-itinerary__sep', array( 'background' => false, 'border' => false, 'radius' => false, 'shadow' => false, 'padding' => false ) );
				$this->end_controls_section();
			}

			protected function render() {
				try {
					$this->cr_render_itinerary();
				} catch ( \Throwable $e ) {
					cr_sched_catch_throwable( 'itinerary-render', $e );
				}
			}

			private function cr_render_itinerary() {

				$s        = $this->get_settings_for_display();
				$schedule = ! empty( $s['schedule_id'] ) ? sanitize_title( $s['schedule_id'] ) : 'main';
				$group_by = ! empty( $s['group_by'] ) ? $s['group_by'] : 'country';
				$other    = ! empty( $s['other_label'] ) ? $s['other_label'] : __( 'Not yet placed', 'cr-teaching-schedule' );
				$query    = ! empty( $s['query_id'] ) ? $s['query_id'] : 0;
				$base     = '';
				$source   = array();

				// On another page than the schedule: follow the schedule there.
				if ( ! empty( $s['source_page']['url'] ) ) {
					$base   = strtok( (string) $s['source_page']['url'], '#' );
					$source = cr_sched_page_settings( url_to_postid( $base ) );

					if ( $source ) {
						$query    = ! empty( $source['query_id'] ) ? $source['query_id'] : $query;
						$schedule = ! empty( $source['schedule_id'] ) ? sanitize_title( $source['schedule_id'] ) : 'main';
					}
				}

				$items = cr_sched_rows( $query );

				if ( empty( $items ) ) {
					if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
						echo '<p>' . esc_html__( 'Pick the same query the schedule uses to see the itinerary.', 'cr-teaching-schedule' ) . '</p>';
					}
					return;
				}

				$groups  = cr_sched_group_rows( $items, $group_by, $other, 'none' );

				if ( $source && 'country' === $group_by ) {
					$groups = cr_sched_merge_tba( $groups, cr_sched_tba_groups( $source ) );
				}

				$inline  = $this->cr_on( $s, 'one_line' );
				$month   = $this->cr_on( $s, 'full_months' ) ? 'F' : 'M';
				$year    = ! $this->cr_on( $s, 'hide_year' );
				$today   = wp_date( 'Y-m-d' );
				$classes = array( 'cr-itinerary' );

				if ( $inline ) {
					$classes[] = 'cr-itinerary--inline';
				}

				if ( $this->cr_on( $s, 'sticky' ) ) {
					$classes[] = 'cr-itinerary--sticky';
				}

				printf(
					'<nav class="%1$s" data-schedule="%2$s" aria-label="%3$s">',
					esc_attr( implode( ' ', $classes ) ),
					esc_attr( $schedule ),
					esc_attr__( 'Itinerary', 'cr-teaching-schedule' )
				);

				if ( ! empty( $s['title'] ) ) {
					echo '<div class="cr-itinerary__title">' . esc_html( $s['title'] ) . '</div>';
				}

				echo '<div class="cr-itinerary__nav">';

				foreach ( $groups as $key => $group ) {

					$tba = ! empty( $group['tba'] );

					if ( $tba && empty( $group['nav'] ) ) {
						continue;
					}

					if ( ! $tba && $this->cr_on( $s, 'hide_past' ) && $group['last'] && wp_date( 'Y-m-d', $group['last'] ) < $today ) {
						continue;
					}

					$nav_dates = '';

					if ( $this->cr_on( $s, 'show_range' ) ) {
						$nav_dates = $tba ? $group['badge'] : cr_sched_date_range( $group['first'], $group['last'], $month, $year );
					}

					$sep = ( $inline && $nav_dates && isset( $s['separator'] ) ) ? trim( (string) $s['separator'] ) : '';
					$gap = ( $inline && $nav_dates ) ? '<span class="cr-itinerary__sep"> ' . ( '' !== $sep ? esc_html( $sep ) . ' ' : '' ) . '</span>' : '';

					printf(
						'<a class="cr-itinerary__link" href="%1$s" data-group="%2$s"><span class="cr-itinerary__label">%3$s</span>%4$s%5$s</a>',
						esc_url( $base . '#cr-sched-' . $schedule . '-' . $key ),
						esc_attr( 'cr-sched-' . $schedule . '-' . $key ),
						esc_html( $group['label'] ),
						$gap,
						$nav_dates ? '<span class="cr-itinerary__dates">' . esc_html( $nav_dates ) . '</span>' : ''
					);
				}

				echo '</div></nav>';
			}
		}
	}

	$widgets_manager->register( new CR_Teaching_Schedule_Widget() );
	$widgets_manager->register( new CR_Teaching_Itinerary_Widget() );

	try {
		require_once __DIR__ . '/includes/class-cr-teaching-globe.php';
		if ( class_exists( 'CR_Teaching_Globe_Widget' ) ) {
			$widgets_manager->register( new CR_Teaching_Globe_Widget() );
		}
	} catch ( \Throwable $e ) {
		cr_sched_catch_throwable( 'globe-register', $e );
	}

	} catch ( \Throwable $e ) {
		if ( function_exists( 'cr_sched_catch_throwable' ) ) {
			cr_sched_catch_throwable( 'register', $e );
		}
	}
} );
