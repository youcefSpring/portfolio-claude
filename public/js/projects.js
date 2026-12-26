/*
 * Projects carousel: a native horizontal scroller (so phones swipe it) turned in 3D,
 * and a particle cloud in each slide that forms the project's technologies, then its picture.
 * When a slide has shown everything, the carousel moves on to the next one.
 */
(function () {
    'use strict';

    const carousel = document.querySelector('[data-carousel]');
    if (!carousel) return;

    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const track = carousel.querySelector('[data-track]');
    const slides = [...track.querySelectorAll('[data-slide]')];
    const clamp = (value, low, high) => Math.max(low, Math.min(high, value));
    const pause = carousel.querySelector('[data-pause]');
    let active = -1, paused = calm, touched = -Infinity;

    // Moving on waits while the visitor is busy with the slide
    function moveOn() {
        if (paused || slides.length < 2) return 'repeat';
        const busy = performance.now() - touched < 3000 || document.querySelector('dialog[open]') || track.querySelector(':focus-visible');
        if (busy) return 'wait';
        goTo(active + 1);
        return 'leave';
    }

    /* ---------- Particles ---------- */

    const HOLD = 2.8, HOLD_PICTURE = 5;

    function loadImage(url) {
        return new Promise((resolve, reject) => {
            const image = new Image();
            image.onload = () => resolve(image);
            image.onerror = reject;
            image.src = url;
        });
    }

    // Brand icons have no size of their own, which some browsers refuse to draw
    async function loadIcon(url) {
        const response = await fetch(url);
        if (!response.ok) throw new Error('No icon');
        const svg = (await response.text()).replace('<svg ', '<svg width="256" height="256" ');
        return loadImage('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg));
    }

    // finished() is asked what to do once every shape was shown: 'repeat', 'wait' or 'leave'
    function createCloud(canvas, buttons, finished) {
        const ctx = canvas.getContext('2d');
        const shapes = JSON.parse(canvas.dataset.particles);
        const last = shapes.length - 1;
        let width = 0, height = 0, particles = [], targets = [], colours = {};
        let current = calm ? last : 0, since = 0, frame = 0, before = 0, running = false, pointer = null, loading = null;

        const fetchArt = () => loading || (loading = Promise.all(shapes.map(async shape => {
            try {
                if (shape.picture) shape.image = await loadImage(shape.picture);
                else if (shape.logo) shape.image = await loadImage(shape.logo);
                else if (shape.icon) shape.image = await loadIcon(shape.icon);
            } catch (error) { shape.image = null; } // its name is drawn instead
        })));

        // Where a shape sits, and which points its particles take
        function sample(shape) {
            const page = document.createElement('canvas');
            page.width = width;
            page.height = height;
            const pen = page.getContext('2d', { willReadFrequently: true });

            if (shape.image) {
                const room = shape.picture ? [width * .86, height * .8] : [height * .62, height * .62];
                const scale = Math.min(room[0] / shape.image.naturalWidth, room[1] / shape.image.naturalHeight);
                const w = shape.image.naturalWidth * scale, h = shape.image.naturalHeight * scale;
                shape.box = [(width - w) / 2, (height - h) / 2, w, h];
                pen.drawImage(shape.image, ...shape.box);
            } else {
                const words = shape.name.split(/\s+/), family = getComputedStyle(document.querySelector('h2')).fontFamily;
                let size = Math.min(height * .34, 120), lines;
                for (; size > 14; size -= 2) {
                    pen.font = `800 ${size}px ${family}`;
                    lines = [];
                    words.forEach(word => {
                        const joined = lines.length ? lines[lines.length - 1] + ' ' + word : word;
                        if (lines.length && pen.measureText(joined).width <= width * .84) lines[lines.length - 1] = joined;
                        else lines.push(word);
                    });
                    if (lines.every(line => pen.measureText(line).width <= width * .84) && lines.length * size <= height * .74) break;
                }
                pen.textAlign = 'center';
                pen.textBaseline = 'middle';
                lines.forEach((line, i) => pen.fillText(line, width / 2, height / 2 + (i - (lines.length - 1) / 2) * size));
            }

            const data = pen.getImageData(0, 0, width, height).data, points = [];
            for (let y = 0; y < height; y += 2) for (let x = 0; x < width; x += 2) {
                const at = (y * width + x) * 4;
                if (data[at + 3] > 120) points.push([x, y, shape.picture || shape.logo ? `rgb(${data[at]},${data[at + 1]},${data[at + 2]})` : null]);
            }
            if (!points.length) return [];
            // An even spread, in random order so particles cross the cloud between shapes
            const chosen = particles.map((p, i) => points[Math.floor((i + Math.random()) * points.length / particles.length)]);
            for (let i = chosen.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [chosen[i], chosen[j]] = [chosen[j], chosen[i]]; }
            shape.grain = clamp(Math.sqrt(points.length * 4 / particles.length) * 1.05, 1.6, 7);
            return chosen;
        }

        function show(index) {
            current = index;
            since = 0;
            targets = sample(shapes[index]);
            buttons.forEach(button => button.classList.toggle('on', Number(button.dataset.shape) === index));
        }

        function resize() {
            const ratio = Math.min(devicePixelRatio || 1, 2);
            if (width === canvas.clientWidth && height === canvas.clientHeight) return;
            width = canvas.clientWidth;
            height = canvas.clientHeight;
            if (!width) return;
            canvas.width = width * ratio;
            canvas.height = height * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            const count = width < 500 ? 1900 : 3000;
            particles = Array.from({ length: count }, () => ({ x: Math.random() * width, y: Math.random() * height, vx: 0, vy: 0, late: Math.random() * .55, pace: .75 + Math.random() * .5 }));
            show(current);
            settle();
        }

        // Put every particle in place at once, for slides that are not moving
        function settle() {
            particles.forEach((p, i) => { if (targets[i]) { [p.x, p.y] = targets[i]; p.vx = p.vy = 0; } });
            since = 2;
            draw();
        }

        function step(delta) {
            const force = delta * 60;
            particles.forEach((p, i) => {
                const target = targets[i];
                if (!target) return;
                const dx = target[0] - p.x, dy = target[1] - p.y;
                if (since > p.late) {
                    // A sideways push while far away makes the cloud swirl into shape
                    p.vx += (dx * .02 - dy * .008) * p.pace * force;
                    p.vy += (dy * .02 + dx * .008) * p.pace * force;
                }
                if (pointer) {
                    const px = p.x - pointer[0], py = p.y - pointer[1], far = px * px + py * py, reach = pointer[2];
                    if (far < reach * reach && far > .1) { const push = (1 - Math.sqrt(far) / reach) * 3.2 * force / Math.sqrt(far); p.vx += px * push; p.vy += py * push; }
                }
                const drag = Math.pow(.84, force);
                p.vx *= drag;
                p.vy *= drag;
                p.x += p.vx * force;
                p.y += p.vy * force;
            });
        }

        function draw() {
            const shape = shapes[current];
            ctx.clearRect(0, 0, width, height);
            const solid = shape.picture && shape.image ? clamp((since - 1.7) / .7, 0, 1) : 0;
            const grain = shape.grain || 2;
            if (solid < 1) particles.forEach((p, i) => {
                const target = targets[i];
                if (!target) return;
                ctx.fillStyle = target[2] || (i % 4 ? colours.accent : colours.hi);
                ctx.fillRect(p.x - grain / 2, p.y - grain / 2, grain, grain);
            });
            if (solid) {
                ctx.globalAlpha = solid;
                ctx.save();
                ctx.beginPath();
                ctx.roundRect(...shape.box, 10);
                ctx.clip();
                ctx.drawImage(shape.image, ...shape.box);
                ctx.restore();
                ctx.globalAlpha = 1;
            }
        }

        function tick(now) {
            const delta = clamp((now - before) / 1000, 0, .04);
            before = now;
            since += delta;
            const hold = shapes[current].picture ? HOLD_PICTURE : HOLD;
            if (since > hold) {
                const answer = current < last ? 'repeat' : finished();
                if (answer === 'repeat' && shapes.length > 1) show((current + 1) % shapes.length);
                if (answer === 'leave') since = hold - 2; // asked again if a finger stopped the slide
            }
            step(delta);
            draw();
            frame = running && !document.hidden ? requestAnimationFrame(tick) : 0;
        }

        function colour() {
            const style = getComputedStyle(document.documentElement);
            colours = { accent: style.getPropertyValue('--accent').trim(), hi: style.getPropertyValue('--text-hi').trim() };
            if (!frame) draw();
        }

        const wake = () => {
            if (!running || calm || frame || document.hidden) return;
            before = performance.now();
            frame = requestAnimationFrame(tick);
        };

        colour();
        new MutationObserver(colour).observe(document.documentElement, { attributeFilter: ['class'] });
        document.addEventListener('visibilitychange', wake);

        const place = (event, reach) => {
            const box = canvas.getBoundingClientRect();
            pointer = [(event.clientX - box.left) * width / box.width, (event.clientY - box.top) * height / box.height, reach];
        };
        canvas.addEventListener('pointermove', event => { if (event.pointerType === 'mouse') place(event, 60); });
        canvas.addEventListener('pointerdown', event => { place(event, 170); setTimeout(() => { pointer = null; }, 180); });
        canvas.addEventListener('pointerleave', () => { pointer = null; });
        buttons.forEach(button => button.addEventListener('click', () => {
            show(Number(button.dataset.shape));
            if (calm) settle();
        }));

        return {
            // Pictures and icons are only fetched once the section is near
            prepare() { fetchArt().then(() => document.fonts.ready).then(() => { width = 0; resize(); new ResizeObserver(resize).observe(canvas); wake(); }); },
            run(on) { running = on; wake(); },
            restart() { if (width && !calm && current) show(0); },
        };
    }

    const clouds = slides.map(slide => createCloud(slide.querySelector('canvas'), [...slide.querySelectorAll('[data-shape]')], moveOn));

    /* ---------- Carousel ---------- */

    const counter = carousel.querySelector('[data-counter]');
    const [previous, next] = ['[data-previous]', '[data-next]'].map(selector => carousel.querySelector(selector));
    let near = false, queued = false;

    const goTo = index => {
        const slide = slides[(index + slides.length) % slides.length];
        track.scrollTo({ left: slide.offsetLeft + slide.offsetWidth / 2 - track.clientWidth / 2, behavior: calm ? 'auto' : 'smooth' });
    };

    function update() {
        queued = false;
        const middle = track.scrollLeft + track.clientWidth / 2;
        const offsets = slides.map(slide => (slide.offsetLeft + slide.offsetWidth / 2 - middle) / slide.offsetWidth);
        if (!calm) slides.forEach((slide, i) => slide.style.setProperty('--away', clamp(offsets[i], -1.5, 1.5).toFixed(3)));

        const closest = offsets.reduce((best, offset, i) => Math.abs(offset) < Math.abs(offsets[best]) ? i : best, 0);
        if (closest !== active) {
            active = closest;
            clouds[active].restart();
            slides.forEach((slide, i) => slide.classList.toggle('active', i === active));
            if (counter) counter.textContent = `${active + 1} / ${slides.length}`;
        }
        clouds.forEach((cloud, i) => cloud.run(near && i === active));
    }
    const queue = () => { if (!queued) { queued = true; requestAnimationFrame(update); } };

    track.addEventListener('scroll', queue, { passive: true });
    ['pointermove', 'pointerdown', 'touchmove', 'keydown'].forEach(type => track.addEventListener(type, () => { touched = performance.now(); }, { passive: true }));
    new ResizeObserver(queue).observe(track);
    if (counter) {
        previous.addEventListener('click', () => goTo(active - 1));
        next.addEventListener('click', () => goTo(active + 1));
        pause.hidden = calm;
        pause.addEventListener('click', () => {
            paused = !paused;
            pause.setAttribute('aria-label', paused ? 'Play the slides' : 'Pause the slides');
            pause.firstElementChild.className = paused ? 'fas fa-play' : 'fas fa-pause';
        });
    }
    // A slide at the side comes to the middle first, wherever it is clicked
    slides.forEach((slide, i) => slide.addEventListener('click', event => {
        if (i === active || !event.detail) return;
        event.preventDefault();
        event.stopPropagation();
        goTo(i);
    }, true));

    new IntersectionObserver((entries, observer) => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        observer.disconnect();
        clouds.forEach(cloud => cloud.prepare());
    }, { rootMargin: '600px' }).observe(carousel);
    new IntersectionObserver(entries => { near = entries[entries.length - 1].isIntersecting; queue(); }).observe(track);
    update();
})();
