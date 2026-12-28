$(function () {
	"use strict";
	/* perfect scrol bar */
	if($(window).lenght >= 0){
		new PerfectScrollbar('.header-message-list');
		new PerfectScrollbar('.header-notifications-list');
	}

	// search bar
	$(".mobile-search-icon").on("click", function () {
		$(".search-bar").addClass("full-search-bar");
		$(".page-wrapper").addClass("search-overlay");
	});
	$(".search-close").on("click", function () {
		$(".search-bar").removeClass("full-search-bar");
		$(".page-wrapper").removeClass("search-overlay");
	});
	$(".mobile-toggle-menu").on("click", function () {
		$(".wrapper").addClass("toggled");
	});

	// toggle menu button
	$(".toggle-icon").click(function () {
		if ($(".wrapper").hasClass("toggled")) {
			// unpin sidebar when hovered
			$(".wrapper").removeClass("toggled");
			$(".sidebar-wrapper").unbind("hover");
		} else {
			$(".wrapper").addClass("toggled");
			$(".sidebar-wrapper").hover(function () {
				$(".wrapper").addClass("sidebar-hovered");
			}, function () {
				$(".wrapper").removeClass("sidebar-hovered");
			})
		}
	});

	// Ease discrete mouse-wheel steps without taking over precision gestures.
	const adminShell = document.querySelector('[data-admin-scroll] body.admin-glass > .wrapper');
	const wheelMotion = window.matchMedia('(prefers-reduced-motion: no-preference)');
	const pixelNotches = new Set([100, 120, 200, 240, 300, 360]);
	let wheelFrame = 0;
	let wheelScroll = null;

	function stopWheelScroll() {
		cancelAnimationFrame(wheelFrame);
		wheelFrame = 0;
		wheelScroll = null;
	}

	function animateWheelScroll(now) {
		const motion = wheelScroll;
		if (!motion || !motion.scroller.isConnected || motion.scroller.scrollTop !== motion.last) {
			stopWheelScroll();
			return;
		}
		const dt = Math.max(1, Math.min(40, now - motion.time));
		const distance = motion.end - motion.position;
		const done = Math.abs(distance) <= 1;
		motion.position = done ? motion.end : motion.position + distance * (1 - Math.exp(-dt / 56));
		motion.time = now;
		motion.scroller.scrollTo({ top: motion.position, behavior: 'instant' });
		motion.last = motion.scroller.scrollTop;
		if (done) stopWheelScroll();
		else wheelFrame = requestAnimationFrame(animateWheelScroll);
	}

	function softenWheelStep(event) {
		const { deltaMode, deltaX, deltaY, deltaZ } = event;
		const lineStep = deltaMode === WheelEvent.DOM_DELTA_LINE;
		const pixelStep = deltaMode === WheelEvent.DOM_DELTA_PIXEL && pixelNotches.has(Math.abs(deltaY));
		const element = event.target;
		const area = element instanceof Element && element.closest('.page-content');
		if (!area || !event.cancelable || event.defaultPrevented || !deltaY || deltaX || deltaZ ||
			event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || !(lineStep || pixelStep) ||
			document.body.classList.contains('modal-open') ||
			element.closest('input, select, textarea, [contenteditable], .select2-container, .dropdown-menu, .modal, .offcanvas')) {
			stopWheelScroll();
			return;
		}
		// Scroll only the main page. Leave the sidebar and nested panes native.
		for (let node = element; node && node !== adminShell; node = node.parentElement) {
			if (node.scrollHeight > node.clientHeight + 1 && /^(auto|scroll|overlay)$/.test(getComputedStyle(node).overflowY)) {
				stopWheelScroll();
				return;
			}
		}
		const scroller = document.scrollingElement;
		const position = scroller.scrollTop;
		const step = deltaY * (lineStep ? (parseFloat(getComputedStyle(area).lineHeight) || 16) : 1);
		const continuing = wheelScroll && wheelScroll.scroller === scroller && wheelScroll.last === position &&
			Math.sign(wheelScroll.end - position) === Math.sign(step);
		const base = continuing ? wheelScroll.end : position;
		const end = Math.max(0, Math.min(scroller.scrollHeight - scroller.clientHeight, base + step));
		if (end === position) {
			stopWheelScroll();
			return;
		}

		event.preventDefault();
		if (continuing) wheelScroll.end = end;
		else {
			stopWheelScroll();
			wheelScroll = { scroller, position, end, last: position, time: performance.now() };
			wheelFrame = requestAnimationFrame(animateWheelScroll);
		}
	}

	if (adminShell) {
		const syncWheelMotion = () => {
			stopWheelScroll();
			if (wheelMotion.matches) adminShell.addEventListener('wheel', softenWheelStep, { passive: false });
			else adminShell.removeEventListener('wheel', softenWheelStep);
		};
		wheelMotion.addEventListener('change', syncWheelMotion);
		syncWheelMotion();
		for (const input of ['pointerdown', 'touchstart', 'keydown']) {
			adminShell.addEventListener(input, stopWheelScroll, { passive: true });
		}
	}

	/* Back To Top */
	const backToTop = document.querySelector('[data-admin-scroll] .back-to-top');
	if (backToTop) {
		const syncBackToTop = () => {
			const hide = window.scrollY <= 300;
			if (backToTop.hidden !== hide) backToTop.hidden = hide;
		};
		window.addEventListener('scroll', syncBackToTop, { passive: true });
		window.addEventListener('pageshow', syncBackToTop);
		syncBackToTop();

		backToTop.addEventListener('click', (event) => {
			stopWheelScroll();
			if (event.detail === 0) {
				const content = document.querySelector('.page-content');
				if (content) {
					if (!content.hasAttribute('tabindex')) content.tabIndex = -1;
					content.focus({ preventScroll: true });
				}
			}
			// The root scroll-behavior decides whether this jump is animated.
			window.scrollTo(0, 0);
		});
	}

	// === sidebar menu activation js
	$(function () {
		for (var i = window.location, o = $(".metismenu li a").filter(function () {
			return this.href == i;
		}).addClass("").parent().addClass("mm-active");;) {
			if (!o.is("li")) break;
			o = o.parent("").addClass("mm-show").parent("").addClass("mm-active");
		}
	});
	
	// metismenu
	$(function () {
		$('#menu').metisMenu();
	});
	// chat toggle
	$(".chat-toggle-btn").on("click", function () {
		$(".chat-wrapper").toggleClass("chat-toggled");
	});
	$(".chat-toggle-btn-mobile").on("click", function () {
		$(".chat-wrapper").removeClass("chat-toggled");
	});
	// email toggle
	$(".email-toggle-btn").on("click", function () {
		$(".email-wrapper").toggleClass("email-toggled");
	});
	$(".email-toggle-btn-mobile").on("click", function () {
		$(".email-wrapper").removeClass("email-toggled");
	});
	// compose mail
	$(".compose-mail-btn").on("click", function () {
		$(".compose-mail-popup").show();
	});
	$(".compose-mail-close").on("click", function () {
		$(".compose-mail-popup").hide();
	});
	/*switcher*/
	$(".switcher-btn").on("click", function () {
		$(".switcher-wrapper").toggleClass("switcher-toggled");
	});
	$(".close-switcher").on("click", function () {
		$(".switcher-wrapper").removeClass("switcher-toggled");
	});
	$("#lightmode").on("click", function () {
		$('html').attr('class', 'light-theme');
	});
	$("#darkmode").on("click", function () {
		$('html').attr('class', 'dark-theme');
	});
	$("#semidark").on("click", function () {
		$('html').attr('class', 'semi-dark');
	});
	$("#minimaltheme").on("click", function () {
		$('html').attr('class', 'minimal-theme');
	});
	$("#headercolor1").on("click", function () {
		$("html").addClass("color-header headercolor1");
		$("html").removeClass("headercolor2 headercolor3 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8");
	});
	$("#headercolor2").on("click", function () {
		$("html").addClass("color-header headercolor2");
		$("html").removeClass("headercolor1 headercolor3 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8");
	});
	$("#headercolor3").on("click", function () {
		$("html").addClass("color-header headercolor3");
		$("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8");
	});
	$("#headercolor4").on("click", function () {
		$("html").addClass("color-header headercolor4");
		$("html").removeClass("headercolor1 headercolor2 headercolor3 headercolor5 headercolor6 headercolor7 headercolor8");
	});
	$("#headercolor5").on("click", function () {
		$("html").addClass("color-header headercolor5");
		$("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor3 headercolor6 headercolor7 headercolor8");
	});
	$("#headercolor6").on("click", function () {
		$("html").addClass("color-header headercolor6");
		$("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor3 headercolor7 headercolor8");
	});
	$("#headercolor7").on("click", function () {
		$("html").addClass("color-header headercolor7");
		$("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor3 headercolor8");
	});
	$("#headercolor8").on("click", function () {
		$("html").addClass("color-header headercolor8");
		$("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor7 headercolor3");
	});
});
