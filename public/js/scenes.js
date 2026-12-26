/*
 * One small animation per section, each about PHP, Laravel, AI or teaching.
 * <canvas data-scene="name" data-words='["real","content"]'>
 *
 * A scene is draw(s, t): s has ctx, w, h, colours and words; t is seconds.
 * Only scenes on screen run. With reduced motion each shows one still frame.
 */
(function () {
    'use strict';

    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const TAU = Math.PI * 2;
    const clamp = value => Math.max(0, Math.min(1, value));
    const ease = value => { value = clamp(value); return value * value * (3 - 2 * value); };

    /* ---------- Drawing helpers ---------- */

    function text(s, value, x, y, colour, size, align, weight) {
        s.ctx.font = (weight || 500) + ' ' + (size || 13) + 'px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
        s.ctx.textAlign = align || 'left';
        s.ctx.textBaseline = 'middle';
        s.ctx.fillStyle = colour;
        s.ctx.fillText(value, x, y);
        return s.ctx.measureText(value).width;
    }

    function box(s, x, y, w, h, fill, stroke, radius) {
        s.ctx.beginPath();
        s.ctx.roundRect(x, y, w, h, radius === undefined ? 9 : radius);
        if (fill) { s.ctx.fillStyle = fill; s.ctx.fill(); }
        if (stroke) { s.ctx.strokeStyle = stroke; s.ctx.lineWidth = 1.5; s.ctx.stroke(); }
    }

    function dot(s, x, y, radius, colour) {
        s.ctx.fillStyle = colour;
        s.ctx.beginPath();
        s.ctx.arc(x, y, radius, 0, TAU);
        s.ctx.fill();
    }

    function line(s, points, colour, width) {
        s.ctx.strokeStyle = colour;
        s.ctx.lineWidth = width || 1.5;
        s.ctx.lineJoin = s.ctx.lineCap = 'round';
        s.ctx.beginPath();
        points.forEach(([x, y], i) => i ? s.ctx.lineTo(x, y) : s.ctx.moveTo(x, y));
        s.ctx.stroke();
    }

    const cut = (value, length) => value.length > length ? value.slice(0, Math.max(1, length - 1)) + '…' : value;
    const alpha = (s, value, draw) => { s.ctx.globalAlpha = clamp(value); draw(); s.ctx.globalAlpha = 1; };

    /* ---------- Linux terminal window ---------- */

    const BAR = 28;

    function terminal(s, title) {
        box(s, 1, 1, s.w - 2, s.h - 2, s.card, s.border, 12);
        line(s, [[1, BAR], [s.w - 1, BAR]], s.border, 1);
        ['#ff5f57', '#febc2e', '#28c840'].forEach((colour, i) => dot(s, 18 + i * 17, BAR / 2 + 1, 5, colour));
        text(s, title || s.user + '@linux: ~', s.w / 2 + 20, BAR / 2 + 1, s.low, 12, 'center');
    }

    // user@linux:~$ command, typed as far as progress (0 to 1)
    function prompt(s, t, y, command, progress, busy) {
        let x = 16;
        x += text(s, s.user + '@linux', x, y, s.accent, 12, 'left', 700);
        x += text(s, ':~$ ', x, y, s.mid, 12);
        x += text(s, command.slice(0, Math.floor(clamp(progress) * command.length)), x, y, s.hi, 12);
        if (!busy && (progress < 1 || Math.floor(t * 2) % 2)) { s.ctx.fillStyle = s.accent; s.ctx.fillRect(x + 2, y - 7, 7, 14); }
    }

    // Runs a drawing inside a terminal, as the output of a command
    const command = (value, still, draw) => ({
        still,
        draw(s, t) {
            terminal(s);
            prompt(s, t, BAR + 20, value, calm ? 1 : s.age / 1.2, s.age > 1.6);
            if (!calm && s.age < 1.4) return;
            const top = BAR + 38, inner = Object.assign(Object.create(s), { w: s.w - 32, h: s.h - top - 10 });
            s.ctx.save();
            s.ctx.translate(16, top);
            s.ctx.beginPath();
            s.ctx.rect(-15, -4, s.w - 2, inner.h + 12);
            s.ctx.clip();
            draw(inner, calm ? t : t - 1.4);
            s.ctx.restore();
        },
    });

    /* ---------- Scenes. still = the moment shown with reduced motion ---------- */

    const scenes = {

        // Linux: who I am, asked from the shell. words = "$ command" or its output
        shell: {
            still: 60,
            draw(s, t) {
                const columns = Math.floor((s.w - 32) / 7.3), rows = [];
                let at = .5;
                s.words.forEach(value => {
                    if (value.startsWith('$ ')) {
                        rows.push({ command: value.slice(2), at });
                        at += value.length * .07 + .35;
                    } else {
                        let row = '';
                        value.split(/(?<= )(?=\S)/).forEach(word => {
                            if ((row + word).trimEnd().length > columns && row) { rows.push({ output: row.trimEnd(), at }); row = ''; }
                            row += word;
                        });
                        rows.push({ output: row.trimEnd(), at });
                        at += .9;
                    }
                });
                const time = calm ? 1e6 : t % (at + 7), fit = Math.floor((s.h - BAR - 16) / 21);
                const seen = rows.filter(row => time >= row.at);
                if (time >= at) seen.push({ command: '', at });

                terminal(s);
                seen.slice(-fit).forEach((row, i) => {
                    const y = BAR + 20 + i * 21;
                    if (row.output) text(s, cut(row.output, columns), 16, y, s.hi, 12);
                    else prompt(s, t, y, row.command, row.command ? (time - row.at) / (row.command.length * .07) : 1, row !== seen[seen.length - 1]);
                });
                if (!seen.length) prompt(s, t, BAR + 20, '', 1);
            },
        },

        // AI: signals pass forward through a network, from what I know to what I do
        neural: {
            still: 2.6,
            draw(s, t) {
                const inputs = ['PHP', 'Laravel', 'AI'], outputs = ['build', 'teach'];
                const sizes = [3, 5, 5, 2], left = 78, right = s.w - 66;
                const node = (layer, i) => [left + (right - left) * layer / 3, s.h / 2 + (i - (sizes[layer] - 1) / 2) * Math.min(34, s.h / 5.4)];
                const wave = (t * .85) % 4.4 - .3;

                for (let layer = 0; layer < 3; layer++) {
                    const step = wave - layer;
                    for (let a = 0; a < sizes[layer]; a++) for (let b = 0; b < sizes[layer + 1]; b++) {
                        const from = node(layer, a), to = node(layer + 1, b), used = (a * 7 + b * 5 + layer * 3) % 4 === 0;
                        alpha(s, used && step > 0 && step < 1.3 ? .75 : .2, () => line(s, [from, to], used ? s.accent : s.low, 1));
                        if (used && step > 0 && step < 1) dot(s, from[0] + (to[0] - from[0]) * step, from[1] + (to[1] - from[1]) * step, 3, s.accent);
                    }
                }
                sizes.forEach((count, layer) => {
                    const glow = Math.exp(-Math.pow((wave - layer) * 2.4, 2));
                    for (let i = 0; i < count; i++) {
                        const [x, y] = node(layer, i);
                        dot(s, x, y, 7.5, s.card);
                        alpha(s, .25 + glow * .75, () => dot(s, x, y, 5 + glow * 2.5, s.accent));
                        if (layer === 0) text(s, inputs[i], x - 16, y, s.mid, 12, 'right');
                        if (layer === 3) text(s, outputs[i], x + 16, y, s.mid, 12);
                    }
                });
            },
        },

        // Laravel: a request visits each layer, and the response comes back
        lifecycle: command('curl localhost/projects', 2.4, (s, t) => {
            const stops = s.w < 430 ? ['Route', 'Controller', 'Model', 'View'] : ['Route', 'Middleware', 'Controller', 'Model', 'View'];
            const n = stops.length, gap = 12, width = (s.w - 4 - gap * (n - 1)) / n, y = s.h * .3, height = 42;
            const centre = i => 2 + i * (width + gap) + width / 2;
            const cycle = t % 7.5, position = cycle / 1.05 - .4, active = Math.round(position), back = clamp((cycle - 5.4) / 1.4);

            line(s, [[centre(0), y], [centre(n - 1), y]], s.border, 2);
            stops.forEach((name, i) => {
                const on = i === active && back === 0, done = position > i;
                box(s, centre(i) - width / 2, y - height / 2 - (on ? 4 : 0), width, height, s.card, on || done ? s.accent : s.border);
                text(s, name, centre(i), y - (on ? 4 : 0), on ? s.accent : done ? s.hi : s.mid, s.w < 430 ? 11 : 12, 'center', 600);
            });
            if (position < n - 1) dot(s, centre(0) + (centre(n - 1) - centre(0)) * clamp(position / (n - 1)), y + height / 2 + 9, 4.5, s.accent);

            const curve = p => [centre(n - 1) + (centre(0) - centre(n - 1)) * p, y + height / 2 + 9 + Math.sin(p * Math.PI) * s.h * .22];
            line(s, Array.from({ length: 31 }, (_, i) => curve(i / 30)), s.border, 1.5);
            if (back > 0 && back < 1) dot(s, ...curve(ease(back)), 4.5, s.accent);
            if (back === 1) text(s, 'HTTP/1.1 200 OK', 2, s.h - 6, s.accent, 12, 'left', 700);
        }),

        // Laravel: the career runs as migrations. words = "2024_08_php_developer"
        migrate: {
            still: 60,
            draw(s, t) {
                const jobs = s.words, typing = 1.3, each = .85;
                const time = Math.min(t, calm ? 1e9 : t % (typing + jobs.length * each + 4));
                const rows = Math.floor((s.h - BAR - 40) / 23), shown = jobs.slice(-rows), columns = Math.floor((s.w - 32) / 7.3);

                terminal(s);
                prompt(s, t, BAR + 20, 'php artisan migrate', time / typing);

                shown.forEach((job, i) => {
                    const progress = (time - typing - i * each) / each, y = BAR + 46 + i * 23;
                    if (progress <= 0) return;
                    const name = cut(job, columns - 9), dots = Math.max(2, columns - name.length - 7);
                    const width = text(s, name, 16, y, s.mid, 12);
                    text(s, '.'.repeat(Math.ceil(dots * clamp(progress))), 16 + width + 6, y, s.border, 12);
                    if (progress >= 1) text(s, 'DONE', s.w - 16, y, s.accent, 12, 'right', 700);
                });
            },
        },

        // PHP: code that practises each skill in turn
        code: {
            still: 60,
            draw(s, t) {
                const words = s.words.length ? s.words : ['PHP'];
                const listed = [];
                const room = Math.floor((s.w - 60) / 7.8);
                for (const word of words) { if (listed.join("', '").length + word.length + 6 > room) break; listed.push(word); }
                if (!listed.length) listed.push(cut(words[0], room - 4));

                const list = listed.flatMap(word => [["'" + word + "'", s.accent], [', ', s.low]]);
                const lines = [
                    [['$skills', s.hi], [' = [', s.low]],
                    [['    ', s.low], ...list],
                    [['];', s.low]],
                    [['foreach', s.accent], [' (', s.low], ['$skills', s.hi], [' as ', s.accent], ['$skill', s.hi], [') {', s.low]],
                    [['    practice', s.mid], ['(', s.low], ['$skill', s.hi], [');', s.low]],
                    [['}', s.low]],
                ];
                const total = lines.flat().reduce((sum, [value]) => sum + value.length, 0), speed = 38;
                const time = calm ? 60 : t % (total / speed + 9);
                let left = time * speed;

                terminal(s, 'vim skills.php');
                const height = Math.min(26, (s.h - BAR - 22) / 6), top = BAR + 11;
                lines.forEach((parts, row) => {
                    let x = 18;
                    parts.forEach(([value, colour]) => {
                        if (left <= 0) return;
                        x += text(s, value.slice(0, Math.ceil(left)), x, top + height * (row + .5), colour, 13);
                        left -= value.length;
                        if (left <= 0) { s.ctx.fillStyle = s.accent; s.ctx.fillRect(x + 1, top - 7 + height * (row + .5), 7, 14); }
                    });
                    if (row === 4 && left > 0) {
                        const word = words[Math.floor(Math.max(0, time - total / speed) / .9) % words.length];
                        text(s, '// ' + cut(word, Math.floor((s.w - x - 40) / 7.8)), x + 14, top + height * 4.5, s.low, 13);
                    }
                });
            },
        },

        // Laravel: job offers wait in a queue for the worker
        queue: command('php artisan queue:work', 1, (s, t) => {
            const jobs = s.words.length ? s.words : ['Your project'];
            const width = Math.min(190, s.w * .46), gap = 34, y = s.h * .42, middle = s.w / 2, span = width + gap;
            const count = Math.ceil(s.w / span) + 2, moved = t * 42;

            line(s, [[0, y + 36], [s.w, y + 36]], s.border, 2);
            for (let x = -(moved % 22); x < s.w; x += 22) dot(s, x, y + 43, 2, s.border);

            for (let i = 0; i < count; i++) {
                const x = s.w - ((moved + i * span) % (count * span)) + width / 2;
                const lap = Math.floor((moved + i * span) / (count * span));
                const job = jobs[(i + lap * count) % jobs.length], near = clamp(1 - Math.abs(x - middle) / (width * .55)), done = x < middle - width * .55;
                box(s, x - width / 2, y - 22 - near * 5, width, 46, s.card, near > .15 ? s.accent : s.border);
                text(s, cut(job, Math.floor((width - 44) / 7.3)), x - width / 2 + 32, y + 1 - near * 5, near > .15 ? s.hi : s.mid, 12);
                const cx = x - width / 2 + 17, cy = y + 1 - near * 5;
                if (done) line(s, [[cx - 5, cy], [cx - 1, cy + 4], [cx + 6, cy - 5]], s.accent, 2);
                else {
                    s.ctx.strokeStyle = near > .15 ? s.accent : s.low;
                    s.ctx.lineWidth = 2;
                    s.ctx.beginPath();
                    s.ctx.arc(cx, cy, 5, t * 6, t * 6 + (near > .15 ? 4.4 : TAU));
                    s.ctx.stroke();
                }
            }
        }),

        // Teaching: a lesson is written on the board, then wiped
        chalkboard: {
            still: 7,
            draw(s, t) {
                const time = calm ? 7 : t % 11, chalk = '#eef5ee', tint = '#ffd479';
                const part = (from, length) => clamp((time - from) / length);
                box(s, 2, 2, s.w - 4, s.h - 4, '#17392f', '#8a6a45', 8);

                s.ctx.save();
                s.ctx.beginPath();
                const wipe = ease(part(9.6, 1.1)) * s.w;
                s.ctx.rect(wipe, 0, s.w, s.h);
                s.ctx.clip();

                const ox = 26 + s.w * .15, oy = s.h - 30, half = s.w * .14, top = 22;
                line(s, [[ox - half * part(0, .5), oy], [ox + half * part(0, .5), oy]], chalk, 2);
                line(s, [[ox, oy + 8], [ox, oy + 8 - (oy + 8 - top) * part(.4, .5)]], chalk, 2);
                const amount = Math.floor(part(1, 1.5) * 40), curve = [];
                for (let i = 0; i <= amount; i++) { const x = i / 20 - 1; curve.push([ox + x * half * .85, oy - x * x * (oy - top - 12)]); }
                if (amount) { line(s, curve, tint, 2.5); dot(s, ...curve[curve.length - 1], 3.5, chalk); }

                const x = ox + half + 24, step = (s.h - 36) / 4;
                [['f(x) = x²', 2.4, tint], ['foreach ($lesson as $idea) {', 3.4, chalk], ['  understand($idea);', 5, chalk], ['}', 6, chalk]].forEach(([value, start, colour], i) => {
                    const room = s.w - x - 14, size = Math.min(15, room / 28 / .605);
                    text(s, value.slice(0, Math.ceil(part(start, .9) * value.length)), x, 18 + step * (i + .5), colour, size, 'left', 600);
                });
                s.ctx.restore();
                if (wipe > 0 && wipe < s.w) box(s, wipe - 12, s.h / 2 - 24, 24, 48, '#c9b18f', null, 4);
            },
        },

        // AI: attention. Each word of a real paper title looks at the others
        attention: {
            still: 1.1,
            draw(s, t) {
                const size = s.w < 430 ? 12 : 13, pad = 9, gap = 6, words = [];
                let width = 0;
                for (const word of s.words) {
                    const own = cut(word, 14).length * size * .61 + pad * 2;
                    if (width + own + gap > s.w && words.length) break;
                    words.push({ label: cut(word, 14), x: width, w: own });
                    width += own + gap;
                }
                if (!words.length) return;
                const y = s.h - 28, start = (s.w - width + gap) / 2, step = t / 1.7, focus = Math.floor(step) % words.length, grow = ease((step % 1) * 2.4);
                const centre = word => start + word.x + word.w / 2, from = centre(words[focus]);

                words.forEach((word, i) => {
                    if (i === focus) return;
                    const weight = .2 + .8 * Math.abs(Math.sin((focus + 1) * 2.3 + i * 1.7)), to = centre(word), height = Math.min(y - 26, 34 + Math.abs(to - from) * .42);
                    const points = [];
                    for (let k = 0; k <= 24 * grow; k++) { const p = k / 24; points.push([from + (to - from) * p, y - 17 - Math.sin(p * Math.PI) * height]); }
                    alpha(s, .2 + weight * .8, () => line(s, points, s.accent, 1 + weight * 3.2));
                    const p = (t * .9 + i * .17) % 1;
                    if (grow === 1) dot(s, to + (from - to) * p, y - 17 - Math.sin(p * Math.PI) * height, 2.5 + weight * 1.5, s.hi);
                });
                words.forEach((word, i) => {
                    box(s, start + word.x, y - 15, word.w, 30, i === focus ? s.accent : s.card, i === focus ? s.accent : s.border);
                    text(s, word.label, centre(word), y + 1, i === focus ? s.on : s.hi, size, 'center', 600);
                });
            },
        },

        // AI and teaching: learning is going down the error curve, step by step
        descent: command('./learn --every-day', 7, (s, t) => {
            const time = calm ? 7 : t % 9, left = 34, right = s.w - 12, base = s.h - 26;
            const loss = x => .72 * x * x + .1 * Math.sin(x * 7) + .1;
            const at = x => [left + (right - left) * (x + 1.15) / 2.3, base - loss(x) * (base - 38) / 1.15];
            const ball = moment => -1.02 * Math.exp(-moment * .5) * Math.cos(moment * 1.9) - .2 * (1 - Math.exp(-moment));

            line(s, [[left, 12], [left, base], [right, base]], s.border, 1.5);
            line(s, Array.from({ length: 81 }, (_, i) => at(-1.15 + i * 2.3 / 80)), s.low, 2);
            for (let i = 1; i < 26; i++) {
                const past = time - i * .07;
                if (past > 0) { const [x, y] = at(ball(past)); alpha(s, .45 * (1 - i / 26), () => dot(s, x, y - 8, 5, s.accent)); }
            }
            const [x, y] = at(ball(time));
            dot(s, x, y - 8, 8, s.accent);
            text(s, 'error', left + 8, 16, s.low, 12);
            text(s, 'lesson ' + (1 + Math.floor(Math.min(time, 7) * 3)), right, 16, s.mid, 12, 'right', 600);
            if (time > 6.4) text(s, 'learned', x, base + 14, s.accent, 12, 'center', 700);
        }),

        // AI: a language model writes a real title, choosing each next word
        nextword: {
            still: 3.2,
            draw(s, t) {
                const words = s.words.length ? s.words : ['Hello', 'world'], step = 1.25;
                const time = t % (words.length * step + 2.5), index = Math.min(words.length, Math.floor(time / step)), phase = (time % step) / step;
                const size = s.w < 430 ? 13 : 15;
                let x = 2, y = 18;

                words.slice(0, index).forEach((word, i) => {
                    const width = word.length * size * .605;
                    if (x + width > s.w - 12) { x = 2; y += 24; }
                    if (y > s.h * .42) return;
                    text(s, word, x, y, i === index - 1 ? s.accent : s.hi, size, 'left', 600);
                    x += width + size * .6;
                });
                if (Math.floor(t * 2.5) % 2 && y <= s.h * .42) { s.ctx.fillStyle = s.accent; s.ctx.fillRect(Math.min(x, s.w - 10), y - 8, 8, 16); }
                if (index >= words.length) return;

                const options = [words[index], words[(index + 2) % words.length], words[(index + 3) % words.length]].filter((word, i, all) => all.indexOf(word) === i);
                const label = Math.min(130, s.w * .34), top = s.h * .56, row = (s.h - top) / 3;
                options.forEach((word, i) => {
                    const chosen = i === 0 && phase > .62, weight = [.92, .5, .27][i] * ease(phase * 1.8), cy = top + row * (i + .4);
                    text(s, cut(word, Math.floor(label / 7.6)), label - 10, cy, chosen ? s.accent : s.mid, 12, 'right', chosen ? 700 : 500);
                    box(s, label, cy - 6, s.w - label - 2, 12, s.border, null, 6);
                    box(s, label, cy - 6, Math.max(12, (s.w - label - 2) * weight), 12, chosen ? s.accent : s.low, null, 6);
                });
            },
        },

        // Laravel: a message is mailed. words[0] = who receives it
        mail: command('php artisan tinker', 1.4, (s, t) => {
            const name = (s.words[0] || 'me').toLowerCase(), from = [30, s.h - 34], to = [s.w - 34, s.h * .5];
            const curve = p => [from[0] + (to[0] - from[0]) * p, from[1] + (to[1] - from[1]) * p - Math.sin(p * Math.PI) * s.h * .3];
            const start = text(s, '> ', 0, 8, s.accent, 12, 'left', 700);
            const x = start + text(s, 'Mail::to', start, 8, s.hi, 12);
            const y = x + text(s, "('" + name + "')", x, 8, s.accent, 12);
            text(s, '->send($message);', y, 8, s.mid, 12);

            s.ctx.setLineDash([3, 7]);
            line(s, Array.from({ length: 41 }, (_, i) => curve(i / 40)), s.low, 1.5);
            s.ctx.setLineDash([]);
            dot(s, ...from, 6, s.accent);
            text(s, 'you', from[0], from[1] + 20, s.mid, 12, 'center');

            const sinceSent = s.sentAt === undefined ? 99 : s.age - s.sentAt, flight = sinceSent < 2 ? sinceSent / 1.3 : (t % 3.4) / 2.4;
            const arrival = clamp(1 - Math.abs(flight - 1.12) * 5), lift = arrival * 5;
            box(s, to[0] - 24, to[1] - 14 - lift, 48, 34, s.card, s.accent, 6);
            line(s, [[to[0] - 22, to[1] + 4 - lift], [to[0] - 9, to[1] + 4 - lift], [to[0] - 5, to[1] + 10 - lift], [to[0] + 5, to[1] + 10 - lift], [to[0] + 9, to[1] + 4 - lift], [to[0] + 22, to[1] + 4 - lift]], s.accent, 1.5);
            text(s, 'inbox', to[0], to[1] + 34, s.mid, 12, 'center');

            if (flight < 1) {
                const p = ease(flight), [ex, ey] = curve(p), [nx, ny] = curve(Math.min(1, p + .02)), size = sinceSent < 2 ? 1.5 : 1;
                s.ctx.save();
                s.ctx.translate(ex, ey);
                s.ctx.rotate(Math.atan2(ny - ey, nx - ex) * .6);
                s.ctx.scale(size, size);
                box(s, -13, -9, 26, 18, s.accent, null, 3);
                line(s, [[-11, -7], [0, 2], [11, -7]], s.on, 1.6);
                s.ctx.restore();
            }
            if (sinceSent > 1.3 && sinceSent < 3) {
                const ring = (sinceSent - 1.3) / 1.7;
                alpha(s, 1 - ring, () => { s.ctx.strokeStyle = s.accent; s.ctx.lineWidth = 2; s.ctx.beginPath(); s.ctx.arc(to[0], to[1], 20 + ring * 60, 0, TAU); s.ctx.stroke(); });
            }
        }),
    };

    /* ---------- Running them ---------- */

    function play(canvas) {
        const scene = scenes[canvas.dataset.scene];
        if (!scene) return;
        const s = { ctx: canvas.getContext('2d'), words: JSON.parse(canvas.dataset.words), user: document.body.dataset.user || 'me', age: 0 };
        let frame = 0, visible = false, time = 0, last = 0;

        const draw = () => {
            if (!s.w) return;
            s.ctx.clearRect(0, 0, s.w, s.h);
            s.age = time;
            scene.draw(s, calm ? scene.still : time);
        };

        function resize() {
            const ratio = Math.min(devicePixelRatio || 1, 2);
            s.w = canvas.clientWidth;
            s.h = canvas.clientHeight;
            canvas.width = s.w * ratio;
            canvas.height = s.h * ratio;
            s.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            draw();
        }

        function colours() {
            const style = getComputedStyle(document.documentElement), read = name => style.getPropertyValue(name).trim();
            Object.assign(s, { hi: read('--text-hi'), mid: read('--text-mid'), low: read('--text-low'), accent: read('--accent'), on: read('--on-accent'), card: read('--card'), border: read('--scene-line') });
            draw();
        }

        function tick(now) {
            // The first frame can carry a time from just before start()
            time += Math.max(0, Math.min((now - last) / 1000, .05));
            last = now;
            draw();
            frame = visible && !document.hidden ? requestAnimationFrame(tick) : 0;
        }

        function start() {
            if (calm || frame || !visible || document.hidden) return;
            last = performance.now();
            frame = requestAnimationFrame(tick);
        }

        colours();
        new ResizeObserver(resize).observe(canvas);
        new MutationObserver(colours).observe(document.documentElement, { attributeFilter: ['class'] });
        new IntersectionObserver(entries => { visible = entries[entries.length - 1].isIntersecting; start(); }).observe(canvas);
        document.addEventListener('visibilitychange', start);
        addEventListener('message-sent', () => { s.sentAt = time; });
    }

    document.querySelectorAll('canvas[data-scene]').forEach(play);
})();
