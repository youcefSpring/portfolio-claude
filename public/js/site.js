/* Public site behaviour. Every feature is optional: pages stay readable without it. */
(function () {
    'use strict';

    const root = document.documentElement;
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $$ = (selector, scope) => [...(scope || document).querySelectorAll(selector)];
    const remember = (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* private mode */ } };

    /* ---------- Theme ---------- */

    function paintThemeIcons() {
        const dark = root.classList.contains('dark');
        $$('[data-theme-toggle]').forEach(button => {
            button.querySelector('i').className = 'fas text-sm ' + (dark ? 'fa-sun' : 'fa-moon');
            button.setAttribute('aria-label', dark ? 'Use light colours' : 'Use dark colours');
        });
    }

    $$('[data-theme-toggle]').forEach(button => button.addEventListener('click', () => {
        const next = root.classList.contains('dark') ? 'light' : 'dark';
        root.classList.remove('dark', 'light');
        root.classList.add(next);
        remember('theme', next);
        paintThemeIcons();
        terrains.forEach(terrain => terrain.recolour());
    }));

    /* ---------- Navigation ---------- */

    const nav = document.getElementById('nav');
    const menu = document.getElementById('mobile-menu');
    const menuButton = document.getElementById('mobile-menu-btn');

    if (nav) {
        const onScroll = () => nav.classList.toggle('nav-scrolled', scrollY > 30);
        addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }
    if (menu) {
        const setMenu = open => {
            menu.classList.toggle('hidden', !open);
            menuButton.setAttribute('aria-expanded', open);
            menuButton.querySelector('i').className = 'fas ' + (open ? 'fa-xmark' : 'fa-bars');
        };
        menuButton.addEventListener('click', () => setMenu(menu.classList.contains('hidden')));
        menu.addEventListener('click', event => { if (event.target.closest('a')) setMenu(false); });
        addEventListener('keydown', event => { if (event.key === 'Escape') setMenu(false); });
    }

    /* ---------- Terrain: drones over hills (engineer) or a plotted function (teacher) ---------- */

    const COLS = 70, ROWS = 42, NEAR = 1.6, STEP = .3, SPREAD = 9.8;

    function hills(x, z) {
        return .55 * Math.sin(x * .55 + 1.3) * Math.cos(z * .42)
            + .34 * Math.sin(x * 1.15 - z * .7)
            + .16 * Math.sin(x * 2.3 + z * 1.9)
            + .05 * Math.abs(x);
    }

    function ripple(x, z, time) {
        const r = Math.hypot(x - 2.2, z - 6.6) * 2.3;
        return 2.7 * Math.sin(r + .9 - time * .9) / (r * .5 + 1.15) + .1;
    }

    function createTerrain(canvas) {
        const ctx = canvas.getContext('2d');
        const teacher = () => root.classList.contains('teacher') ? 1 : 0;
        let width, height, colours, frame = 0, visible = true, last = 0;
        let time = 4, blend = teacher(), look = 0, lookTarget = 0;

        const recolour = () => {
            const style = getComputedStyle(root);
            colours = { line: style.getPropertyValue('--text-low'), accent: style.getPropertyValue('--accent'), bg: style.getPropertyValue('--bg'), hi: style.getPropertyValue('--text-hi') };
            if (calm || !frame) draw();
        };

        function resize() {
            const ratio = Math.min(devicePixelRatio || 1, 2);
            width = canvas.clientWidth;
            height = canvas.clientHeight;
            canvas.width = width * ratio;
            canvas.height = height * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            if (colours) draw();
        }

        const elevation = (x, z, travel) => hills(x, z + travel) * (1 - blend) + ripple(x, z, time) * blend;

        function project(x, y, z) {
            const focal = Math.max(width * .62, 520);
            return [width / 2 + (x - look) / z * focal, height * (.47 - .16 * blend) + (1.75 + 1.9 * blend - y) / z * focal * .62, focal / z];
        }

        function drone(x, y, z, tilt) {
            const [px, py, scale] = project(x, y, z);
            const s = scale * .17;
            ctx.save();
            ctx.translate(px, py);
            ctx.rotate(tilt);
            ctx.strokeStyle = ctx.fillStyle = colours.hi;
            ctx.lineWidth = Math.max(1.4, s * .09);
            ctx.beginPath();
            ctx.moveTo(-s, -s * .22); ctx.lineTo(s, s * .22);
            ctx.moveTo(-s, s * .22); ctx.lineTo(s, -s * .22);
            ctx.stroke();
            ctx.beginPath();
            ctx.ellipse(0, 0, s * .34, s * .2, 0, 0, 7);
            ctx.fill();
            ctx.strokeStyle = colours.accent;
            for (const [rx, ry] of [[-1, -.22], [1, .22], [-1, .22], [1, -.22]]) {
                ctx.beginPath();
                ctx.ellipse(rx * s, ry * s - s * .1, s * .42, s * .12, 0, 0, 7);
                ctx.stroke();
            }
            ctx.restore();
            return [px, py];
        }

        function draw() {
            if (!width) return;
            const travel = time * .55;
            const shift = (travel % STEP) * (1 - blend);
            ctx.clearRect(0, 0, width, height);
            ctx.lineJoin = 'round';

            // Far to near, each strip filled so nearer hills hide what is behind them
            let previous = null;
            for (let row = ROWS; row >= 0; row--) {
                const z = NEAR + row * STEP - shift;
                if (z < .7) continue;
                const points = [];
                for (let col = 0; col <= COLS; col++) {
                    const x = (col / COLS - .5) * 2 * SPREAD;
                    points.push(project(x, elevation(x, z, travel), z));
                }
                if (previous) {
                    ctx.globalAlpha = 1;
                    ctx.fillStyle = colours.bg;
                    ctx.beginPath();
                    previous.forEach(([x, y], i) => i ? ctx.lineTo(x, y) : ctx.moveTo(x, y));
                    for (let i = COLS; i >= 0; i--) ctx.lineTo(points[i][0], points[i][1]);
                    ctx.fill();

                    ctx.globalAlpha = Math.pow(1 - row / ROWS, 1.2) * .75 + .06;
                    ctx.strokeStyle = colours.line;
                    ctx.lineWidth = 1;
                    ctx.beginPath();
                    previous.forEach(([x, y], i) => i ? ctx.lineTo(x, y) : ctx.moveTo(x, y));
                    for (let i = 0; i <= COLS; i += 1) { ctx.moveTo(previous[i][0], previous[i][1]); ctx.lineTo(points[i][0], points[i][1]); }
                    ctx.stroke();
                }
                previous = points;
            }

            // Drones joined by links that carry a moving packet
            // (short page headers have no sky for them)
            if (blend < .98 && height > 480) {
                ctx.globalAlpha = 1 - blend;
                const spots = [[1.5, 4.4, 0], [3.7, 6.4, 2], [.1, 7.4, 4], [2.5, 9, 5.5]].map(([x, z, phase]) => {
                    const dx = x + Math.sin(time * .5 + phase) * .55;
                    const dz = z + Math.cos(time * .37 + phase) * .5;
                    const dy = 2.35 + (z - 4) * .16 + Math.sin(time * 1.2 + phase) * .09;
                    const ground = project(dx, elevation(dx, dz, travel), dz);
                    return { dx, dy, dz, tilt: Math.cos(time * .5 + phase) * .14, ground, at: project(dx, dy, dz) };
                });
                ctx.strokeStyle = colours.accent;
                spots.forEach(({ at, ground }) => {
                    ctx.setLineDash([2, 5]);
                    ctx.lineWidth = 1;
                    ctx.beginPath(); ctx.moveTo(at[0], at[1]); ctx.lineTo(ground[0], ground[1]); ctx.stroke();
                    ctx.setLineDash([]);
                    ctx.beginPath(); ctx.ellipse(ground[0], ground[1], ground[2] * .13, ground[2] * .04, 0, 0, 7); ctx.stroke();
                });
                [[0, 1], [0, 2], [1, 3], [2, 3]].forEach(([a, b], i) => {
                    const from = spots[a].at, to = spots[b].at, t = (time * .45 + i * .27) % 1;
                    ctx.lineWidth = 1.2;
                    ctx.beginPath(); ctx.moveTo(from[0], from[1]); ctx.lineTo(to[0], to[1]); ctx.stroke();
                    ctx.fillStyle = colours.accent;
                    ctx.beginPath(); ctx.arc(from[0] + (to[0] - from[0]) * t, from[1] + (to[1] - from[1]) * t, 3.2, 0, 7); ctx.fill();
                });
                [...spots].reverse().forEach(s => drone(s.dx, s.dy, s.dz, s.tilt));
            }

            // A point tracing the surface, with its path
            if (blend > .02 && height > 480) {
                ctx.globalAlpha = blend;
                ctx.strokeStyle = ctx.fillStyle = colours.accent;
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                let point;
                for (let i = 0; i <= 70; i++) {
                    const angle = time * .5 - 2.6 + i / 70 * 2.6;
                    const x = 2.2 + Math.cos(angle) * 2.5, z = 6.6 + Math.sin(angle) * 2.5;
                    point = project(x, elevation(x, z, travel) + .03, z);
                    i ? ctx.lineTo(point[0], point[1]) : ctx.moveTo(point[0], point[1]);
                }
                ctx.stroke();
                ctx.beginPath(); ctx.arc(point[0], point[1], 6, 0, 7); ctx.fill();
            }
            ctx.globalAlpha = 1;
        }

        function tick(now) {
            const delta = Math.min((now - last) / 1000, .05);
            last = now;
            time += delta;
            blend += (teacher() - blend) * Math.min(1, delta * 3.2);
            look += (lookTarget - look) * Math.min(1, delta * 2.5);
            draw();
            frame = visible && !document.hidden ? requestAnimationFrame(tick) : 0;
        }

        function start() {
            if (calm || frame || !visible || document.hidden) return;
            last = performance.now();
            frame = requestAnimationFrame(tick);
        }

        new ResizeObserver(resize).observe(canvas);
        new IntersectionObserver(entries => { visible = entries[0].isIntersecting; start(); }).observe(canvas);
        document.addEventListener('visibilitychange', start);
        addEventListener('pointermove', event => { lookTarget = (event.clientX / innerWidth - .5) * 1.3; }, { passive: true });
        resize();
        recolour();
        start();

        return { recolour, modeChanged() { recolour(); if (calm) { blend = teacher(); draw(); } } };
    }

    const terrains = $$('canvas[data-terrain]').map(createTerrain);
    paintThemeIcons();

    /* ---------- Engineer / Teacher: reorders the home page sections ---------- */

    const sections = document.getElementById('sections');
    const modeButtons = $$('[data-mode]');

    function applyMode(mode) {
        root.classList.toggle('teacher', mode === 'teacher');
        modeButtons.forEach(button => button.setAttribute('aria-pressed', button.dataset.mode === mode));
        if (sections) {
            // Real order in the page, so keyboard and screen readers follow it too
            [...sections.children]
                .sort((a, b) => a.dataset[mode] - b.dataset[mode])
                .forEach(section => sections.append(section));
        }
        terrains.forEach(terrain => terrain.modeChanged());
    }

    if (modeButtons.length) {
        applyMode(root.classList.contains('teacher') ? 'teacher' : 'engineer');
        modeButtons.forEach(button => button.addEventListener('click', () => {
            remember('mode', button.dataset.mode);
            applyMode(button.dataset.mode);
        }));
    }

    /* ---------- Typed roles ---------- */

    const typed = document.querySelector('[data-typed]');
    if (typed && !calm) {
        const words = JSON.parse(typed.dataset.typed);
        let word = 0, length = words[0].length, erasing = true;
        const step = () => {
            length += erasing ? -1 : 1;
            typed.textContent = words[word].slice(0, length);
            let delay = erasing ? 28 : 60;
            if (erasing && length === 0) { erasing = false; word = (word + 1) % words.length; delay = 250; }
            else if (!erasing && length === words[word].length) { erasing = true; delay = 2200; }
            setTimeout(step, delay);
        };
        if (words.length > 1) setTimeout(step, 2200);
    }

    /* ---------- Reveal, counters, career line ---------- */

    if (!calm) {
        const reveal = new IntersectionObserver(entries => entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('seen');
            reveal.unobserve(entry.target);
        }), { rootMargin: '0px 0px -8% 0px' });
        $$('[data-reveal]').forEach(element => { element.classList.add('js-reveal'); reveal.observe(element); });

        const count = new IntersectionObserver(entries => entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            count.unobserve(entry.target);
            const element = entry.target, final = element.textContent, target = parseInt(final, 10), begin = performance.now();
            const run = now => {
                const t = Math.min((now - begin) / 900, 1);
                element.textContent = t === 1 ? final : Math.round(target * (1 - Math.pow(1 - t, 3))) + final.replace(/^\d+/, '');
                if (t < 1) requestAnimationFrame(run);
            };
            requestAnimationFrame(run);
        }));
        $$('[data-count]').forEach(element => count.observe(element));
    }

    const careers = $$('.career');
    if (careers.length) {
        const grow = () => careers.forEach(list => {
            const box = list.getBoundingClientRect();
            list.style.setProperty('--progress', calm ? 1 : Math.max(0, Math.min(1, (innerHeight * .7 - box.top) / box.height)));
        });
        addEventListener('scroll', grow, { passive: true });
        addEventListener('resize', grow);
        grow();
    }

    /* ---------- Project panel ---------- */

    const sheet = document.getElementById('sheet');
    if (sheet) {
        $$('[data-sheet]').forEach(button => button.addEventListener('click', () => {
            sheet.querySelector('[data-sheet-body]').replaceChildren(document.getElementById(button.dataset.sheet).content.cloneNode(true));
            sheet.showModal();
            sheet.scrollTop = 0;
        }));
        sheet.addEventListener('click', event => {
            if (event.target === sheet || event.target.closest('[data-close]')) sheet.close();
        });
    }

    /* ---------- Copy buttons: the inner span shows the result ---------- */

    $$('[data-copy]').forEach(button => button.addEventListener('click', async () => {
        const label = button.querySelector('span');
        const original = button.dataset.label ??= label.textContent;
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            label.textContent = 'Copied';
        } catch (e) {
            label.textContent = 'Copy failed';
        }
        setTimeout(() => { label.textContent = original; }, 2000);
    }));

    /* ---------- Contact form without a reload ---------- */

    $$('form[data-contact]').forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type=submit]');
        const status = form.querySelector('[data-status]');
        const label = button.textContent;
        const say = (text, failed) => {
            status.textContent = text;
            status.className = 'text-sm font-medium ' + (failed ? 'text-red-500' : 'accent');
        };

        form.querySelectorAll('[data-error]').forEach(element => { element.textContent = ''; });
        form.querySelectorAll('[aria-invalid]').forEach(element => element.removeAttribute('aria-invalid'));
        say('');
        button.disabled = true;
        button.textContent = 'Sending…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json().catch(() => ({}));

            if (response.ok) {
                form.reset();
                say(data.message);
            } else if (response.status === 422) {
                Object.entries(data.errors).forEach(([name, messages], index) => {
                    const field = form.elements[name];
                    const slot = form.querySelector('[data-error="' + name + '"]');
                    if (!slot) return say(messages[0], true);
                    slot.textContent = messages[0];
                    field.setAttribute('aria-invalid', 'true');
                    if (!index) field.focus();
                });
            } else if (response.status === 419) {
                say('This page has been open for too long. Copy your message, reload and send it again.', true);
            } else {
                say('Your message was not sent. Please try again.', true);
            }
        } catch (e) {
            say('No connection. Your message was not sent.', true);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    }));
})();
