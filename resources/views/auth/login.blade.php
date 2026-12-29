<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('auth.login_title') }} — DadosComunidade</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4">
    <main class="w-full max-w-md bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-dadoscomunidade.png') }}" alt="DadosComunidade" class="h-9 w-9 rounded-lg object-contain">
                <h1 class="text-xl font-semibold text-[#135B91]">{{ __('auth.login_title') }}</h1>
            </div>
            <form method="POST" action="{{ route('locale.switch') }}">
                @csrf
                <label for="locale" class="sr-only">Language</label>
                <select id="locale" name="locale" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded px-2 py-1">
                    <option value="tet" @selected(app()->getLocale() === 'tet')>Tetum</option>
                    <option value="pt" @selected(app()->getLocale() === 'pt')>Português</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                </select>
            </form>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">{{ __('auth.email_label') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#135B91]">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">{{ __('auth.password_label') }}</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#135B91]">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300">
                    <span>{{ __('auth.remember_label') }}</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-[#135B91] hover:underline">{{ __('auth.forgot_link') }}</a>
            </div>

            <button type="submit" class="w-full rounded-lg bg-[#135B91] text-white py-2.5 text-sm font-medium hover:bg-[#0f4a77] focus:outline-none focus:ring-2 focus:ring-[#135B91]">
                {{ __('auth.login_button') }}
            </button>
        </form>
    </main>
</body>
</html>
