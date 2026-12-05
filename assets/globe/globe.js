/*
 * Teaching Globe: a slowly turning globe that shows the year's teaching
 * journeys. Drawn on a canvas with D3 (window.CRGlobeLib) and the Natural
 * Earth 1:110m map (public domain, world-atlas 2.0.2).
 *
 * Every colour is read from CSS custom properties on .cr-globe__stage, so the
 * Elementor Style tab controls them.
 */
(function () {
	'use strict';

	var worlds = {};

	function loadWorld(url) {
		if (!worlds[url]) {
			worlds[url] = fetch(url, { credentials: 'same-origin' }).then(function (response) {
				if (!response.ok) { throw new Error('Could not load the map.'); }
				return response.json();
			}).then(function (topology) {
				var lib = window.CRGlobeLib;
				var countries = topology.objects.countries;
				var features = {};
				lib.topo.feature(topology, countries).features.forEach(function (f) { features[String(f.id)] = f; });
				return {
					features: features,
					land: lib.topo.feature(topology, topology.objects.land),
					borders: lib.topo.mesh(topology, countries, function (a, b) { return a !== b; }),
					grid: lib.geo.geoGraticule().step([30, 30])()
				};
			}).catch(function (error) {
				delete worlds[url];
				throw error;
			});
		}
		return worlds[url];
	}

	function clamp(v, min, max) { return Math.min(max, Math.max(min, v)); }
	function wrap(a) { return ((a + 180) % 360 + 360) % 360 - 180; }

	/* Any CSS colour to [r, g, b, a] through the canvas itself. */
	function rgba(ctx, color, fallback) {
		ctx.fillStyle = '#000';
		ctx.fillStyle = color || fallback;
		var c = ctx.fillStyle;
		if (c.charAt(0) === '#') {
			return [parseInt(c.substr(1, 2), 16), parseInt(c.substr(3, 2), 16), parseInt(c.substr(5, 2), 16), 1];
		}
		var m = c.match(/[\d.]+/g) || [0, 0, 0, 1];
		return [+m[0], +m[1], +m[2], m[3] === undefined ? 1 : +m[3]];
	}
	function css(c, alpha) { return 'rgba(' + c[0] + ',' + c[1] + ',' + c[2] + ',' + (c[3] * alpha) + ')'; }

	function mount(root) {
		if (!root || root._crGlobe) { return; }
		var controller = { aborted: false };
		root._crGlobe = controller;

		var lib = window.CRGlobeLib;
		var stage = root.querySelector('.cr-globe__stage');
		var canvas = root.querySelector('.cr-globe__canvas');
		var card = root.querySelector('.cr-globe__card');
		if (!lib || !stage || !canvas || !window.fetch) { return; }
		var ctx = canvas.getContext('2d');
		if (!ctx) { return; }

		var legs = [];
		try { legs = JSON.parse(root.getAttribute('data-legs') || '[]'); } catch (e) { legs = []; }

		var rpm = parseFloat(root.getAttribute('data-rpm') || '0') || 0;
		var start = (root.getAttribute('data-start') || '60,12').split(',').map(Number);
		var reduced = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

		loadWorld(root.getAttribute('data-world')).then(function (world) {
			if (controller.aborted) { return; }
			run(world);
		}).catch(function () {
			root.classList.add('cr-globe--no-map');
		});

		function run(world) {
			var geo = lib.geo;
			var projection = geo.geoOrthographic().clipAngle(90).precision(0.4);
			var path = geo.geoPath(projection, ctx);
			var center = [start[0] || 0, start[1] || 0];
			var view = null, colors = null, frame = 0, last, gesture = null, hover = null, selected = null, onScreen = true;

			// Each leg: its country shapes and the point the journey line passes.
			legs.forEach(function (leg) {
				leg.shapes = (leg.iso || []).map(function (id) { return world.features[String(id)]; }).filter(Boolean);
				if (!leg.point && leg.shapes.length) { leg.point = geo.geoCentroid({ type: 'FeatureCollection', features: leg.shapes }); }
			});
			var stops = legs.filter(function (leg) { return leg.point; });

			function readColors() {
				var s = getComputedStyle(stage);
				function v(name, fallback) { return (s.getPropertyValue(name) || '').trim() || fallback; }
				colors = {
					ocean: v('--crg-ocean', '#FBF6EE'),
					oceanEdge: v('--crg-ocean-edge', '#F1E6D8'),
					land: v('--crg-land', '#E7DDD1'),
					border: v('--crg-border', '#FFFFFF'),
					grid: v('--crg-grid', '#EADFD3'),
					visit: v('--crg-visit', '#73022D'),
					past: v('--crg-past', '#CDBFB2'),
					next: v('--crg-next', '#D99400'),
					tba: v('--crg-tba', '#F3E3C3'),
					tbaLine: v('--crg-tba-line', '#B98A2E'),
					line: v('--crg-line', '#73022D'),
					rim: v('--crg-rim', '#D9C8B4'),
					lineWidth: parseFloat(v('--crg-line-width', '1.6')) || 1.6,
					fade: clamp(parseFloat(v('--crg-fade', '0.7')), 0, 1),
					fadeWidth: clamp(parseFloat(v('--crg-fade-width', '0.22')), 0.02, 0.9)
				};
				colors.edge = rgba(ctx, colors.oceanEdge, '#F1E6D8');
			}

			function resize() {
				var w = stage.clientWidth, h = stage.clientHeight;
				if (w < 30 || h < 30) { return; }
				var ratio = Math.min(window.devicePixelRatio || 1, 2.5);
				canvas.width = Math.round(w * ratio);
				canvas.height = Math.round(h * ratio);
				ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
				var r = Math.min(w, h) / 2 - 2;
				projection.translate([w / 2, h / 2]).scale(r);
				readColors();
				view = { w: w, h: h, x: w / 2, y: h / 2, r: r };
				schedule();
			}

			function paint(shape, fill, stroke, width, dash) {
				ctx.beginPath();
				path(shape);
				if (fill) { ctx.fillStyle = fill; ctx.fill(); }
				if (stroke) {
					ctx.setLineDash(dash || []);
					ctx.strokeStyle = stroke; ctx.lineWidth = width; ctx.stroke();
					ctx.setLineDash([]);
				}
			}

			function dot(p, r) { ctx.beginPath(); ctx.arc(p[0], p[1], r, 0, Math.PI * 2); }

			function visible(point) { return geo.geoDistance(point, center) < Math.PI / 2 - 0.03; }

			function draw() {
				var c = colors, x = view.x, y = view.y, r = view.r;
				projection.rotate([-center[0], -center[1], 0]);
				ctx.clearRect(0, 0, view.w, view.h);

				ctx.save();
				dot([x, y], r);
				ctx.clip();

				var water = ctx.createRadialGradient(x - r * 0.3, y - r * 0.36, 0, x, y, r);
				water.addColorStop(0, '#FFFFFF');
				water.addColorStop(0.7, c.ocean);
				water.addColorStop(1, c.oceanEdge);
				ctx.fillStyle = water;
				ctx.fillRect(0, 0, view.w, view.h);

				paint(world.grid, null, c.grid, 0.7);
				paint(world.land, c.land);

				legs.forEach(function (leg) {
					if (!leg.tba) { return; }
					leg.shapes.forEach(function (s) { paint(s, c.tba); });
				});
				paint(world.borders, null, c.border, 0.7);
				legs.forEach(function (leg) {
					var fill = leg.tba ? null : (leg.state === 'past' ? c.past : c.visit);
					var active = leg === hover || leg === selected;
					leg.shapes.forEach(function (s) {
						if (leg.tba) {
							paint(s, active ? c.tba : null, c.tbaLine, active ? 1.4 : 0.9, [3, 2.5]);
						} else {
							paint(s, fill, '#FFFFFF', active ? 1.6 : 0.8);
						}
					});
				});

				// The journey, leg to leg in date order (great circles, cut at the horizon).
				for (var i = 0; i < stops.length - 1; i++) {
					var a = stops[i], b = stops[i + 1];
					ctx.globalAlpha = b.tba ? 0.75 : 0.85;
					paint({ type: 'LineString', coordinates: [a.point, b.point] }, null,
						a.state === 'past' && b.state === 'past' ? c.past : c.line, c.lineWidth, b.tba ? [4, 4] : null);
					ctx.globalAlpha = 1;
				}

				// Fade towards the horizon: the edge of the globe melts into its ocean colour.
				if (c.fade > 0) {
					var fade = ctx.createRadialGradient(x, y, r * (1 - c.fadeWidth), x, y, r);
					fade.addColorStop(0, css(c.edge, 0));
					fade.addColorStop(0.55, css(c.edge, c.fade * 0.35));
					fade.addColorStop(1, css(c.edge, c.fade));
					ctx.fillStyle = fade;
					ctx.fillRect(0, 0, view.w, view.h);
				}
				ctx.restore();

				// Stops on top of the fade, so the markers stay crisp.
				stops.forEach(function (leg) {
					if (!visible(leg.point)) { return; }
					var p = projection(leg.point);
					if (leg.state === 'next' || leg.state === 'now') {
						ctx.globalAlpha = 0.18; dot(p, 15); ctx.fillStyle = c.next; ctx.fill();
						ctx.globalAlpha = 0.32; dot(p, 9); ctx.fill();
						ctx.globalAlpha = 1; dot(p, 5); ctx.fill();
						ctx.lineWidth = 2; ctx.strokeStyle = '#FFFFFF'; ctx.stroke();
					} else if (leg.tba) {
						dot(p, 4.5); ctx.fillStyle = '#FFFFFF'; ctx.fill();
						ctx.setLineDash([2, 2]); ctx.lineWidth = 1.6; ctx.strokeStyle = c.tbaLine; ctx.stroke(); ctx.setLineDash([]);
					} else {
						dot(p, 4); ctx.fillStyle = '#FFFFFF'; ctx.fill();
						ctx.lineWidth = 2; ctx.strokeStyle = leg.state === 'past' ? c.past : c.line; ctx.stroke();
					}
				});

				dot([x, y], r);
				ctx.lineWidth = 1; ctx.strokeStyle = c.rim; ctx.stroke();

				placeCard();
			}

			/* The card follows its country while the globe is still. */
			function placeCard() {
				var leg = selected || hover;
				if (!card) { return; }
				if (!leg || !leg.point || !visible(leg.point)) { card.hidden = true; return; }
				fillCard(leg);
				card.hidden = false;
				var p = projection(leg.point);
				var cw = card.offsetWidth, ch = card.offsetHeight;
				// Beside the country, never on top of it.
				var box = leg.shapes.length ? path.bounds({ type: 'FeatureCollection', features: leg.shapes }) : [[p[0] - 6, p[1] - 6], [p[0] + 6, p[1] + 6]];
				var x0 = Math.max(box[0][0], 0), x1 = Math.min(box[1][0], view.w);
				var right = x1 + 14, leftSide = x0 - cw - 14;
				var left = (p[0] < view.x && right + cw <= view.w) || leftSide < 4 ? right : leftSide;
				var top = (Math.max(box[0][1], 0) + Math.min(box[1][1], view.h)) / 2 - ch / 2;
				left = clamp(left, 4, view.w - cw - 4);
				top = clamp(top, 4, view.h - ch - 4);
				card.style.transform = 'translate(' + Math.round(left) + 'px,' + Math.round(top) + 'px)';
			}

			function fillCard(leg) {
				if (card._leg === leg) { return; }
				card._leg = leg;
				var set = function (sel, text) {
					var el = card.querySelector(sel);
					if (!el) { return; }
					el.textContent = text || '';
					el.hidden = !text;
				};
				set('.cr-globe__card-eyebrow', leg.badge);
				set('.cr-globe__card-name', leg.label);
				set('.cr-globe__card-dates', [leg.dates, leg.count].filter(Boolean).join(' · '));
				var link = card.querySelector('.cr-globe__card-link');
				if (link) { link.setAttribute('href', '#' + leg.anchor); }
				card.classList.toggle('is-next', leg.state === 'next' || leg.state === 'now');
				card.classList.toggle('is-tba', !!leg.tba);
			}

			function schedule() { if (!frame && !controller.aborted) { frame = requestAnimationFrame(render); } }

			function spinning() {
				return rpm > 0 && onScreen && !document.hidden && !reduced.matches && !gesture && !hover && !selected;
			}

			function render(now) {
				frame = 0;
				if (!view || !root.isConnected) { return; }
				if (spinning()) {
					var elapsed = last === undefined ? 0 : now - last;
					if (last !== undefined && elapsed < 30) { schedule(); return; }
					center[0] = wrap(center[0] + rpm * 360 * elapsed / 60000);
					last = now;
				} else {
					last = undefined;
				}
				draw();
				if (spinning()) { schedule(); }
			}

			/* Smoothly turn to a point. */
			function turnTo(point) {
				if (!point) { return; }
				var from = center.slice(), to = [point[0], clamp(point[1], -60, 60)];
				var d = wrap(to[0] - from[0]);
				if (reduced.matches) { center = [wrap(from[0] + d), to[1]]; schedule(); return; }
				var t0 = null;
				function step(ts) {
					if (controller.aborted) { return; }
					if (t0 === null) { t0 = ts; }
					var k = clamp((ts - t0) / 700, 0, 1), e = k < 0.5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2;
					center = [wrap(from[0] + d * e), from[1] + (to[1] - from[1]) * e];
					draw();
					if (k < 1) { requestAnimationFrame(step); }
				}
				requestAnimationFrame(step);
			}

			function legAt(event) {
				if (!view) { return null; }
				var rect = canvas.getBoundingClientRect();
				var px = event.clientX - rect.left, py = event.clientY - rect.top;
				if (Math.hypot(px - view.x, py - view.y) >= view.r) { return null; }
				var point = projection.invert([px, py]);
				for (var i = 0; i < legs.length; i++) {
					var leg = legs[i];
					for (var j = 0; j < leg.shapes.length; j++) {
						if (geo.geoContains(leg.shapes[j], point)) { return leg; }
					}
					if (leg.point && !leg.shapes.length && visible(leg.point)) {
						var p = projection(leg.point);
						if (Math.hypot(p[0] - px, p[1] - py) < 12) { return leg; }
					}
				}
				return null;
			}

			function go(leg) {
				if (!leg || !leg.anchor) { return; }
				var target = document.getElementById(leg.anchor);
				if (!target) { return; }
				target.scrollIntoView({ behavior: reduced.matches ? 'auto' : 'smooth', block: 'start' });
				if (window.history && history.replaceState) { history.replaceState(null, '', '#' + leg.anchor); }
				target.classList.remove('is-flash');
				void target.offsetWidth;
				target.classList.add('is-flash');
				setTimeout(function () { target.classList.remove('is-flash'); }, 1800);
			}

			canvas.addEventListener('pointerdown', function (event) {
				if (!event.isPrimary || event.button !== 0 || !view) { return; }
				gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, center: center.slice(), moved: false, type: event.pointerType };
				try { canvas.setPointerCapture(event.pointerId); } catch (e) {}
			});
			canvas.addEventListener('pointermove', function (event) {
				if (!gesture || gesture.id !== event.pointerId) {
					if (event.pointerType === 'mouse') {
						var leg = legAt(event);
						canvas.classList.toggle('is-over', !!leg);
						if (leg !== hover) { hover = leg; schedule(); }
					}
					return;
				}
				var dx = event.clientX - gesture.x, dy = event.clientY - gesture.y;
				if (!gesture.moved && Math.hypot(dx, dy) < 5) { return; }
				gesture.moved = true;
				canvas.classList.add('is-dragging');
				var k = 70 / view.r;
				center = [wrap(gesture.center[0] - dx * k), clamp(gesture.center[1] + dy * k, -80, 80)];
				schedule();
			});
			function stop(event) {
				if (!gesture || gesture.id !== event.pointerId) { return; }
				var tap = event.type === 'pointerup' && !gesture.moved;
				var type = gesture.type;
				gesture = null;
				canvas.classList.remove('is-dragging');
				if (tap) {
					var leg = legAt(event);
					if (type === 'mouse') {
						go(leg);
					} else if (leg && leg === selected) {
						go(leg);
					} else {
						selected = leg;
					}
				}
				schedule();
			}
			canvas.addEventListener('pointerup', stop);
			canvas.addEventListener('pointercancel', stop);
			canvas.addEventListener('pointerleave', function (event) {
				if (card && event.relatedTarget && card.contains(event.relatedTarget)) { selected = hover; return; }
				if (event.pointerType === 'mouse' && !gesture && hover) { hover = null; canvas.classList.remove('is-over'); schedule(); }
			});

			// The country list: hover turns the globe, a click scrolls down.
			Array.prototype.forEach.call(root.querySelectorAll('[data-leg]'), function (item) {
				var leg = legs[+item.getAttribute('data-leg')];
				if (!leg) { return; }
				item.addEventListener('mouseenter', function () { selected = leg; turnTo(leg.point); });
				item.addEventListener('focus', function () { selected = leg; turnTo(leg.point); });
				item.addEventListener('mouseleave', function () { if (selected === leg) { selected = null; schedule(); } });
				item.addEventListener('blur', function () { if (selected === leg) { selected = null; schedule(); } });
				item.addEventListener('click', function (event) {
					if (!document.getElementById(leg.anchor)) { return; }
					event.preventDefault();
					go(leg);
				});
			});
			if (card) {
				card.addEventListener('mouseenter', function () { if (hover) { selected = hover; } });
				card.addEventListener('mouseleave', function () { selected = null; hover = null; schedule(); });
				var link = card.querySelector('.cr-globe__card-link');
				if (link) {
					link.addEventListener('click', function (event) {
						var leg = card._leg;
						if (leg && document.getElementById(leg.anchor)) { event.preventDefault(); go(leg); }
					});
				}
			}
			document.addEventListener('pointerdown', function (event) {
				if (selected && !root.contains(event.target)) { selected = null; schedule(); }
			});

			// Start on the next stop, so the first thing people see is where Rinpoche goes next.
			var first = legs.filter(function (l) { return l.state === 'now' || l.state === 'next'; })[0];
			if (first && first.point && root.getAttribute('data-start-next') === '1') {
				center = [first.point[0] - 25, clamp(first.point[1] + 10, -40, 40)];
			}

			resize();
			if (window.ResizeObserver) { new ResizeObserver(resize).observe(stage); } else { window.addEventListener('resize', resize); }
			if ('IntersectionObserver' in window) {
				new IntersectionObserver(function (entries) { onScreen = entries[0].isIntersecting; schedule(); }).observe(stage);
			}
			document.addEventListener('visibilitychange', function () { last = undefined; schedule(); });
			if (reduced.addEventListener) { reduced.addEventListener('change', schedule); }
			root.classList.add('is-ready');
			controller.redraw = function () { readColors(); schedule(); };
		}
	}

	function boot(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll('.cr-globe'), mount);
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { boot(); }); } else { boot(); }

	if (window.jQuery) {
		jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && elementorFrontend.hooks) {
				elementorFrontend.hooks.addAction('frontend/element_ready/cr-teaching-globe.default', function ($scope) { boot($scope[0]); });
			}
		});
	}
})();
