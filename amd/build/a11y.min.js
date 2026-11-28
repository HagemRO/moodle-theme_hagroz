// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Accessibility widget for theme_hagroz. Preferences are kept per browser.
 *
 * @module     theme_hagroz/a11y
 * @copyright  2026 Boson Tech S.A. <https://www.bosontechcr.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    var KEY = 'theme_hagroz_a11y';
    var TOGGLES = ['contrast', 'dyslexia', 'links', 'grayscale'];
    var MINSTEP = -2, MAXSTEP = 5;

    var load = function() {
        try {
            return JSON.parse(window.localStorage.getItem(KEY)) || {};
        } catch (e) {
            return {};
        }
    };
    var save = function(state) {
        try {
            window.localStorage.setItem(KEY, JSON.stringify(state));
        } catch (e) {
            // Storage unavailable: preferences last only for this page.
        }
    };

    var apply = function(state, root) {
        var html = document.documentElement;
        var step = state.font || 0;
        html.style.fontSize = step ? (100 + step * 10) + '%' : '';
        TOGGLES.forEach(function(t) {
            html.classList.toggle('hagroz-a11y-' + t, !!state[t]);
            var btn = root && root.querySelector('[data-a11y="' + t + '"]');
            if (btn) {
                btn.setAttribute('aria-pressed', state[t] ? 'true' : 'false');
            }
        });
    };

    return {
        init: function() {
            var root = document.querySelector('[data-region="hagroz-a11y"]');
            var state = load();
            apply(state, root);
            if (!root) {
                return;
            }
            var toggle = root.querySelector('.hagroz-a11y-toggle');
            var panel = root.querySelector('.hagroz-a11y-panel');

            var setOpen = function(open) {
                panel.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            toggle.addEventListener('click', function() {
                setOpen(panel.hidden);
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !panel.hidden) {
                    setOpen(false);
                    toggle.focus();
                }
            });
            document.addEventListener('click', function(e) {
                if (!panel.hidden && !root.contains(e.target)) {
                    setOpen(false);
                }
            });

            panel.addEventListener('click', function(e) {
                var btn = e.target.closest('[data-a11y]');
                if (!btn) {
                    return;
                }
                var action = btn.getAttribute('data-a11y');
                if (action === 'fontup') {
                    state.font = Math.min(MAXSTEP, (state.font || 0) + 1);
                } else if (action === 'fontdown') {
                    state.font = Math.max(MINSTEP, (state.font || 0) - 1);
                } else if (action === 'reset') {
                    state = {};
                } else {
                    state[action] = !state[action];
                }
                apply(state, root);
                save(state);
            });
        }
    };
});
