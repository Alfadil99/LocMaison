@extends('layouts.platform')
@section('title', $agency->name.' — Agence partenaire LocMaison')
@section('content')
<section class="container page-head"><a class="text-link" href="{{ route('agencies.index') }}">← Toutes les agences</a><p class="eyebrow" style="margin-top:18px">AGENCE PARTENAIRE</p><h1 class="content-title">{{ $agency->name }}</h1><p>{{ $agency->service_area ?: 'Zone d’activité non précisée' }} @if($agency->phone) · {{ $agency->phone }} @endif</p><p class="muted">{{ $agency->description }}</p></section><section class="container section"><div class="section-heading"><div><p class="eyebrow">SON PORTEFEUILLE</p><h2>Logements proposés</h2></div></div><div class="listing-grid">@forelse($agency->listings as $listing)@include('partials.listing-card',['listing'=>$listing])@empty<p class="muted">Cette agence n’a pas encore d’annonce publiée.</p>@endforelse</div></section>
@endsection
