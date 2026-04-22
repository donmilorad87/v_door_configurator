/**
 * Configurator open/close controller — vanilla JS, no jQuery.
 *
 * Click flow:
 *   1. User clicks CTA (or any #shbt button).
 *   2. Loader dialog becomes visible (backdrop + blur + spinner).
 *   3. We call window.visifibDoorConfigurator.mount() to bootstrap React
 *      (first click only; subsequent clicks reuse the mounted tree).
 *   4. App.tsx dispatches `visifib:ready` after its first useEffect.
 *   5. We hide the loader, remove `hidden` from the configurator wrapper,
 *      collapse the Elementor section holding the CTA, collapse #primary's
 *      bottom gap to 0, and push the locale-aware hash
 *      (#configurator or #configurateur) via the history API.
 *
 * Close flow:
 *   - Click .visifib-dc-close (or legacy #closebtn): hide configurator,
 *     unhide the CTA section, restore #primary's bottom gap to 60px,
 *     history.back() to pop the pushed hash.
 *   - popstate syncs the open state with the URL on browser back/forward.
 */
(function () {
	'use strict';

	var SECTION_SELECTOR = [
		'[data-element_type="section"]',
		'[data-element_type="container"]',
		'.elementor-top-section',
		'.e-con.e-parent',
		'section'
	].join(', ');

	var KNOWN_SLUGS = ['configurator', 'configurateur'];

	var mounted = false;
	var isOpen  = false;
	var hiddenSectionEl = null;

	// ------------------------------------------------------------------
	// Loader
	// ------------------------------------------------------------------
	function showLoader() {
		var el = document.getElementById('visifib-dc-loading');
		if (!el) return;
		// Native <dialog>: showModal() gives us the top-layer behavior +
		// the ::backdrop pseudo-element for the blurred overlay.
		if (typeof el.showModal === 'function') {
			if (!el.open) {
				try { el.showModal(); } catch (e) { el.setAttribute('open', ''); }
			}
		} else {
			// Fallback for browsers without <dialog> support.
			el.setAttribute('open', '');
		}
	}
	function hideLoader() {
		var el = document.getElementById('visifib-dc-loading');
		if (!el) return;
		if (typeof el.close === 'function' && el.open) {
			try { el.close(); } catch (e) { el.removeAttribute('open'); }
		} else {
			el.removeAttribute('open');
		}
	}

	// ------------------------------------------------------------------
	// URL / hash helpers
	// ------------------------------------------------------------------
	function getSlug() {
		return (window.visifibDoorConfigurator && window.visifibDoorConfigurator.url_slug) || 'configurator';
	}

	function currentHashSlug() {
		return (window.location.hash || '').replace(/^#/, '').toLowerCase();
	}

	function isOnConfiguratorHash() {
		return KNOWN_SLUGS.indexOf(currentHashSlug()) !== -1;
	}

	function pushConfiguratorHash() {
		var target = '#' + getSlug();
		if (window.location.hash === target) return;
		window.history.pushState({ visifibDcOpen: true }, '', target);
	}

	function popConfiguratorHash() {
		if (window.history.state && window.history.state.visifibDcOpen) {
			window.history.back();
		} else if (isOnConfiguratorHash()) {
			var base = window.location.pathname + window.location.search;
			window.history.replaceState({}, '', base);
		}
	}

	// ------------------------------------------------------------------
	// DOM helpers
	// ------------------------------------------------------------------
	function configuratorEl() {
		return document.querySelector('.visifib-dc-configurator');
	}

	function firstCtaAnchor() {
		return document.querySelector(
			'.visifib-dc-cta a[href="#configurator"], .visifib-dc-cta a[href="#configurateur"]'
		);
	}

	function closest(el, selector) {
		if (!el || typeof el.closest !== 'function') return null;
		return el.closest(selector);
	}

	function collapsePrimary() {
		var p = document.getElementById('primary');
		if (!p) return;
		p.classList.remove('visifib-dc-primary-restored');
		p.classList.add('visifib-dc-primary-collapsed');
	}
	function restorePrimary() {
		var p = document.getElementById('primary');
		if (!p) return;
		p.classList.remove('visifib-dc-primary-collapsed');
		p.classList.add('visifib-dc-primary-restored');
	}

	// ------------------------------------------------------------------
	// Open / close
	// ------------------------------------------------------------------
	function ensureMounted(onReady) {
		if (mounted) {
			if (typeof onReady === 'function') onReady();
			return;
		}
		function onceReady() {
			window.removeEventListener('visifib:ready', onceReady);
			mounted = true;
			if (typeof onReady === 'function') onReady();
		}
		window.addEventListener('visifib:ready', onceReady);
		if (window.visifibDoorConfigurator && typeof window.visifibDoorConfigurator.mount === 'function') {
			window.visifibDoorConfigurator.mount();
		} else {
			// Mount script not loaded — fail gracefully.
			hideLoader();
		}
	}

	function revealConfigurator(trigger) {
		var c = configuratorEl();
		if (!c) return;

		if (trigger) {
			var section = closest(trigger, SECTION_SELECTOR);
			if (section) {
				hiddenSectionEl = section;
				section.classList.add('visifib-dc-section-hidden');
			}
		}

		c.removeAttribute('hidden');
		collapsePrimary();
		hideLoader();
		isOpen = true;

		if (typeof c.scrollIntoView === 'function') {
			c.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
	}

	function openFrom(trigger) {
		if (isOpen) return;
		showLoader();
		ensureMounted(function () {
			revealConfigurator(trigger);
			pushConfiguratorHash();
		});
	}

	function closeConfigurator(skipHistory) {
		var c = configuratorEl();
		if (c) c.setAttribute('hidden', '');

		if (hiddenSectionEl) {
			hiddenSectionEl.classList.remove('visifib-dc-section-hidden');
			hiddenSectionEl = null;
		} else {
			var stale = document.querySelectorAll('.visifib-dc-section-hidden');
			for (var i = 0; i < stale.length; i++) {
				stale[i].classList.remove('visifib-dc-section-hidden');
			}
		}
		restorePrimary();
		isOpen = false;
		hideLoader();
		if (!skipHistory) {
			popConfiguratorHash();
		}
	}

	// ------------------------------------------------------------------
	// Delegated click handler — one listener for all triggers.
	// ------------------------------------------------------------------
	function onDocumentClick(event) {
		var t = event.target;
		if (!t || typeof t.closest !== 'function') return;

		// CTA anchor (either locale).
		var cta = t.closest('.visifib-dc-cta a[href="#configurator"], .visifib-dc-cta a[href="#configurateur"]');
		if (cta) {
			event.preventDefault();
			openFrom(cta);
			return;
		}

		// Legacy #shbt toggle.
		var shbt = t.closest('#shbt');
		if (shbt) {
			event.preventDefault();
			if (isOpen) {
				closeConfigurator();
			} else {
				openFrom(shbt);
			}
			return;
		}

		// Close controls.
		var closeBtn = t.closest('.visifib-dc-close, #closebtn');
		if (closeBtn) {
			event.preventDefault();
			closeConfigurator();
		}
	}

	function onPopState() {
		if (isOpen && !isOnConfiguratorHash()) {
			closeConfigurator(true);
		} else if (!isOpen && isOnConfiguratorHash()) {
			openFrom(firstCtaAnchor());
		}
	}

	function init() {
		document.addEventListener('click', onDocumentClick);
		window.addEventListener('popstate', onPopState);

		// Deep link: if the page loaded with a configurator hash, open it.
		if (isOnConfiguratorHash()) {
			openFrom(firstCtaAnchor());
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
