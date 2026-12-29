<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.reset_password_title') }} — DadosComunidade</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4">
    <main class="w-full max-w-md bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
        <h1 class="text-lg font-semibold text-[#135B91]">{{ __('ui.reset_password_title') }}</h1>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">{{ __('auth.email_label') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">{{ __('auth.password_label') }}</label>
                <input id="password" name="password" type="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.confirm_password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-[#135B91] text-white py-2.5 text-sm font-medium">
                {{ __('ui.reset_password_title') }}
            </button>
        </form>
    </main>
</body>
</html>
