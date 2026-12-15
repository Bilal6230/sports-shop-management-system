@props(['title' => null])

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body class="h-full bg-white dark:bg-zinc-950" x-data>
    {{ $slot }}
    @include('layouts.partials.toaster')
</body>
</html>
