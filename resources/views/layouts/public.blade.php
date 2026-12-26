<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Portfolio'))</title>

    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Theme must resolve before first paint to avoid a flash -->
    <script>
        (function () {
            const stored = localStorage.getItem('theme');
            const prefersLight = window.matchMedia('(prefers-color-scheme: light)').matches;
            document.documentElement.classList.add(stored || (prefersLight ? 'light' : 'dark'));
        })();
    </script>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        :root,
        html.dark {
            --bg: #0b0b12;
            --bg-alt: rgba(255, 255, 255, .015);
            --card: rgba(255, 255, 255, .04);
            --card-hover: rgba(255, 255, 255, .07);
            --border: rgba(255, 255, 255, .09);
            --border-strong: rgba(167, 139, 250, .45);
            --text-hi: #ffffff;
            --text-mid: #94a3b8;
            --text-low: #64748b;
            --btn-bg: #ffffff;
            --btn-text: #0b0b12;
            --grid-line: rgba(255, 255, 255, .045);
            --accent: #a78bfa;
            --accent-soft: rgba(139, 92, 246, .12);
            --logo-invert: 1;
        }

        html.light {
            --bg: #fbfbfd;
            --bg-alt: rgba(15, 23, 42, .025);
            --card: #ffffff;
            --card-hover: #ffffff;
            --border: rgba(15, 23, 42, .1);
            --border-strong: rgba(124, 58, 237, .45);
            --text-hi: #0f172a;
            --text-mid: #475569;
            --text-low: #64748b;
            --btn-bg: #0f172a;
            --btn-text: #ffffff;
            --grid-line: rgba(15, 23, 42, .05);
            --accent: #7c3aed;
            --accent-soft: rgba(124, 58, 237, .08);
            --logo-invert: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text-mid);
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Space Grotesk', sans-serif;
            letter-spacing: -0.02em;
        }

        .t-hi { color: var(--text-hi); }
        .t-mid { color: var(--text-mid); }
        .t-low { color: var(--text-low); }
        .hover-hi:hover { color: var(--text-hi); }
        .accent { color: var(--accent); }
        .bg-alt { background: var(--bg-alt); }
        .border-base { border-color: var(--border); }
        .section-line { border-top: 1px solid var(--border); }

        .gradient-text {
            background: linear-gradient(120deg, #8b5cf6 0%, #6366f1 50%, #0ea5e9 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        html.dark .gradient-text {
            background: linear-gradient(120deg, #c4b5fd 0%, #818cf8 50%, #38bdf8 100%);
            -webkit-background-clip: text;
            background-clip: text;
        }

        .btn-solid { background: var(--btn-bg); color: var(--btn-text); }
        .btn-solid:hover { opacity: .88; }

        .btn-ghost { border: 1px solid var(--border); color: var(--text-hi); }
        .btn-ghost:hover { background: var(--card-hover); }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
        }

        html.dark .card { backdrop-filter: blur(12px); }

        .card:hover {
            border-color: var(--border-strong);
            background: var(--card-hover);
        }

        html.light .card { box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        html.light .card:hover { box-shadow: 0 12px 32px rgba(15, 23, 42, .08); }

        .pill {
            background: var(--accent-soft);
            border: 1px solid var(--border);
            color: var(--accent);
        }

        .aurora::before,
        .aurora::after {
            content: '';
            position: absolute;
            border-radius: 9999px;
            filter: blur(90px);
            pointer-events: none;
            opacity: .5;
        }

        html.light .aurora::before,
        html.light .aurora::after { opacity: .22; }

        .aurora::before {
            width: 34rem; height: 34rem;
            background: radial-gradient(circle, #7c3aed 0%, transparent 70%);
            top: -8rem; left: -6rem;
        }

        .aurora::after {
            width: 30rem; height: 30rem;
            background: radial-gradient(circle, #0ea5e9 0%, transparent 70%);
            bottom: -10rem; right: -8rem;
        }

        .grid-bg {
            background-image:
                linear-gradient(to right, var(--grid-line) 1px, transparent 1px),
                linear-gradient(to bottom, var(--grid-line) 1px, transparent 1px);
            background-size: 56px 56px;
            mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, #000 40%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, #000 40%, transparent 100%);
        }

        .nav-scrolled {
            background: color-mix(in srgb, var(--bg) 82%, transparent);
            backdrop-filter: blur(16px);
        }

        /* Mobile menu panel needs its own background: the nav is transparent
           until scrolled, so links would otherwise sit on top of page content. */
        .mobile-panel {
            background: var(--bg);
            border-top: 1px solid var(--border);
        }

        .field {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: .75rem;
            color: var(--text-hi);
            padding: .75rem 1rem;
            font-size: .875rem;
        }
        .field:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
        .field::placeholder { color: var(--text-low); }
        .field option { background: var(--bg); color: var(--text-hi); }

        /* Rich text written in the admin (blog posts) */
        .article { line-height: 1.8; overflow-wrap: break-word; }
        .article > * + * { margin-top: 1.25rem; }
        .article h1, .article h2, .article h3, .article h4 { color: var(--text-hi); font-weight: 700; line-height: 1.3; margin-top: 2.25rem; }
        .article h1, .article h2 { font-size: 1.6rem; }
        .article h3, .article h4 { font-size: 1.25rem; }
        .article a { color: var(--accent); text-decoration: underline; }
        .article strong { color: var(--text-hi); }
        .article ul { list-style: disc; padding-left: 1.5rem; }
        .article ol { list-style: decimal; padding-left: 1.5rem; }
        .article blockquote { border-left: 3px solid var(--accent); padding-left: 1rem; }
        .article code { background: var(--accent-soft); border-radius: .3rem; padding: .1rem .35rem; font-size: .9em; }
        .article pre { background: #0f172a; color: #e2e8f0; border-radius: .75rem; padding: 1rem 1.25rem; overflow-x: auto; }
        .article pre code { background: none; padding: 0; }
        .article img { max-width: 100%; border-radius: .75rem; }
        .article table { display: block; overflow-x: auto; }
        .article th, .article td { border: 1px solid var(--border); padding: .5rem .75rem; text-align: left; }

        .prose-plain { line-height: 1.75; white-space: pre-line; }

        html { scroll-behavior: smooth; }
        ::selection { background: var(--accent); color: #fff; }
    </style>

    @stack('styles')
</head>

<body class="antialiased">
    @php
        $siteOwner = \App\Models\User::where('role', 'admin')->first();
    @endphp

    @include('partials.public-nav', ['brand' => $siteOwner->name ?? config('app.name', 'Portfolio')])

    @yield('content')

    <!-- Footer -->
    <footer class="section-line py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm t-low">
            <p>&copy; {{ date('Y') }} {{ $siteOwner->name ?? config('app.name', 'Portfolio') }}. All rights reserved.</p>
            <a href="#" class="hover:underline">Back to top ↑</a>
        </div>
    </footer>

    <script>
        const root = document.documentElement;
        const themeIcons = document.querySelectorAll('[data-theme-icon]');

        function paintThemeIcon() {
            const isDark = root.classList.contains('dark');
            themeIcons.forEach(i => i.className = (isDark ? 'fas fa-sun' : 'fas fa-moon') + ' text-sm');
        }

        function toggleTheme() {
            const isDark = root.classList.contains('dark');
            root.classList.remove(isDark ? 'dark' : 'light');
            root.classList.add(isDark ? 'light' : 'dark');
            localStorage.setItem('theme', isDark ? 'light' : 'dark');
            paintThemeIcon();
        }

        document.getElementById('theme-toggle').addEventListener('click', toggleTheme);
        document.getElementById('theme-toggle-mobile').addEventListener('click', toggleTheme);

        paintThemeIcon();

        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');

        function setMenu(open) {
            mobileMenu.classList.toggle('hidden', !open);
            mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            mobileMenuBtn.querySelector('i').className = open ? 'fas fa-xmark' : 'fas fa-bars';
        }

        mobileMenuBtn.addEventListener('click', () => setMenu(mobileMenu.classList.contains('hidden')));
        mobileMenu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setMenu(false)));

        const nav = document.getElementById('nav');
        window.addEventListener('scroll', () => nav.classList.toggle('nav-scrolled', window.scrollY > 40), { passive: true });
    </script>

    <script>
        // Copy buttons: data-copy holds the text, the inner span shows the result
        document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
            const label = button.querySelector('span');
            const original = button.dataset.label ??= label.textContent;
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                label.textContent = 'Copied';
            } catch {
                label.textContent = 'Copy failed';
            }
            setTimeout(() => label.textContent = original, 2000);
        }));
    </script>

    @stack('scripts')
</body>
</html>
