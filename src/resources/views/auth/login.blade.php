<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accesso interno · Registro servizi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="page-shell" style="max-width:440px;padding-top:12vh">
        <section class="panel">
            <div class="panel-heading"><div><p class="eyebrow">REGISTRO SERVIZI</p><h2>Accesso interno</h2></div></div>
            <form class="form-grid" method="post" action="{{ route('login.store') }}">
                @csrf
                <label class="full-width">Password<input type="password" name="password" autocomplete="current-password" required autofocus></label>
                @error('password') <p class="notice notice-error full-width">{{ $message }}</p> @enderror
                <button class="button form-submit">Accedi</button>
            </form>
        </section>
    </main>
</body>
</html>
