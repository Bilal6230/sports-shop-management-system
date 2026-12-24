<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#079452">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('shop.name') }}</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23079452'/%3E%3Cpath d='M9 20.5c1.6 1.6 3.9 2.5 6.6 2.5 3.6 0 5.9-1.7 5.9-4.4 0-2.4-1.7-3.5-5.1-4.2l-1.6-.3c-1.8-.4-2.5-.9-2.5-1.8 0-1.1 1.1-1.8 2.9-1.8 1.6 0 3 .6 4 1.6l1.9-2.2C20.6 8.6 18.5 7.8 16 7.8c-3.4 0-5.7 1.8-5.7 4.4 0 2.3 1.6 3.6 4.9 4.2l1.6.3c1.9.4 2.7.9 2.7 1.9 0 1.1-1.2 1.9-3.1 1.9-2 0-3.8-.8-5.1-2.1Z' fill='white'/%3E%3C/svg%3E">
{{-- Apply the saved theme before first paint so dark mode never flashes. --}}
<script>
    (() => {
        const saved = JSON.parse(localStorage.getItem('ssms.theme') ?? '"system"');
        const dark = saved === 'dark' || (saved === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
