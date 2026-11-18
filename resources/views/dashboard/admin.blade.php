@extends('layouts.platform')
@section('title', 'Administration — LocMaison')
@section('content')
<section class="container dashboard admin-dashboard">
    <header class="dashboard-head admin-dashboard-head">
        <div><p class="eyebrow">ESPACE ADMINISTRATEUR</p><h1>Tableau de bord</h1><p class="muted">Vue générale de l’activité de LocMaison.</p></div>
        <span class="admin-date">{{ now()->translatedFormat('l d F Y') }}</span>
    </header>

    <div class="admin-layout">
        <nav class="admin-sidebar" aria-label="Navigation de l’administration">
            <p class="admin-nav-label">MENU PRINCIPAL</p>
            <a class="admin-nav-link active" href="#overview">⌂ <span>Vue d’ensemble</span></a>
            <a class="admin-nav-link" href="#users">♙ <span>Utilisateurs</span><small>{{ $usersCount }}</small></a>
            <a class="admin-nav-link" href="#roles">◇ <span>Rôles & accès</span></a>
            <a class="admin-nav-link" href="#data">▤ <span>Données & contenus</span></a>
            <a class="admin-nav-link" href="#activity">◷ <span>Activité récente</span></a>
            <a class="admin-nav-link" href="#settings">⚙ <span>Paramètres</span></a>
            <div class="admin-sidebar-note"><span class="admin-status-dot"></span><div><strong>Plateforme en ligne</strong><small>LocMaison · Administration</small></div></div>
        </nav>

        <div class="admin-main">
            <section id="overview" class="admin-section">
                <div class="admin-section-heading"><div><p class="eyebrow">EN UN COUP D’ŒIL</p><h2>Vue d’ensemble</h2></div><span class="admin-period">6 derniers mois</span></div>
                <div class="admin-stats-grid">
                    <article class="admin-stat-card"><span class="admin-stat-icon green">♙</span><div><span>Utilisateurs au total</span><strong>{{ number_format($usersCount, 0, ',', ' ') }}</strong><small>Comptes enregistrés</small></div></article>
                    <article class="admin-stat-card"><span class="admin-stat-icon mint">✓</span><div><span>Comptes actifs</span><strong>{{ number_format($activeUsersCount, 0, ',', ' ') }}</strong><small>Accès autorisé</small></div></article>
                    <article class="admin-stat-card"><span class="admin-stat-icon amber">Ⅱ</span><div><span>Comptes inactifs</span><strong>{{ number_format($inactiveUsersCount, 0, ',', ' ') }}</strong><small>Suspendus ou en attente</small></div></article>
                    <article class="admin-stat-card"><span class="admin-stat-icon blue">⌂</span><div><span>Annonces publiées</span><strong>{{ number_format($listingsCount, 0, ',', ' ') }}</strong><small>{{ $pendingListings->count() }} à modérer</small></div></article>
                </div>

                <div class="admin-overview-grid">
                    <article class="panel admin-chart-panel">
                        <div class="admin-card-heading"><div><h3>Évolution des inscriptions</h3><p>Comptes créés par mois</p></div><span class="admin-chart-key"><i></i> Nouveaux utilisateurs</span></div>
                        <div class="admin-chart" role="img" aria-label="Inscriptions mensuelles des six derniers mois">
                            @php($maxRegistrations = max(1, $registrationMonths->max('count')))
                            @foreach($registrationMonths as $month)
                                <div class="admin-chart-column"><strong>{{ $month['count'] }}</strong><div class="admin-chart-track"><span style="height: {{ max(5, (int) round(($month['count'] / $maxRegistrations) * 100)) }}%"></span></div><small>{{ $month['label'] }}</small></div>
                            @endforeach
                        </div>
                    </article>
                    <article id="activity" class="panel admin-recent-panel">
                        <div class="admin-card-heading"><div><h3>Comptes récents</h3><p>Dernières inscriptions</p></div><a href="#users">Voir la liste →</a></div>
                        <div class="admin-recent-list">
                            @forelse($recentUsers as $recentUser)
                                <div class="admin-recent-row"><span class="admin-avatar">{{ mb_strtoupper(mb_substr($recentUser->name, 0, 1)) }}</span><div><strong>{{ $recentUser->name }}</strong><small>{{ $recentUser->email }}</small></div><time>{{ $recentUser->created_at?->format('d/m') }}</time></div>
                            @empty
                                <p class="muted">Aucun compte enregistré.</p>
                            @endforelse
                        </div>
                    </article>
                </div>
            </section>

            <section id="users" class="panel admin-panel admin-section">
                <div class="admin-section-heading"><div><p class="eyebrow">COMPTES ET ACCÈS</p><h2>Gestion des utilisateurs</h2></div><span class="admin-count-pill">{{ $usersCount }} comptes</span></div>
                <form class="admin-user-filters" method="get" action="{{ route('dashboard') }}#users"><label class="admin-search-field"><span>Recherche</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Nom ou adresse e-mail"></label><label><span>Rôle</span><select name="role"><option value="">Tous les rôles</option><option value="admin" @selected(request('role') === 'admin')>Administrateur</option><option value="landlord" @selected(request('role') === 'landlord')>Bailleur</option><option value="agency" @selected(request('role') === 'agency')>Agence</option><option value="tenant" @selected(request('role') === 'tenant')>Locataire</option></select></label><label><span>Statut</span><select name="status"><option value="">Tous les statuts</option><option value="active" @selected(request('status') === 'active')>Actif</option><option value="suspended" @selected(request('status') === 'suspended')>Inactif</option></select></label><button class="button button-small">Filtrer</button>@if(request()->hasAny(['search', 'role', 'status']))<a class="admin-reset-filter" href="{{ route('dashboard') }}#users">Réinitialiser</a>@endif</form>
                <div class="table-wrap"><table class="data-table admin-table"><thead><tr><th>Utilisateur</th><th>Rôle actuel</th><th>Statut</th><th>Inscription</th><th>Action</th></tr></thead><tbody>
                    @forelse($users as $managedUser)
                        <tr><td><strong>{{ $managedUser->name }}</strong><small class="admin-table-subtext">{{ $managedUser->email }}</small></td><td><span class="admin-role-chip">{{ ucfirst($managedUser->role) }}</span></td><td><span class="admin-user-status {{ $managedUser->status === 'active' ? 'is-active' : 'is-inactive' }}">{{ $managedUser->status === 'active' ? 'Actif' : 'Inactif' }}</span></td><td>{{ $managedUser->created_at?->format('d/m/Y') }}</td><td>@if(!$managedUser->isAdmin())<form method="post" action="{{ route('admin.users.update', $managedUser) }}">@csrf @method('PATCH')<button class="admin-action-button" name="status" value="{{ $managedUser->status === 'active' ? 'suspended' : 'active' }}">{{ $managedUser->status === 'active' ? 'Désactiver' : 'Réactiver' }}</button></form>@else<span class="muted">Protégé</span>@endif</td></tr>
                    @empty
                        <tr><td colspan="5" class="admin-empty-cell">Aucun utilisateur.</td></tr>
                    @endforelse
                </tbody></table></div>
                <div class="admin-pagination">{{ $users->links() }}</div>
                <div class="admin-delete-area">@include('dashboard.admin-users-delete')</div>
            </section>

            <section id="roles" class="admin-section admin-info-grid">
                <article class="panel admin-info-card"><span class="admin-info-icon">◇</span><div><p class="eyebrow">RÔLES & PERMISSIONS</p><h2>Accès par profil</h2><p>Les accès sont actuellement contrôlés par le rôle du compte : administrateur, bailleur, agence ou locataire. La gestion de permissions détaillées par fonctionnalité n’est pas configurée.</p><div class="admin-role-list"><span>Administrateur</span><span>Bailleur</span><span>Agence</span><span>Locataire</span></div></div></article>
                <article id="settings" class="panel admin-info-card"><span class="admin-info-icon">⚙</span><div><p class="eyebrow">CONFIGURATION</p><h2>Paramètres généraux</h2><p>Le nom et l’identité visuelle sont définis dans l’application. La configuration du fuseau horaire et de la langue suit les paramètres Laravel. Les réglages administrables et notifications ne sont pas encore disponibles.</p><a class="text-link" href="{{ route('about') }}">Consulter le site →</a></div></article>
            </section>

            <section id="data" class="admin-section">
                <div class="admin-section-heading"><div><p class="eyebrow">CONTENU DE LA PLATEFORME</p><h2>Données & modération</h2></div></div>
                <div class="admin-data-summary"><span>{{ $pendingListings->count() }} annonces en attente</span><span>{{ $pendingAgencies->count() }} agences à valider</span><span>{{ $pendingReviews->count() }} avis à modérer</span><span>{{ $bookingsCount }} réservations</span></div>
                <section class="panel table-wrap admin-panel"><h3>Annonces à modérer <span class="admin-count-pill">{{ $pendingListings->count() }}</span></h3><table class="data-table"><thead><tr><th>Annonce</th><th>Propriétaire</th><th>Ville</th><th>Décision</th></tr></thead><tbody>
                    @forelse($pendingListings as $listing)<tr><td><a class="text-link" href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a></td><td>{{ $listing->agency?->name ?? $listing->owner->name }}</td><td>{{ $listing->city }}</td><td><form class="inline-form" method="post" action="{{ route('admin.listings.update', $listing) }}">@csrf @method('PATCH')<select name="status"><option value="approved">Approuver</option><option value="rejected">Refuser</option><option value="suspended">Suspendre</option></select><input name="rejection_reason" placeholder="Motif si refus"><button class="button button-small">Valider</button></form></td></tr>@empty<tr><td colspan="4">Aucune annonce en attente.</td></tr>@endforelse
                </tbody></table></section>
                <section class="panel table-wrap admin-panel"><h3>Agences à valider <span class="admin-count-pill">{{ $pendingAgencies->count() }}</span></h3><table class="data-table"><thead><tr><th>Agence</th><th>Compte</th><th>Statut</th></tr></thead><tbody>@forelse($pendingAgencies as $agency)<tr><td>{{ $agency->name }}</td><td>{{ $agency->user->email }}</td><td><form class="inline-form" method="post" action="{{ route('admin.agencies.update', $agency) }}">@csrf @method('PATCH')<select name="status"><option value="approved">Approuver</option><option value="rejected">Refuser</option><option value="suspended">Suspendre</option></select><button class="button button-small">Enregistrer</button></form></td></tr>@empty<tr><td colspan="3">Aucune agence à valider.</td></tr>@endforelse</tbody></table></section>
                <section class="panel admin-panel"><h3>Avis à modérer <span class="admin-count-pill">{{ $pendingReviews->count() }}</span></h3>@forelse($pendingReviews as $review)<div class="review-item"><strong>{{ $review->listing->title }} · {{ $review->author->name }} · {{ $review->rating }}/5</strong><p>{{ $review->body }}</p><form class="inline-form" method="post" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')<button class="button button-small" name="status" value="approved">Publier</button><button class="button button-small" name="status" value="hidden">Masquer</button><button class="button button-small" name="status" value="rejected">Supprimer</button></form></div>@empty<p class="muted">Aucun avis en attente.</p>@endforelse</section>
                @include('dashboard.admin-content')
                <section class="panel admin-settings-note"><h3>Journaux, exports et sauvegardes</h3><p class="muted">Les historiques de connexion, les journaux des actions administratives, l’export et les sauvegardes ne sont pas encore gérés par l’application.</p></section>
            </section>
        </div>
    </div>
</section>
@endsection
