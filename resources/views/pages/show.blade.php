@extends('layouts.platform')
@section('title', $page->title.' — LocMaison')
@section('content')<section class="container page-head"><p class="eyebrow">LOCMAISON</p><h1 class="content-title">{{ $page->title }}</h1></section><article class="container panel" style="max-width:850px;margin-bottom:60px;white-space:pre-line">{{ $page->content }}</article>@endsection
