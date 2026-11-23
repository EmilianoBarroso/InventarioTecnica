<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#003764">
    <meta name="description" content="Inventario de equipos informáticos del Hospital Universitario.">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title inertia>{{ config('app.name') }} · Hospital Universitario</title>
    <script>
        // Aplica el modo oscuro antes de pintar, para evitar un parpadeo.
        ;(function () {
            try {
                var tema = localStorage.getItem('inventario-tecnica:tema')
                var oscuro = tema ? tema === 'oscuro' : window.matchMedia('(prefers-color-scheme: dark)').matches
                if (oscuro) document.documentElement.classList.add('dark')
            } catch (e) {}
        })()
    </script>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
