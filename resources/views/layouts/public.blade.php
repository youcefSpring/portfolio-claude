<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $siteOwner = \App\Models\User::siteOwner(); $brand = $siteOwner->name ?? config('app.name', 'Portfolio'); @endphp
    <title>@hasSection('title')@yield('title') · @endif{{ $brand }}</title>

    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif

    <!-- Theme and mode are set before the first paint to avoid a flash -->
    <script>
        (function (root) {
            let theme, mode;
            try { theme = localStorage.getItem('theme'); mode = localStorage.getItem('mode'); } catch (e) {}
            root.classList.add(theme || (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark'));
            if (mode === 'teacher') root.classList.add('teacher');
        })(document.documentElement);
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>

<body class="antialiased" data-user="{{ Str::slug(Str::afterLast($brand, ' ')) }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2 rounded-lg btn-solid">Skip to content</a>

    @include('partials.public-nav')

    <main id="main">@yield('content')</main>

    <footer class="section-line py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm t-low">
            <p>&copy; {{ date('Y') }} {{ $brand }}</p>
            <div class="flex items-center gap-6">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="hover-hi">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="hover-hi">Log out</button></form>
                @else
                    <a href="{{ route('login') }}" class="hover-hi">Admin login</a>
                @endauth
                <a href="#" class="hover-hi">Back to top <i class="fas fa-arrow-up ml-1 text-xs"></i></a>
            </div>
        </div>
    </footer>

    <script src="{{ asset('js/scenes.js') }}?v={{ filemtime(public_path('js/scenes.js')) }}"></script>
    <script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
    @stack('scripts')
</body>
</html>
