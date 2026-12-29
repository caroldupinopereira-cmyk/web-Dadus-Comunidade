<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('auth.forgot_link') }} — DadosComunidade</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4">
    <main class="w-full max-w-md bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
        <h1 class="text-lg font-semibold text-[#135B91]">{{ __('auth.forgot_link') }}</h1>

        @if (session('status'))
            <div role="status" class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">{{ __('auth.email_label') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="w-full rounded-lg bg-[#135B91] text-white py-2.5 text-sm font-medium">
                {{ __('ui.send_reset_link') }}
            </button>
        </form>
        <a href="{{ route('login') }}" class="block text-center text-sm text-[#135B91] hover:underline">{{ __('auth.login_button') }}</a>
    </main>
</body>
</html>
