<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="LocMaison, trouvez et gérez votre location en toute confiance.">
    <title>@yield('title', 'LocMaison — Location en confiance')</title>
    <link rel="stylesheet" href="{{ asset('css/platform.css') }}">
    <script src="{{ asset('js/platform.js') }}" defer></script>
</head>
<body>
<header class="topbar">
    <div class="container nav">
        <a class="logo" href="{{ route('home') }}"><span class="logo-mark">L</span>LocMaison</a>
        <button class="nav-toggle" aria-label="Ouvrir le menu" aria-expanded="false">☰</button>
        <nav class="nav-links">
            <a href="{{ route('listings.index') }}">Logements</a>
            <a href="{{ route('agencies.index') }}">Agences</a>
            <a href="{{ route('services') }}">Services</a>
            <a href="{{ route('about') }}">À propos</a>
        </nav>
        <div class="nav-actions">
            @auth
                <a class="nav-account" href="{{ route('dashboard') }}">Mon espace</a>
                <a href="{{ route('messages.index') }}">Messages</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="link-button">Déconnexion</button></form>
            @else
                <a href="{{ route('login') }}">Connexion</a>
                <a class="button button-small" href="{{ route('register') }}">Créer un compte</a>
            @endauth
        </div>
    </div>
</header>
<main>
    @if(session('status'))<div class="container flash success">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="container flash danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="container flash danger">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
<footer class="footer site-footer">
    <div class="container">
        <div class="footer-columns">
            <section class="footer-brand">
                <a class="logo" href="{{ route('home') }}"><span class="logo-mark">L</span>LocMaison</a>
                <p>Des lieux pour vivre, vraiment.</p>
            </section>
            <nav class="footer-column" aria-label="Navigation du pied de page">
                <h2>LocMaison</h2>
                <a href="{{ route('listings.index') }}">Logements</a>
                <a href="{{ route('agencies.index') }}">Agences</a>
                <a href="{{ route('services') }}">Services</a>
                <a href="{{ route('about') }}">À propos</a>
            </nav>
            <nav class="footer-column" aria-label="Informations légales">
                <h2>Informations</h2>
                <a href="{{ route('pages.show', ['slug' => 'mentions-legales']) }}">Mentions légales</a>
                <a href="{{ route('pages.show', ['slug' => 'confidentialite']) }}">Confidentialité</a>
                <a href="{{ route('pages.show', ['slug' => 'conditions-utilisation']) }}">Conditions d’utilisation</a>
            </nav>
            <section class="footer-column footer-contact">
                <h2>Nous contacter</h2>
                <a href="mailto:contact@locmaison-ne.com">contact@locmaison-ne.com</a>
                <a href="tel:+22776739242">+227 76 73 92 42</a>
                <a href="https://wa.me/22776739242" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                <span>Niamey, Niger</span>
                <h3>Suivez-nous</h3>
                <span class="footer-social-note">Retrouvez bientôt LocMaison sur les réseaux sociaux.</span>
            </section>
        </div>
        <div class="footer-bottom"><span>© {{ date('Y') }} LocMaison</span><span>Des lieux pour vivre, vraiment.</span></div>
    </div>
</footer>
</body>
</html>
