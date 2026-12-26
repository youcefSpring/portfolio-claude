@extends('layouts.public')

@section('title', 'Login')

@section('content')
<section class="page-head relative min-h-[85svh] flex items-center justify-center px-4 py-28">
    <canvas data-terrain class="terrain" aria-hidden="true"></canvas>
    <div class="card relative w-full max-w-md rounded-2xl p-8">
        <h1 class="text-3xl font-bold t-hi mb-8">Welcome back</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <div>
                <label for="email" class="block text-sm font-semibold t-hi mb-2">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="field w-full">
                @error('email')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold t-hi mb-2">Password</label>
                <div class="relative">
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="field w-full pr-12">
                    <button type="button" id="togglePassword" aria-label="Show password" aria-pressed="false" class="absolute inset-y-0 right-0 w-12 t-low hover-hi"><i class="fas fa-eye text-sm"></i></button>
                </div>
                @error('password')<p class="mt-1 text-sm text-red-500">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="w-4 h-4" style="accent-color: var(--accent)" @checked(old('remember'))> Remember me</label>
            <button type="submit" id="loginBtn" class="w-full py-3 font-semibold rounded-full btn-solid">Sign in</button>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.setAttribute('aria-pressed', show);
        this.querySelector('i').className = 'fas text-sm ' + (show ? 'fa-eye-slash' : 'fa-eye');
    });
</script>
@endpush
