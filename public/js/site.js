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

    /* ---------- Terrain: hills (engineer) or a plotted function (teacher), with the skill globe in the hero ---------- */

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
        const hero = canvas.closest('.hero');
        const chips = hero ? $$('.hero-skill', hero) : [];
        const portrait = hero && hero.querySelector('[data-portrait]');
        const teacher = () => root.classList.contains('teacher') ? 1 : 0;
        let width, height, globe = null, colours, frame = 0, visible = true, last = 0;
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
            placeGlobe();
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            if (colours) draw();
        }

        const elevation = (x, z, travel) => hills(x, z + travel) * (1 - blend) + ripple(x, z, time) * blend;

        function project(x, y, z) {
            const focal = Math.max(width * .62, 520);
            return [width / 2 + (x - look) / z * focal, height * (.47 - .16 * blend) + (1.75 + 1.9 * blend - y) / z * focal * .62, focal / z];
        }

        // The skills form a slowly turning globe: beside the name on wide screens,
        // above it on phones, and circling the portrait when there is one
        function placeGlobe() {
            if (!chips.length) return;
            const origin = canvas.getBoundingClientRect(), range = document.createRange();
            range.selectNodeContents(hero.querySelector('h1'));
            const name = range.getBoundingClientRect(), wide = width >= 1024;
            const nameRight = name.right - origin.left, nameTop = name.top - origin.top;
            const photo = portrait && portrait.getBoundingClientRect();

            if (photo && wide) {
                const x = photo.left - origin.left + photo.width / 2;
                globe = { x, y: photo.top - origin.top + photo.height * .66, rx: Math.max(90, Math.min(photo.width * .7, x - nameRight - 80)), ry: photo.height * .2, ring: true };
            } else if (photo) {
                const left = photo.right - origin.left;
                globe = { x: (left + width) / 2, y: photo.top - origin.top + photo.height / 2, rx: Math.min(200, (width - left) / 2 - 45), ry: photo.height * .42 };
            } else if (wide) {
                const radius = Math.min(270, height * .31, (width - nameRight) / 2 - 75);
                globe = { x: (nameRight + width) / 2, y: height * .43, rx: radius, ry: radius };
            } else {
                globe = { x: width / 2, y: (nameTop + 64) / 2, rx: Math.min(240, width / 2 - 55), ry: (nameTop - 64) / 2 - 26 };
            }
        }

        // Evenly spread points on a sphere, each joined to its two nearest neighbours
        const points3d = chips.map((chip, i) => {
            const y = chips.length === 1 ? 0 : 1 - 2 * (i + .5) / chips.length, r = Math.sqrt(1 - y * y), angle = i * 2.39996;
            return [Math.cos(angle) * r, y, Math.sin(angle) * r];
        });
        const distance = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2]);
        const links = points3d.flatMap((point, i) => points3d.map((other, j) => [i, j, distance(point, other)])
            .filter(([, j]) => j !== i).sort((a, b) => a[2] - b[2]).slice(0, 2))
            .filter(([i, j], k, all) => i < j || !all.some(([a, b]) => a === j && b === i));

        function drawGlobe() {
            if (!globe) return;
            const turn = time * .3 + look * .9, cos = Math.cos(turn), sin = Math.sin(turn), lean = globe.ring ? 0 : .32;
            const spots = points3d.map(([x, y, z]) => {
                if (globe.ring) { const r = Math.hypot(x, z) || 1; x /= r; z /= r; }
                const across = x * cos + z * sin, deep = z * cos - x * sin;
                const up = y * Math.cos(lean) - deep * Math.sin(lean), near = deep * Math.cos(lean) + y * Math.sin(lean);
                return { x: globe.x + across * globe.rx, y: globe.y + up * globe.ry, near: (near + 1) / 2 };
            });

            ctx.strokeStyle = ctx.fillStyle = colours.accent;
            links.forEach(([a, b], i) => {
                const from = spots[a], to = spots[b], near = (from.near + to.near) / 2, t = (time * .4 + i * .37) % 1;
                ctx.globalAlpha = .12 + near * .5;
                ctx.lineWidth = .8 + near;
                ctx.beginPath(); ctx.moveTo(from.x, from.y); ctx.lineTo(to.x, to.y); ctx.stroke();
                ctx.globalAlpha = .2 + near * .8;
                ctx.beginPath(); ctx.arc(from.x + (to.x - from.x) * t, from.y + (to.y - from.y) * t, 1.5 + near * 2, 0, 7); ctx.fill();
            });
            ctx.globalAlpha = 1;

            chips.forEach((chip, i) => {
                const { x, y, near } = spots[i], scale = .6 + near * .45, half = chip.offsetWidth * scale / 2 + 6;
                chip.style.transform = `translate(${Math.max(half, Math.min(width - half, x)).toFixed(1)}px, ${y.toFixed(1)}px) translate(-50%, -50%) scale(${scale.toFixed(3)})`;
                chip.style.opacity = (.14 + .86 * Math.pow(near, 1.5)).toFixed(2);
                // The portrait sits at 50: the far half of the ring passes behind it
                chip.style.zIndex = Math.round(near * 99);
            });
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

            drawGlobe();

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
            const delta = Math.max(0, Math.min((now - last) / 1000, .05));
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
        document.fonts.ready.then(resize);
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
        // Marked blocks, plus every card; cards side by side follow each other
        $$('[data-reveal], #main section .card').filter(element => !element.closest('dialog, .page-head') && !element.parentElement.closest('[data-reveal], .card')).forEach(element => {
            element.style.transitionDelay = [...element.parentElement.children].indexOf(element) % 4 * 80 + 'ms';
            element.classList.add('js-reveal');
            element.addEventListener('transitionend', () => {
                element.classList.remove('js-reveal', 'seen');
                element.style.transitionDelay = '';
            }, { once: true });
            reveal.observe(element);
        });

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

    // Project stages: scrolling opens each 3D stack, and the next stage covers the last one
    const stages = $$('[data-stage]');
    if (stages.length && !calm) {
        let queued = false;
        const clamp = value => Math.max(0, Math.min(1, value));
        const update = () => {
            queued = false;
            const boxes = stages.map(stage => stage.getBoundingClientRect());
            stages.forEach((stage, i) => {
                if (boxes[i].bottom < -200 || boxes[i].top > innerHeight + 200) return stage.classList.remove('live');
                const next = boxes[i + 1];
                stage.classList.add('live');
                stage.style.setProperty('--open', clamp((innerHeight * .85 - boxes[i].top) / (innerHeight * .6)).toFixed(3));
                stage.style.setProperty('--covered', next ? clamp((boxes[i].bottom - next.top) / boxes[i].height).toFixed(3) : 0);
            });
        };
        const queue = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };
        addEventListener('scroll', queue, { passive: true });
        addEventListener('resize', queue);
        $$('[data-mode]').forEach(button => button.addEventListener('click', () => setTimeout(queue, 50)));
        stages.forEach(stage => stage.addEventListener('pointermove', event => {
            const box = stage.getBoundingClientRect();
            stage.style.setProperty('--mx', ((event.clientX - box.left) / box.width - .5).toFixed(3));
            stage.style.setProperty('--my', ((event.clientY - box.top) / box.height - .5).toFixed(3));
        }));
        update();
    }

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
                dispatchEvent(new Event('message-sent')); // the mail animation reacts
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
