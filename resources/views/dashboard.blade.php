<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — DataMasyarakat</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 p-6">
    <div class="max-w-3xl mx-auto bg-white rounded-xl border border-slate-200 p-6 flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#135B91]">DataMasyarakat</h1>
            <p class="text-sm text-slate-600">
                {{ auth()->user()->name }} ({{ auth()->user()->activeRoleCode() ?? 'NO_ROLE' }})
            </p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-100">
                Logout
            </button>
        </form>
    </div>
</body>
</html>
