<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stockroom Console — Inventory API</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Narrow:wght@500;600;700&family=Archivo:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body>

@include('panel.login')

<div id="panel-view" class="hidden">
    <header class="topbar">
        <span class="brand"><span class="tick"></span>Stockroom Console</span>
        <div class="topbar-user">
            <span id="user-email"></span>
            <button class="btn" id="signout-btn" type="button">Sign out</button>
        </div>
    </header>

    <main class="shell">
        <nav class="tabs" aria-label="Sections">
            <button class="tab active" type="button" data-tab="products">Products</button>
            <button class="tab" type="button" data-tab="categories">Categories</button>
            <button class="tab" type="button" data-tab="suppliers">Suppliers</button>
        </nav>

        @include('panel.products')
        @include('panel.categories')
        @include('panel.suppliers')
    </main>
</div>

@include('panel.modals')

<div id="toast" class="toast hidden"></div>

<script src="{{ asset('js/panel.js') }}" defer></script>
</body>
</html>
