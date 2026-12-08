/*
 * deck.js | the Campus IT Service Request Tracker showcase deck
 *
 * Turns index.html's stacked sections into slides and draws the interactive
 * parts from window.TRACKER_DECK_DATA (data.js, captured from the running app).
 * The lifecycle comes from the app's own GET /api/v1/meta and the refusals from
 * its own lang/en/errors.php, both captured into data.js: re-run the capture
 * after the app changes. Every element is built with
 * createElement and textContent: no innerHTML, no eval, no inline handlers.
 */
(function () {
    'use strict';

    var DATA = window.TRACKER_DECK_DATA || null;
    var SVG_NS = 'http://www.w3.org/2000/svg';
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    // -------------------------------------------------------------------------
    // Small DOM helpers
    // -------------------------------------------------------------------------

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        setAttrs(node, attrs);
        append(node, children);
        return node;
    }

    function svg(tag, attrs, children) {
        var node = document.createElementNS(SVG_NS, tag);
        setAttrs(node, attrs);
        append(node, children);
        return node;
    }

    function setAttrs(node, attrs) {
        if (!attrs) {
            return;
        }
        Object.keys(attrs).forEach(function (key) {
            var value = attrs[key];
            if (value === null || value === undefined || value === false) {
                return;
            }
            if (key === 'text') {
                node.textContent = String(value);
            } else if (key === 'className') {
                node.setAttribute('class', value);
            } else {
                node.setAttribute(key, value === true ? '' : String(value));
            }
        });
    }

    function append(node, children) {
        if (children === null || children === undefined) {
            return;
        }
        (Array.isArray(children) ? children : [children]).forEach(function (child) {
            if (child === null || child === undefined || child === false) {
                return;
            }
            node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
        });
    }

    function clear(node) {
        while (node.firstChild) {
            node.removeChild(node.firstChild);
        }
    }

    function missing(container, what) {
        clear(container);
        append(container, el('p', { className: 'shot__missing', text: what + ' is not in data.js yet. Re-run the asset capture described in docs/presentations/README.md.' }));
    }

    var uid = 0;
    function nextId(prefix) {
        uid += 1;
        return prefix + '-' + uid;
    }

    function shot(id) {
        if (!DATA || !Array.isArray(DATA.screenshots)) {
            return null;
        }
        for (var i = 0; i < DATA.screenshots.length; i++) {
            if (DATA.screenshots[i].id === id) {
                return DATA.screenshots[i];
            }
        }
        return null;
    }

    function image(id) {
        var s = shot(id);
        if (!s) {
            return el('p', { className: 'shot__missing', text: 'Screenshot "' + id + '" is not captured yet.' });
        }
        var w = s.width || 1280;
        var h = s.height || 800;
        var phone = w <= 800 && h / w > 1.5;
        var img = el('img', {
            src: s.file,
            alt: s.alt,
            width: phone ? Math.round(w / 2) : w,
            height: phone ? Math.round(h / 2) : h,
            loading: 'lazy',
            decoding: 'async',
        });
        // A capture taller than the screen scrolls inside its own frame, which the
        // keyboard can reach, so the slide itself never has to scroll.
        if (phone || h / w > 1.2) {
            return el('div', {
                className: 'shot__scroll' + (phone ? ' shot__scroll--phone' : ''),
                role: 'region',
                tabindex: '0',
                'aria-label': (s.caption || id) + ' (scrolls)',
            }, img);
        }
        return img;
    }

    function statusTone(status) {
        if (status >= 500) {
            return 'magenta';
        }
        if (status >= 400) {
            return 'amber';
        }
        return 'green';
    }

    // -------------------------------------------------------------------------
    // The deck engine: one slide at a time, keyboard, hash, overview, notes
    // -------------------------------------------------------------------------

    var slides = Array.prototype.slice.call(document.querySelectorAll('.slide'));
    var controls = {
        prev: document.querySelector('[data-deck="prev"]'),
        next: document.querySelector('[data-deck="next"]'),
        count: document.querySelector('[data-deck="count"]'),
        title: document.querySelector('[data-deck="title"]'),
        progress: document.querySelector('[data-deck="progress"]'),
        overview: document.querySelector('[data-deck="overview"]'),
        overviewDialog: document.querySelector('[data-deck="overview-dialog"]'),
        overviewList: document.querySelector('[data-deck="overview-list"]'),
        notes: document.querySelector('[data-deck="notes"]'),
        notesPanel: document.querySelector('[data-deck="notes-panel"]'),
        fullscreen: document.querySelector('[data-deck="fullscreen"]'),
    };
    var current = 0;

    document.documentElement.classList.add('is-deck');

    // Each slide's heading: an h2 (the page's one h1 is the bar's name).
    function slideHeading(slide) {
        return slide.querySelector('h1, h2');
    }

    function slideTitle(slide) {
        var heading = slideHeading(slide);
        return heading ? heading.textContent.trim() : slide.id;
    }

    function focusHeading(slide, preventScroll) {
        var heading = slideHeading(slide);
        if (heading) {
            heading.setAttribute('tabindex', '-1');
            heading.focus({ preventScroll: Boolean(preventScroll) });
        }
    }

    // The slide a hash names, or -1 for any other hash (such as the skip
    // link's #deck), which leaves the current slide in place.
    function slideFromHash() {
        var id;
        try {
            id = decodeURIComponent(window.location.hash.slice(1));
        } catch (error) {
            return -1;
        }
        for (var i = 0; i < slides.length; i++) {
            if (slides[i].id === id) {
                return i;
            }
        }
        return -1;
    }

    function indexFromHash() {
        var i = slideFromHash();
        return i === -1 ? current : i;
    }

    function show(index, options) {
        var opts = options || {};
        current = Math.max(0, Math.min(slides.length - 1, index));
        var active = document.activeElement;
        var focusWasInside = false;

        slides.forEach(function (slide, i) {
            var on = i === current;
            if (!on && active && slide.contains(active)) {
                focusWasInside = true;
            }
            slide.hidden = !on;
            slide.inert = !on;
            slide.classList.toggle('is-current', on);
        });

        var title = slideTitle(slides[current]);
        controls.count.textContent = (current + 1) + ' / ' + slides.length;
        controls.title.textContent = ': ' + title;
        controls.progress.style.width = ((current + 1) / slides.length * 100) + '%';
        controls.prev.disabled = current === 0;
        controls.next.disabled = current === slides.length - 1;
        // A button disabled while focused would drop focus to the page.
        if (active === controls.prev && controls.prev.disabled) {
            controls.next.focus();
        } else if (active === controls.next && controls.next.disabled) {
            controls.prev.focus();
        }
        document.title = title + ' | Campus IT Service Request Tracker';

        // A fresh load without a hash keeps its plain address, so the first
        // Tab still reaches the skip link.
        var hash = window.location.hash.slice(1);
        if (hash !== slides[current].id && !(opts.initial && hash === '')) {
            window.history.replaceState(null, '', '#' + slides[current].id);
        }

        updateNotes();
        document.dispatchEvent(new CustomEvent('deck:change', { detail: { index: current, id: slides[current].id } }));

        if (opts.focus || focusWasInside) {
            focusHeading(slides[current], true);
        }
        window.scrollTo(0, 0);
    }

    function updateNotes() {
        if (controls.notesPanel.hidden) {
            return;
        }
        clear(controls.notesPanel);
        var notes = slides[current].querySelector('.notes');
        append(controls.notesPanel, el('p', { className: 'eyebrow', text: 'Speaker Notes' }));
        if (notes) {
            Array.prototype.forEach.call(notes.children, function (child) {
                controls.notesPanel.appendChild(child.cloneNode(true));
            });
        }
        reserveSpace();
    }

    function toggleNotes() {
        var open = controls.notesPanel.hidden;
        controls.notesPanel.hidden = !open;
        controls.notes.setAttribute('aria-pressed', open ? 'true' : 'false');
        updateNotes();
        reserveSpace();
    }

    // The sticky bar and the fixed notes panel must never cover a focused
    // control: their measured heights feed the scroll padding, and the deck's
    // bottom padding while the panel is open (deck.css, Overview Dialog and
    // Notes). CSSOM custom properties, not style attributes, as for the
    // progress bar.
    var pageRoot = document.documentElement;
    var bar = document.querySelector('.deck-bar');

    function reserveSpace() {
        pageRoot.style.setProperty('--deck-bar-height', Math.ceil(bar.getBoundingClientRect().height) + 'px');
        var panel = controls.notesPanel;
        var fixed = !panel.hidden && window.getComputedStyle(panel).position === 'fixed';
        if (fixed) {
            pageRoot.style.setProperty('--deck-notes-height', Math.ceil(window.innerHeight - panel.getBoundingClientRect().top) + 'px');
        }
        pageRoot.classList.toggle('is-notes-open', fixed);
    }

    if ('ResizeObserver' in window) {
        var sizes = new window.ResizeObserver(reserveSpace);
        sizes.observe(bar);
        sizes.observe(controls.notesPanel);
    }
    window.addEventListener('resize', reserveSpace);

    function buildOverview() {
        clear(controls.overviewList);
        slides.forEach(function (slide, i) {
            var button = el('button', { type: 'button', 'aria-current': i === current ? 'true' : null }, [
                el('span', { className: 'overview__n', text: String(i + 1) }),
                el('span', { text: slideTitle(slide) }),
            ]);
            button.addEventListener('click', function () {
                controls.overviewDialog.close();
                show(i, { focus: true });
            });
            controls.overviewList.appendChild(el('li', null, button));
        });
    }

    function openOverview() {
        buildOverview();
        controls.overviewDialog.showModal();
        var currentButton = controls.overviewList.querySelector('[aria-current="true"]');
        if (currentButton) {
            currentButton.focus();
        }
    }

    function toggleFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else if (document.documentElement.requestFullscreen) {
            document.documentElement.requestFullscreen();
        }
    }

    document.addEventListener('fullscreenchange', function () {
        controls.fullscreen.textContent = document.fullscreenElement ? 'Exit Full Screen' : 'Full Screen';
    });

    controls.prev.addEventListener('click', function () { show(current - 1); });
    controls.next.addEventListener('click', function () { show(current + 1); });
    controls.overview.addEventListener('click', openOverview);
    controls.notes.addEventListener('click', toggleNotes);
    controls.fullscreen.addEventListener('click', toggleFullscreen);
    window.addEventListener('hashchange', function () {
        var i = slideFromHash();
        if (i !== -1) {
            show(i);
        }
    });

    // The skip link lands on the current slide's heading, so its ring takes
    // the slide's own focus colour (yellow on the band slides).
    document.querySelector('.skip-link').addEventListener('click', function (event) {
        event.preventDefault();
        focusHeading(slides[current], false);
    });

    function isTyping(target) {
        if (!target || !target.closest) {
            return false;
        }
        return Boolean(target.closest('input, textarea, select, [contenteditable], [role="tab"], [role="tablist"], summary'));
    }

    // Left and right arrows belong to a sideways scroller that holds focus.
    function inSidewaysScroller(target) {
        if (!target || !target.closest) {
            return false;
        }
        if (target.closest('pre, [role="region"], .table-wrap')) {
            return true;
        }
        for (var node = target; node && node !== document.body && node !== document.documentElement; node = node.parentElement) {
            if (node.scrollWidth > node.clientWidth && /auto|scroll/.test(window.getComputedStyle(node).overflowX)) {
                return true;
            }
        }
        return false;
    }

    document.addEventListener('keydown', function (event) {
        if (event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }
        if (controls.overviewDialog.open) {
            return;
        }
        var target = event.target;
        // The page itself, or the slide heading the deck focuses (where the
        // skip link and the overview land): single-key shortcuts act only here.
        var onPage = target === document.body || target === document.documentElement || (target && target.id === 'deck')
            || Boolean(target && target.matches && target.matches('.slide h1[tabindex="-1"], .slide h2[tabindex="-1"]'));
        var key = event.key;

        if (key === 'Escape') {
            if (!controls.notesPanel.hidden) {
                event.preventDefault();
                toggleNotes();
            }
            return;
        }

        if (isTyping(target) && key !== 'PageDown' && key !== 'PageUp') {
            return;
        }

        if ((key === 'ArrowRight' || key === 'ArrowLeft') && inSidewaysScroller(target)) {
            return;
        }

        if (key === 'ArrowRight' || key === 'PageDown' || (key === ' ' && onPage)) {
            event.preventDefault();
            show(current + 1);
        } else if (key === 'ArrowLeft' || key === 'PageUp') {
            event.preventDefault();
            show(current - 1);
        } else if (key === 'Home' && onPage) {
            event.preventDefault();
            show(0);
        } else if (key === 'End' && onPage) {
            event.preventDefault();
            show(slides.length - 1);
        } else if ((key === 'o' || key === 'O') && onPage) {
            event.preventDefault();
            openOverview();
        } else if ((key === 'n' || key === 'N') && onPage) {
            event.preventDefault();
            toggleNotes();
        } else if ((key === 'f' || key === 'F') && onPage) {
            event.preventDefault();
            toggleFullscreen();
        }
    });

    var touchStartX = null;
    document.addEventListener('touchstart', function (event) {
        touchStartX = event.touches.length === 1 ? event.touches[0].clientX : null;
    }, { passive: true });
    document.addEventListener('touchend', function (event) {
        if (touchStartX === null || event.changedTouches.length !== 1) {
            return;
        }
        var dx = event.changedTouches[0].clientX - touchStartX;
        touchStartX = null;
        if (Math.abs(dx) > 70) {
            show(current + (dx < 0 ? 1 : -1));
        }
    }, { passive: true });

    // -------------------------------------------------------------------------
    // Lifecycle data: the app's own GET /api/v1/meta
    // -------------------------------------------------------------------------

    var META = DATA && DATA.meta ? (DATA.meta.data || DATA.meta) : null;

    function stateLabel(code) {
        if (!META) {
            return code;
        }
        for (var i = 0; i < META.states.length; i++) {
            if (META.states[i].code === code) {
                return META.states[i].label;
            }
        }
        return code;
    }

    function isFinal(code) {
        for (var i = 0; i < META.states.length; i++) {
            if (META.states[i].code === code) {
                return Boolean(META.states[i].final);
            }
        }
        return false;
    }

    function roleLabel(code) {
        if (META && Array.isArray(META.roles)) {
            for (var i = 0; i < META.roles.length; i++) {
                if (META.roles[i].code === code) {
                    return META.roles[i].label;
                }
            }
        }
        return code;
    }

    function whoText(rule) {
        if (rule.role === 'requester') {
            return 'The requester (own request)';
        }
        if (rule.assigns_if_unassigned) {
            return 'The assigned agent, or any agent while unassigned (it assigns them)';
        }
        return rule.assigned_agent_only === false ? 'Any agent' : 'The assigned agent';
    }

    function renderRulesTable(container) {
        if (!META) {
            missing(container, 'The lifecycle (meta)');
            return;
        }
        var rows = META.transitions.map(function (rule, i) {
            return el('tr', null, [
                el('th', { scope: 'row', text: String(i + 1) }),
                el('td', null, el('span', { className: 'pill pill--' + stateTone(rule.from_state), text: stateLabel(rule.from_state) })),
                el('td', null, el('span', { className: 'pill pill--' + stateTone(rule.to_state), text: stateLabel(rule.to_state) })),
                el('td', null, el('strong', { text: rule.label })),
                el('td', { text: whoText(rule) }),
                el('td', { text: rule.note_required ? 'Required' : 'Optional' }),
            ]);
        });
        var captionId = nextId('rules-caption');
        clear(container);
        // A sideways scroller on small screens: a focusable region named by
        // the caption, as the app's tables are.
        setAttrs(container, { role: 'region', tabindex: '0', 'aria-labelledby': captionId });
        container.appendChild(el('table', { className: 'data-table' }, [
            el('caption', { id: captionId, text: 'The Lifecycle Rules, from GET /api/v1/meta' }),
            el('thead', null, el('tr', null, ['Rule', 'From', 'To', 'Button', 'Who', 'Note'].map(function (h) {
                return el('th', { scope: 'col', text: h });
            }))),
            el('tbody', null, rows),
        ]));
    }

    // The badge tones of the app (docs/wireframes/README.md, Badge Colours).
    function stateTone(code) {
        return {
            new: 'blue',
            in_progress: 'amber',
            on_hold: 'grey',
            resolved: 'green',
            closed: 'slate',
        }[code] || 'grey';
    }

    // -------------------------------------------------------------------------
    // Lifecycle explorer
    // -------------------------------------------------------------------------

    var VIEWERS = [
        { id: 'owner', label: 'The Requester (Own Request)', role: 'requester', owns: true, assigned: 'other' },
        { id: 'other-requester', label: 'Another Requester', role: 'requester', owns: false, assigned: 'other' },
        { id: 'assigned-agent', label: 'The Assigned Agent', role: 'agent', assigned: 'self' },
        { id: 'other-agent', label: 'Another Agent', role: 'agent', assigned: 'other' },
        { id: 'unassigned-agent', label: 'Any Agent, Unassigned Request', role: 'agent', assigned: 'none' },
    ];

    // The API's own words, from lang/en/errors.php (captured into data.js). The
    // explorer has no particular request, so ":number" reads "this request".
    function apiMessage(key, params) {
        var messages = DATA && DATA.messages ? DATA.messages : {};
        var template = typeof messages[key] === 'string' ? messages[key] : key;
        var values = Object.assign({ number: 'this request' }, params || {});
        var text = template.replace(/:([a-z_]+)/g, function (all, name) {
            return values[name] !== undefined ? String(values[name]) : all;
        });
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    // Who a rule names in a refusal, as TransitionNotPermittedException::who() does.
    function whoPhrase(rules, viewer) {
        var who = DATA && DATA.messages && DATA.messages.who ? DATA.messages.who : {};
        var phrases = [];
        rules.forEach(function (rule) {
            var phrase;
            if (rule.role === 'requester') {
                phrase = who.requester;
            } else if (rule.assigned_agent_only === false || (rule.assigns_if_unassigned && viewer.assigned === 'none')) {
                phrase = who.any_agent;
            } else {
                phrase = who.assigned_agent;
            }
            if (phrase && phrases.indexOf(phrase) === -1) {
                phrases.push(phrase);
            }
        });
        return phrases.join(' or ');
    }

    // Mirrors App\Lifecycle\TransitionRule::permits() over the meta rules.
    function permits(rule, viewer) {
        if (rule.role !== viewer.role) {
            return false;
        }
        if (rule.role === 'requester') {
            return Boolean(viewer.owns);
        }
        return rule.assigned_agent_only === false
            || viewer.assigned === 'self'
            || (rule.assigns_if_unassigned && viewer.assigned === 'none');
    }

    function rulesFrom(state) {
        return META.transitions.filter(function (rule) { return rule.from_state === state; });
    }

    function allowedNext(state) {
        var seen = {};
        rulesFrom(state).forEach(function (rule) { seen[rule.to_state] = true; });
        return META.states.map(function (s) { return s.code; }).filter(function (code) { return seen[code]; });
    }

    // The outcome of asking to move from `state` to `target`, in the API's order
    // of checks: visibility (404), then the lifecycle (409: the same state, a
    // final state, a pair not in the table), then who (403).
    function outcome(state, target, viewer) {
        if (viewer.role === 'requester' && !viewer.owns) {
            return { status: 404, code: 'request_not_found', text: 'Request not found: the same answer as for a request that does not exist.' };
        }
        if (target === state) {
            return { status: 409, code: 'invalid_transition', text: apiMessage('same_state', { state: stateLabel(state) }) };
        }
        if (isFinal(state)) {
            return { status: 409, code: 'invalid_transition', text: apiMessage('final_state', { state: stateLabel(state) }) };
        }
        var rules = rulesFrom(state).filter(function (rule) { return rule.to_state === target; });
        if (rules.length === 0) {
            return { status: 409, code: 'invalid_transition', text: apiMessage('invalid_transition', { from: stateLabel(state), to: stateLabel(target), allowed: allowedNext(state).map(stateLabel).join(' | ') }) };
        }
        for (var i = 0; i < rules.length; i++) {
            if (permits(rules[i], viewer)) {
                return { status: 200, code: 'ok', rule: rules[i], text: rules[i].label };
            }
        }
        var sameRole = rules.some(function (rule) { return rule.role === viewer.role; });
        if (sameRole && viewer.role === 'agent') {
            return viewer.assigned === 'none'
                ? { status: 403, code: 'not_assignee', text: apiMessage('not_assignee_unassigned') }
                : { status: 403, code: 'not_assignee', text: apiMessage('not_assignee', { agent: 'another agent' }) };
        }
        return { status: 403, code: 'forbidden', text: apiMessage('transition_forbidden', { who: whoPhrase(rules, viewer), to: stateLabel(target) }) };
    }

    // Assign to Me and Take Over, as App\Support\AvailableActions offers them.
    function assignmentActions(state, viewer) {
        if (viewer.role !== 'agent' || isFinal(state)) {
            return [];
        }
        if (viewer.assigned === 'none') {
            return [{ id: 'assign-to-me', label: 'Assign to Me', log: 'Assigned the request to themselves.' }];
        }
        if (viewer.assigned === 'other') {
            return [{ id: 'take-over', label: 'Take Over', log: 'Took over the request from another agent.' }];
        }
        return [];
    }

    var DIAGRAM_POSITIONS = {
        new: [95, 190],
        in_progress: [360, 190],
        on_hold: [360, 52],
        resolved: [640, 190],
        closed: [905, 190],
    };
    var NODE_W = 160;
    var NODE_H = 48;

    function renderExplorer(container) {
        if (!META) {
            missing(container, 'The lifecycle (meta)');
            return;
        }
        var state = META.states[0].code;
        var viewer = VIEWERS[4];
        var log = [];
        var outcomeHeading = null;

        // Below 64rem the diagram keeps a readable size and scrolls sideways.
        var diagram = el('div', { className: 'explorer__diagram', role: 'region', tabindex: '0', 'aria-label': 'Lifecycle Diagram' });
        var controlsBox = el('div', { className: 'explorer__controls panel' });
        var outcomeBox = el('div', { className: 'explorer__outcome', 'aria-live': 'polite' });

        var stateGroupName = nextId('explorer-state');
        var viewerGroupName = nextId('explorer-viewer');

        var stateFieldset = el('fieldset', null, [el('legend', { text: 'Current State' })].concat(META.states.map(function (s) {
            var id = nextId('state');
            var input = el('input', { type: 'radio', name: stateGroupName, id: id, value: s.code, checked: s.code === state });
            input.addEventListener('change', function () { state = s.code; log = []; draw(); });
            return el('div', { className: 'choice' }, [input, el('label', { for: id, text: s.label })]);
        })));

        var viewerFieldset = el('fieldset', null, [el('legend', { text: 'Who Is Looking' })].concat(VIEWERS.map(function (v) {
            var id = nextId('viewer');
            var input = el('input', { type: 'radio', name: viewerGroupName, id: id, value: v.id, checked: v === viewer });
            input.addEventListener('change', function () { viewer = v; log = []; draw(); });
            return el('div', { className: 'choice' }, [input, el('label', { for: id, text: v.label })]);
        })));

        append(controlsBox, [stateFieldset, viewerFieldset]);
        append(container, [diagram, outcomeBox, controlsBox]);

        function syncRadios() {
            Array.prototype.forEach.call(stateFieldset.querySelectorAll('input'), function (input) {
                input.checked = input.value === state;
            });
        }

        // The pressed button is redrawn away, so focus moves to the new outcome.
        function focusOutcome() {
            outcomeHeading.setAttribute('tabindex', '-1');
            outcomeHeading.focus();
        }

        function assign(action) {
            log = [action.log];
            viewer = VIEWERS[2];
            Array.prototype.forEach.call(viewerFieldset.querySelectorAll('input'), function (input) {
                input.checked = input.value === viewer.id;
            });
            draw();
            focusOutcome();
        }

        function act(rule) {
            var entries = [];
            if (rule.assigns_if_unassigned && viewer.assigned === 'none') {
                entries.push('Assigned the request to themselves.');
                viewer = VIEWERS[2];
                Array.prototype.forEach.call(viewerFieldset.querySelectorAll('input'), function (input) {
                    input.checked = input.value === viewer.id;
                });
            }
            entries.push('Changed the state from ' + stateLabel(rule.from_state) + ' to ' + stateLabel(rule.to_state) + '.' + (rule.note_required ? ' (With the required note.)' : ''));
            state = rule.to_state;
            log = entries;
            syncRadios();
            draw();
            focusOutcome();
        }

        function drawDiagram(available) {
            clear(diagram);
            var titleId = nextId('diagram-title');
            var root = svg('svg', { viewBox: '0 0 1000 300', role: 'img', 'aria-labelledby': titleId }, [
                svg('title', { id: titleId, text: 'Lifecycle diagram. Current state: ' + stateLabel(state) + '. Available: ' + (available.length ? available.map(function (r) { return r.label; }).join(', ') : 'nothing') + '.' }),
            ]);
            var defs = svg('defs');
            ['plain', 'live'].forEach(function (kind) {
                defs.appendChild(svg('marker', { id: 'arrow-' + kind, viewBox: '0 0 10 10', refX: 9, refY: 5, markerWidth: 7, markerHeight: 7, orient: 'auto-start-reverse' }, [
                    svg('path', { d: 'M 0 0 L 10 5 L 0 10 z', className: 'diagram__arrow' + (kind === 'live' ? ' is-available' : '') }),
                ]));
            });
            root.appendChild(defs);

            var drawn = {};
            META.transitions.forEach(function (rule) {
                var key = rule.from_state + '>' + rule.to_state;
                if (drawn[key]) {
                    return;
                }
                drawn[key] = true;
                var a = DIAGRAM_POSITIONS[rule.from_state];
                var b = DIAGRAM_POSITIONS[rule.to_state];
                if (!a || !b) {
                    return;
                }
                var live = available.some(function (r) { return r.from_state === rule.from_state && r.to_state === rule.to_state; });
                var labels = META.transitions.filter(function (r) { return r.from_state === rule.from_state && r.to_state === rule.to_state; })
                    .map(function (r) { return r.label; });
                var hasReverse = META.transitions.some(function (r) { return r.from_state === rule.to_state && r.to_state === rule.from_state; });
                var halfW = NODE_W / 2;
                var halfH = NODE_H / 2;
                var path;
                var lx;
                var ly;
                var anchor = 'middle';
                if (b[0] < a[0] && a[1] === b[1]) {
                    // Backwards along the row (Reopen): a curve below the row.
                    path = 'M ' + (a[0] - 30) + ' ' + (a[1] + halfH) + ' Q ' + ((a[0] + b[0]) / 2) + ' ' + (a[1] + halfH + 70) + ' ' + (b[0] + 30) + ' ' + (b[1] + halfH + 2);
                    lx = (a[0] + b[0]) / 2;
                    ly = a[1] + halfH + 54;
                } else if (a[0] === b[0]) {
                    // Up or down between a row state and the state above it.
                    var x = a[0] + (hasReverse ? (a[1] > b[1] ? -18 : 18) : 0);
                    var y1 = a[1] + (b[1] > a[1] ? halfH : -halfH);
                    var y2 = b[1] + (b[1] > a[1] ? -halfH - 2 : halfH + 2);
                    path = 'M ' + x + ' ' + y1 + ' L ' + x + ' ' + y2;
                    lx = x + (x < a[0] ? -10 : 10);
                    ly = (a[1] + b[1]) / 2 + 5;
                    anchor = x < a[0] ? 'end' : 'start';
                } else {
                    var dir = b[0] > a[0] ? 1 : -1;
                    path = 'M ' + (a[0] + dir * halfW) + ' ' + a[1] + ' L ' + (b[0] - dir * (halfW + 2)) + ' ' + b[1];
                    lx = (a[0] + b[0]) / 2;
                    // Above the boxes, so a long label never runs into one.
                    ly = a[1] - halfH - 10 - (labels.length - 1) * 17;
                }
                root.appendChild(svg('path', { d: path, className: 'diagram__edge' + (live ? ' is-available' : ''), 'marker-end': 'url(#arrow-' + (live ? 'live' : 'plain') + ')' }));
                root.appendChild(svg('text', { x: lx, y: ly, 'text-anchor': anchor, className: 'diagram__label' + (live ? ' is-available' : '') }, labels.map(function (label, n) {
                    return svg('tspan', { x: lx, dy: n === 0 ? 0 : 17, text: label });
                })));
            });

            META.states.forEach(function (s) {
                var p = DIAGRAM_POSITIONS[s.code];
                if (!p) {
                    return;
                }
                var cls = 'diagram__node' + (s.code === state ? ' is-current' : '') + (s.final ? ' is-final' : '');
                root.appendChild(svg('g', { className: cls }, [
                    svg('rect', { x: p[0] - NODE_W / 2, y: p[1] - NODE_H / 2, width: NODE_W, height: NODE_H, rx: 10 }),
                    svg('text', { x: p[0], y: p[1] + 6, 'text-anchor': 'middle', text: s.label + (s.final ? ' (Final)' : '') }),
                ]));
            });
            diagram.appendChild(root);
        }

        function draw() {
            var rules = rulesFrom(state);
            var available = rules.filter(function (rule) { return permits(rule, viewer) && !(viewer.role === 'requester' && !viewer.owns); });
            drawDiagram(available);

            clear(outcomeBox);
            var heading = el('h3', null, [
                el('span', { className: 'pill pill--' + stateTone(state), text: stateLabel(state) }),
                document.createTextNode(viewer.label),
            ]);
            outcomeBox.appendChild(heading);
            outcomeHeading = heading;

            if (viewer.assigned === 'none' && state !== META.states[0].code) {
                outcomeBox.appendChild(el('p', { className: 'small', text: 'In practice a request leaves ' + stateLabel(META.states[0].code) + ' only with an agent assigned, so this pairing does not occur; the rules are shown anyway.' }));
            }

            if (log.length) {
                outcomeBox.appendChild(el('div', { className: 'panel panel--alt' }, [
                    el('p', { className: 'api-panel__label', text: 'Done: 200 OK. History gains:' }),
                    el('ul', null, log.map(function (entry) { return el('li', { text: entry }); })),
                ]));
            }

            if (viewer.role === 'requester' && !viewer.owns) {
                outcomeBox.appendChild(el('p', null, [el('span', { className: 'pill pill--amber', text: '404 request_not_found' }), document.createTextNode(' Another requester cannot see this request at all: the page and the API answer as if it did not exist.')]));
                return;
            }

            var assignments = assignmentActions(state, viewer);
            if (available.length || assignments.length) {
                outcomeBox.appendChild(el('p', { className: 'api-panel__label', text: 'Buttons This Viewer Sees' }));
                var buttons = available.map(function (rule, i) {
                    var b = el('button', { type: 'button', className: i === 0 ? 'button' : 'button button--secondary', text: rule.label + (rule.note_required ? ' (Note Required)' : '') });
                    b.addEventListener('click', function () { act(rule); });
                    return b;
                }).concat(assignments.map(function (action, i) {
                    var b = el('button', { type: 'button', className: available.length === 0 && i === 0 ? 'button' : 'button button--secondary', text: action.label });
                    b.addEventListener('click', function () { assign(action); });
                    return b;
                }));
                outcomeBox.appendChild(el('div', { className: 'button-row' }, buttons));
            } else {
                outcomeBox.appendChild(el('p', { text: isFinal(state) ? 'No buttons: ' + stateLabel(state) + ' is final, and no further changes can be made.' : 'No buttons: this viewer has no change to make here.' }));
            }

            var others = META.states.filter(function (s) { return !available.some(function (r) { return r.to_state === s.code; }); });
            var listItems = others.map(function (s) {
                var o = outcome(state, s.code, viewer);
                return el('li', null, [
                    el('span', { className: 'pill pill--' + statusTone(o.status), text: o.status + ' ' + o.code }),
                    document.createTextNode(' To ' + s.label + ': ' + o.text),
                ]);
            });
            outcomeBox.appendChild(el('details', null, [
                el('summary', { text: 'What the API Answers for Every Other State Change' }),
                el('ul', { className: 'checks' }, listItems),
            ]));
        }

        draw();
    }

    // -------------------------------------------------------------------------
    // Storyboard of real screens
    // -------------------------------------------------------------------------

    var STORY = [
        { id: 'sign-in', who: 'Riley | Requester', title: 'Sign In', text: 'Email and password, throttled per email and IP address. The Demo Accounts panel shows only locally, with demo features switched on.' },
        { id: 'my-requests', who: 'Riley | Requester', title: 'My Requests', text: 'Only Riley\'s own requests, newest activity first, with state and priority as text badges, never colour alone.' },
        { id: 'new-request-errors', who: 'Riley | Requester', title: 'Mistakes, Explained', text: 'An empty submit returns the error summary, focused and announced, with a link to each field and the message beside it.' },
        { id: 'request-submitted', who: 'Riley | Requester', title: 'Submitted', text: 'The new request starts in New, unassigned, and the detail page confirms it with its number.' },
        { id: 'queue-filtered', who: 'Avery | Agent', title: 'The Request Queue', text: 'Agents see every request. Filters for State and Assigned To narrow the list, and the address keeps them.' },
        { id: 'detail-unassigned', who: 'Avery | Agent', title: 'Start Work Assigns It', text: 'On an unassigned New request, Start Work is primary and assigns Avery in the same change; Assign to Me takes it without starting.' },
        { id: 'detail-in-progress', who: 'Avery | Agent', title: 'Working the Request', text: 'One shared form offers exactly the changes the lifecycle allows Avery now, with the note field the rules may require.' },
        { id: 'note-required-error', who: 'Avery | Agent', title: 'Notes Where the Rules Need Them', text: 'Resolve Request without a note is refused with a message that says what to write; nothing is saved.' },
        { id: 'confirm-dialog', who: 'Avery | Agent', title: 'Confirm Before It Is Final', text: 'Close Request opens a native dialog with the same form as the confirm page; without JavaScript the page itself opens.' },
        { id: 'requester-resolved', who: 'Riley | Requester', title: 'The Requester Decides', text: 'A resolved request asks Riley: Confirm Resolution closes it, Reopen Request sends it back with a reason.' },
        { id: 'history-closed', who: 'Anyone Who Can See It', title: 'Closed, with the Whole Story', text: 'Closed is final: no Actions section, and the History shows every step, note and person, oldest first.' },
        { id: 'queue-mobile', who: 'Avery | Agent', title: 'At Phone Size', text: 'The same queue at 375 pixels wide: the table scrolls sideways in its own focusable region, and nothing else does.' },
    ];

    function renderStoryboard(container) {
        if (!DATA || !Array.isArray(DATA.screenshots)) {
            missing(container, 'The screenshots');
            return;
        }
        var steps = STORY.filter(function (s) { return shot(s.id); });
        var index = 0;
        var timer = null;

        var list = el('ol', { className: 'storyboard__steps', 'aria-label': 'Steps' });
        // Each step change is announced politely, except while playing.
        var figure = el('figure', { className: 'shot storyboard__figure', 'aria-live': 'polite' });
        // The label says what a press does (Play or Pause), so no aria-pressed.
        var playButton = el('button', { type: 'button', className: 'button button--secondary', text: 'Play' });
        var prevButton = el('button', { type: 'button', className: 'button button--secondary', text: 'Previous Step' });
        var nextButton = el('button', { type: 'button', className: 'button', text: 'Next Step' });

        var buttons = steps.map(function (step, i) {
            var b = el('button', { type: 'button', text: (i + 1) + '. ' + step.title });
            b.addEventListener('click', function () { stop(); go(i); });
            list.appendChild(el('li', null, b));
            return b;
        });

        function go(i) {
            index = (i + steps.length) % steps.length;
            buttons.forEach(function (b, n) {
                if (n === index) {
                    b.setAttribute('aria-current', 'step');
                } else {
                    b.removeAttribute('aria-current');
                }
            });
            var step = steps[index];
            var s = shot(step.id);
            clear(figure);
            append(figure, [
                image(step.id),
                el('figcaption', null, [
                    el('p', { className: 'eyebrow', text: (index + 1) + ' of ' + steps.length + ' | ' + step.who }),
                    el('h3', { text: step.title }),
                    el('p', { text: step.text }),
                    s && s.caption ? el('p', { className: 'small', text: s.caption }) : null,
                ]),
            ]);
        }

        function stop() {
            if (timer) {
                window.clearInterval(timer);
                timer = null;
            }
            figure.setAttribute('aria-live', 'polite');
            playButton.textContent = 'Play';
        }

        playButton.addEventListener('click', function () {
            if (timer) {
                stop();
                return;
            }
            figure.setAttribute('aria-live', 'off');
            playButton.textContent = 'Pause';
            timer = window.setInterval(function () { go(index + 1); }, 4500);
        });
        prevButton.addEventListener('click', function () { stop(); go(index - 1); });
        nextButton.addEventListener('click', function () { stop(); go(index + 1); });

        // Stop the slideshow when its slide is left, however the deck moved.
        var home = container.closest('.slide');
        document.addEventListener('deck:change', function (event) {
            if (!home || event.detail.id !== home.id) {
                stop();
            }
        });

        clear(container);
        append(container, [
            el('div', null, [list]),
            el('div', null, [el('div', { className: 'button-row' }, [prevButton, nextButton, playButton]), figure]),
        ]);
        go(0);
    }

    // -------------------------------------------------------------------------
    // API explorer: a vertical tab list of recorded calls
    // -------------------------------------------------------------------------

    var JSON_TOKEN = /("(?:\\.|[^"\\])*")(\s*:)?|\b(true|false|null)\b|(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)|([{}[\],])/g;

    function highlightJson(text) {
        var frag = document.createDocumentFragment();
        var last = 0;
        var match;
        JSON_TOKEN.lastIndex = 0;
        while ((match = JSON_TOKEN.exec(text)) !== null) {
            if (match.index > last) {
                frag.appendChild(document.createTextNode(text.slice(last, match.index)));
            }
            if (match[1] !== undefined) {
                frag.appendChild(el('span', { className: match[2] ? 'json-key' : 'json-string', text: match[1] }));
                if (match[2]) {
                    frag.appendChild(el('span', { className: 'json-punct', text: match[2] }));
                }
            } else if (match[3] !== undefined || match[4] !== undefined) {
                frag.appendChild(el('span', { className: 'json-literal', text: match[0] }));
            } else {
                frag.appendChild(el('span', { className: 'json-punct', text: match[0] }));
            }
            last = JSON_TOKEN.lastIndex;
        }
        if (last < text.length) {
            frag.appendChild(document.createTextNode(text.slice(last)));
        }
        return frag;
    }

    function codeBlock(text, label) {
        var pre = el('pre', { className: 'api-code', role: 'region', tabindex: '0', 'aria-label': label });
        var code = el('code');
        var trimmed = String(text || '');
        if (/^\s*[{[]/.test(trimmed)) {
            code.appendChild(highlightJson(trimmed));
        } else {
            code.textContent = trimmed;
        }
        pre.appendChild(code);
        return pre;
    }

    function renderApiExplorer(container) {
        if (!DATA || !Array.isArray(DATA.api) || !DATA.api.length) {
            missing(container, 'The API examples');
            return;
        }
        var examples = DATA.api.filter(function (ex) { return ex.id !== 'meta'; });
        var tablist = el('div', { className: 'api-tabs', role: 'tablist', 'aria-label': 'Recorded API Calls', 'aria-orientation': 'vertical' });
        var panel = el('div', { className: 'api-panel panel', role: 'tabpanel', tabindex: '0' });
        var panelId = nextId('api-panel');
        panel.id = panelId;

        var tabs = examples.map(function (ex, i) {
            var tab = el('button', { type: 'button', role: 'tab', id: nextId('api-tab'), 'aria-controls': panelId, 'aria-selected': 'false', tabindex: '-1' }, [
                el('span', { text: ex.title }),
                el('span', { className: 'pill pill--' + statusTone(ex.status), text: String(ex.status) }),
            ]);
            tab.addEventListener('click', function () { select(i, false); });
            tab.addEventListener('keydown', function (event) {
                var to = null;
                if (event.key === 'ArrowDown' || event.key === 'ArrowRight') { to = (i + 1) % tabs.length; }
                if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') { to = (i - 1 + tabs.length) % tabs.length; }
                if (event.key === 'Home') { to = 0; }
                if (event.key === 'End') { to = tabs.length - 1; }
                if (to !== null) {
                    event.preventDefault();
                    select(to, true);
                }
            });
            tablist.appendChild(tab);
            return tab;
        });

        function select(i, focus) {
            tabs.forEach(function (tab, n) {
                tab.setAttribute('aria-selected', n === i ? 'true' : 'false');
                tab.setAttribute('tabindex', n === i ? '0' : '-1');
            });
            if (focus) {
                tabs[i].focus();
            }
            panel.setAttribute('aria-labelledby', tabs[i].id);
            var ex = examples[i];
            clear(panel);
            var headers = ex.responseHeaders || {};
            var headerText = Object.keys(headers).map(function (k) { return k + ': ' + headers[k]; }).join('\n');
            append(panel, [
                el('h3', null, [
                    el('span', { className: 'pill pill--' + statusTone(ex.status), text: ex.status + ' ' + (ex.statusText || '') }),
                    document.createTextNode(ex.title),
                ]),
                ex.note ? el('p', { text: ex.note }) : null,
                el('p', { className: 'api-line', text: ex.method + ' ' + ex.path + '  (' + ex.actor + ')' }),
                ex.requestBody ? el('p', { className: 'api-panel__label', text: 'Request Body' }) : null,
                ex.requestBody ? codeBlock(ex.requestBody, 'Request body of ' + ex.title) : null,
                headerText ? el('p', { className: 'api-panel__label', text: 'Response Headers' }) : null,
                headerText ? codeBlock(headerText, 'Response headers of ' + ex.title) : null,
                el('p', { className: 'api-panel__label', text: 'Response Body' }),
                codeBlock(ex.responseBody, 'Response body of ' + ex.title),
            ]);
        }

        clear(container);
        append(container, [tablist, panel]);
        select(0, false);
    }

    // -------------------------------------------------------------------------
    // The race
    // -------------------------------------------------------------------------

    function renderRace(container) {
        var race = DATA && DATA.race ? DATA.race : null;
        if (!race) {
            missing(container, 'The race figures');
            return;
        }
        var lanesCount = race.parallel || 8;
        var WORDS = ['no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];
        function words(n) { return WORDS[n] || String(n); }
        function capital(text) { return text.charAt(0).toUpperCase() + text.slice(1); }
        var mode = 'after';
        var running = false;
        var groupName = nextId('race-mode');

        var modes = [
            { id: 'after', label: 'With the Write-Lock Fix' },
            { id: 'before', label: 'Before the Fix (PHP 8.3)' },
        ];
        var fieldset = el('fieldset', null, [el('legend', { text: 'Server' })].concat(modes.map(function (m) {
            var id = nextId('race');
            var input = el('input', { type: 'radio', name: groupName, id: id, value: m.id, checked: m.id === mode });
            input.addEventListener('change', function () { mode = m.id; reset(); });
            return el('div', { className: 'choice' }, [input, el('label', { for: id, text: m.label })]);
        })));
        var runButton = el('button', { type: 'button', className: 'button', text: 'Run the Race' });
        var lanes = el('ol', { className: 'race__lanes', 'aria-label': capital(words(lanesCount)) + ' Simultaneous Start Work Posts' });
        var summary = el('p', { className: 'race__summary', 'aria-live': 'polite' });
        var lanesState = [];

        for (var i = 0; i < lanesCount; i++) {
            var runner = el('span', { className: 'race__runner', 'aria-hidden': 'true' });
            var label = el('span', { className: 'race__label', text: 'Waiting' });
            lanes.appendChild(el('li', { className: 'race__lane' }, [
                el('span', { text: 'Post ' + (i + 1) }),
                el('span', { className: 'race__track' }, runner),
                label,
            ]));
            lanesState.push({ runner: runner, label: label });
        }

        function reset() {
            lanesState.forEach(function (lane) {
                lane.runner.classList.remove('is-done');
                clear(lane.label);
                lane.label.textContent = 'Waiting';
            });
            summary.textContent = mode === 'after'
                ? capital(words(lanesCount)) + ' Start Work posts reach SR-0019 at the same moment, on ' + words(race.workers || 4) + ' PHP workers.'
                : 'The same race before the fix, as the M6 probes first measured it.';
        }

        function results() {
            var outcomes = [];
            var winner = Math.floor(Math.random() * lanesCount);
            var failed = -1;
            if (mode === 'before') {
                do {
                    failed = Math.floor(Math.random() * lanesCount);
                } while (failed === winner);
            }
            for (var n = 0; n < lanesCount; n++) {
                if (n === winner) {
                    outcomes.push({ status: 200, text: '200 OK' });
                } else if (n === failed) {
                    outcomes.push({ status: 500, text: '500 Internal Server Error' });
                } else {
                    outcomes.push({ status: 409, text: '409 Conflict' });
                }
            }
            return outcomes;
        }

        runButton.addEventListener('click', function () {
            if (running) {
                return;
            }
            running = true;
            reset();
            var outcomes = results();
            var delay = reducedMotion.matches ? 0 : 60;
            lanesState.forEach(function (lane, n) {
                window.setTimeout(function () {
                    lane.runner.classList.add('is-done');
                }, n * delay);
                window.setTimeout(function () {
                    clear(lane.label);
                    lane.label.appendChild(el('span', { className: 'pill pill--' + statusTone(outcomes[n].status), text: outcomes[n].text }));
                    if (n === lanesCount - 1) {
                        running = false;
                        var before = race.before || {};
                        var after = race.after || {};
                        summary.textContent = mode === 'after'
                            ? 'One 200 and ' + words(lanesCount - 1) + ' 409s: the first change wins, and every other one reads the new state and is refused cleanly. Measured over ' + words(race.rounds || 5) + ' rounds: ' + words(after.error || 0) + ' 500s.'
                            : 'Before the fix, a loser could fail with "database is locked": ' + (before.error || 0) + ' of ' + ((race.rounds || 5) * lanesCount) + ' posts were 500s where a 409 was due. This run shows one; most rounds had none.';
                    }
                }, n * delay + (reducedMotion.matches ? 0 : 750));
            });
        });

        clear(container);
        append(container, [
            el('div', { className: 'race__controls' }, [fieldset, runButton]),
            lanes,
            summary,
            el('p', { className: 'small', text: 'How: each change runs in one transaction, and its UPDATE matches only the state and assigned agent it was checked against (a compare-and-swap). On PHP 8.3, App\\Database\\SQLiteConnection takes the write lock when the transaction begins, as IMMEDIATE does on 8.4, so the second writer waits, reads the new state and is refused with a 409.' }),
        ]);
        reset();
    }

    // -------------------------------------------------------------------------
    // Stats and the chart
    // -------------------------------------------------------------------------

    function stat(key) {
        return DATA && DATA.stats ? DATA.stats[key] : null;
    }

    function renderStats(container) {
        if (!DATA || !DATA.stats) {
            missing(container, 'The quality figures');
            return;
        }
        function axeLabel(s) {
            var states = String(s.display || '').match(/(\d[\d,]*)\s+page states/);
            return 'Accessibility Violations (axe-core)' + (states ? ' on ' + states[1] + ' Page States' : '');
        }
        var tiles = [
            ['tests', function (s) { return s.display; }, function () { return 'Automated Tests, All Passing'; }],
            ['coverage', function (s) { return s.display; }, function () { return 'Line Coverage of app/ (Gate: 85%)'; }],
            ['probes', function (s) { return s.display; }, function () { return 'Pre-Submission Probes Passing'; }],
            ['ciJobs', function (s) { return String(Array.isArray(s.value) ? s.value.length : s.value); }, function () { return 'CI Jobs, with Tests on PHP 8.3 | 8.4 | 8.5'; }],
            ['apiRoutes', function (s) { return s.display; }, function () { return 'Versioned API Routes'; }],
            ['axe', function (s) { return String(s.value); }, axeLabel],
        ];
        var list = el('ul', { className: 'stats' });
        tiles.forEach(function (t) {
            var s = stat(t[0]);
            if (!s) {
                return;
            }
            list.appendChild(el('li', { className: 'stat' }, [
                el('span', { className: 'stat__value', text: t[1](s) }),
                el('span', { className: 'stat__label', text: t[2](s) }),
            ]));
        });
        clear(container);
        container.appendChild(list);
    }

    function renderChart(container) {
        var points = DATA && Array.isArray(DATA.testsByMilestone) ? DATA.testsByMilestone : null;
        if (!points || !points.length) {
            missing(container, 'The tests by milestone');
            return;
        }
        var width = 760;
        var height = 260;
        var m = { top: 24, right: 12, bottom: 64, left: 52 };
        var max = Math.max.apply(null, points.map(function (p) { return p.tests; }));
        var step = max > 500 ? 250 : (max > 100 ? 50 : 10);
        var top = Math.ceil(max / step) * step;
        var plotW = width - m.left - m.right;
        var plotH = height - m.top - m.bottom;
        var band = plotW / points.length;
        var barW = Math.min(56, band * 0.62);

        function y(v) { return m.top + plotH - (v / top) * plotH; }

        var titleId = nextId('chart-title');
        var descId = nextId('chart-desc');
        var root = svg('svg', { viewBox: '0 0 ' + width + ' ' + height, role: 'img', 'aria-labelledby': titleId + ' ' + descId });
        root.appendChild(svg('title', { id: titleId, text: 'Automated tests at each milestone' }));
        root.appendChild(svg('desc', { id: descId, text: points.map(function (p) { return p.label + ': ' + p.tests; }).join('; ') + '.' }));

        for (var g = 0; g <= top; g += step) {
            root.appendChild(svg('line', { x1: m.left, x2: width - m.right, y1: y(g), y2: y(g), className: 'chart__grid' }));
            root.appendChild(svg('text', { x: m.left - 8, y: y(g) + 4, 'text-anchor': 'end', className: 'chart__axis-text', text: String(g) }));
        }

        points.forEach(function (p, i) {
            var cx = m.left + band * i + band / 2;
            var x = cx - barW / 2;
            var yTop = y(p.tests);
            var h = Math.max(0, m.top + plotH - yTop);
            var r = Math.min(4, h);
            // A bar with 4px rounded data end, square at the baseline.
            var d = 'M ' + x + ' ' + (m.top + plotH)
                + ' L ' + x + ' ' + (yTop + r)
                + ' Q ' + x + ' ' + yTop + ' ' + (x + r) + ' ' + yTop
                + ' L ' + (x + barW - r) + ' ' + yTop
                + ' Q ' + (x + barW) + ' ' + yTop + ' ' + (x + barW) + ' ' + (yTop + r)
                + ' L ' + (x + barW) + ' ' + (m.top + plotH) + ' Z';
            root.appendChild(svg('path', { d: d, className: 'chart__bar' }));

            var words = String(p.label).split(' ');
            root.appendChild(svg('text', { x: cx, y: height - m.bottom + 18, 'text-anchor': 'middle', className: 'chart__axis-text chart__axis-text--strong' }, [
                svg('tspan', { x: cx, text: words[0] }),
                svg('tspan', { x: cx, dy: 15, className: 'chart__axis-sub', text: words.slice(1).join(' ') }),
            ]));
            if (i === points.length - 1 || i === 0) {
                root.appendChild(svg('text', { x: cx, y: yTop - 6, 'text-anchor': 'middle', className: 'chart__value', text: String(p.tests) }));
            }
        });

        var tableCaptionId = nextId('chart-caption');
        var table = el('table', { className: 'data-table' }, [
            el('caption', { id: tableCaptionId, text: 'Tests at Each Milestone' }),
            el('thead', null, el('tr', null, ['Milestone', 'Commit', 'Tests'].map(function (h) { return el('th', { scope: 'col', text: h }); }))),
            el('tbody', null, points.map(function (p) {
                return el('tr', null, [
                    el('th', { scope: 'row', text: p.label }),
                    el('td', null, el('code', { text: p.commit || '' })),
                    el('td', { text: String(p.tests) }),
                ]);
            })),
        ]);

        // Below 64rem the chart keeps a readable size and scrolls sideways.
        // No hover tooltip: the description and the data table carry every
        // figure it showed.
        var headingId = nextId('chart-heading');
        clear(container);
        append(container, [
            el('h3', { id: headingId, text: 'Automated Tests at Each Milestone' }),
            el('p', { className: 'chart__sub', text: 'The suite grew with every milestone; each test carries its catalogue ID from the test strategy.' }),
            el('div', { className: 'chart__scroll', role: 'region', tabindex: '0', 'aria-labelledby': headingId }, root),
            el('details', null, [
                el('summary', { text: 'Show the Data Table' }),
                el('div', { className: 'table-wrap', role: 'region', tabindex: '0', 'aria-labelledby': tableCaptionId }, table),
            ]),
        ]);
    }

    // -------------------------------------------------------------------------
    // Figures and one-line stats placed in the HTML
    // -------------------------------------------------------------------------

    function renderShots() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-shot]'), function (figure) {
            var id = figure.getAttribute('data-shot');
            var s = shot(id);
            clear(figure);
            append(figure, [image(id), s && s.caption ? el('figcaption', { text: s.caption }) : null]);
        });
    }

    function renderStatTexts() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-stat-text]'), function (node) {
            var key = node.getAttribute('data-stat-text');
            if (key === 'generated') {
                node.textContent = DATA ? 'Figures captured on ' + String(DATA.generatedAt || '').slice(0, 10) + ' at commit ' + (DATA.commit || '') + ', from the running app and the project\'s records.' : '';
                return;
            }
            if (key === 'logEntries') {
                var s = stat('logEntries');
                node.textContent = s ? 'Every significant step is in the AI usage log: ' + (s.display || s.value) + ' entries recording what was asked, what was produced, how it was checked and, where I decided something, what I decided.' : '';
                return;
            }
            var st = stat(key);
            node.textContent = st ? (st.label + ': ' + (st.display || st.value)) : '';
        });
    }

    // -------------------------------------------------------------------------
    // Start
    // -------------------------------------------------------------------------

    var renderers = {
        'rules-table': renderRulesTable,
        explorer: renderExplorer,
        storyboard: renderStoryboard,
        'api-explorer': renderApiExplorer,
        race: renderRace,
        stats: renderStats,
        chart: renderChart,
    };

    Array.prototype.forEach.call(document.querySelectorAll('[data-render]'), function (node) {
        var render = renderers[node.getAttribute('data-render')];
        if (render) {
            render(node);
        }
    });
    renderShots();
    renderStatTexts();
    show(indexFromHash(), { initial: true });
}());
