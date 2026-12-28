<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#079452">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ setting('shop.name') }}</title>
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/icon-32.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/icon-180.png') }}">
{{-- Apply the saved theme before first paint so dark mode never flashes. --}}
<script>
    (() => {
        const saved = JSON.parse(localStorage.getItem('ssms.theme') ?? '"system"');
        const dark = saved === 'dark' || (saved === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
