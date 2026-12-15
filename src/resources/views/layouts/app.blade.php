<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Registro servizi') · Nyx</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('clients.index') }}"><span class="brand-mark">N</span> Registro servizi</a>
        <button class="topbar-menu-toggle" type="button" aria-label="Apri il menu" aria-expanded="false" aria-controls="main-navigation">
            <span></span><span></span><span></span>
        </button>
        <nav class="topbar-nav" id="main-navigation" aria-label="Navigazione principale">
            <a href="{{ route('clients.index') }}">Clienti</a>
            <a href="{{ route('hosting.index') }}">Hosting</a>
            <a href="{{ route('services.unassigned') }}">Da associare</a>
            <a href="{{ route('service-catalog.index') }}">Catalogo servizi</a>
            <a href="{{ route('imports.index') }}">Importazioni</a>
            @if(session('internal_authenticated'))
                <form method="post" action="{{ route('logout') }}">@csrf<button class="button button-secondary" type="submit">Esci</button></form>
            @endif
        </nav>
    </header>
    <main class="page-shell">
        @if (session('success')) <div class="notice">{{ session('success') }}</div> @endif
        @if ($errors->any()) <div class="notice notice-error">Controlla i campi evidenziati e riprova.</div> @endif
        @yield('content')
    </main>
</body>
</html>
