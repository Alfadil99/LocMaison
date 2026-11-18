@extends('layouts.platform')
@section('title', 'Récupération du mot de passe — LocMaison')
@section('content')<section class="auth-wrap"><form class="auth-card" method="post" action="{{ route('password.email') }}">@csrf<p class="eyebrow">RÉCUPÉRATION</p><h1>Mot de passe oublié ?</h1><p>Nous vous enverrons un lien de réinitialisation par e-mail.</p><div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" required autocomplete="email"></div><button class="button">Envoyer le lien</button></form></section>@endsection
