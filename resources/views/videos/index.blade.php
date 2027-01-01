@extends('layouts.app')

@php
    $page = (int) request('page', 1);
    $pageSuffix = ($page > 1) ? " - Page {$page}" : "";

    $seoTitle = 'UncensoredHentaiHD — Free HD Anime & Hentai Streaming Hub' . $pageSuffix;
    $seoDesc = 'Discover UncensoredHentaiHD: stream uncensored 1080p HD hentai, gangbang, cartoon parodies, and 3D SFM animations with instant playback and zero buffering.' . ($pageSuffix ? " (Browse page {$page})" : "");
    $seoCanonical = route('home');

    if ($currentCategory && isset($categories[$currentCategory])) {
        $catName = $categories[$currentCategory]['name'];
        $seoTitle = "{$catName} Videos — Free HD {$catName} Stream{$pageSuffix} | UncensoredHentaiHD";
        $seoDesc = "Watch curated {$catName} full-length episodes and anime in crisp 1080p HD on UncensoredHentaiHD. Fast direct playback, zero lag, mobile-ready." . ($pageSuffix ? " (Browse page {$page})" : "");
        $seoCanonical = route('videos.category', $currentCategory) . ($page > 1 ? '?page=' . $page : '');
    } elseif (request('q')) {
        $q = e(request('q'));
        $seoTitle = "{$q} Videos — HD Streaming Search{$pageSuffix} | UncensoredHentaiHD";
        $seoDesc = "Explore {$q} anime and hentai videos streaming free in HD on UncensoredHentaiHD with ultra-fast direct playback." . ($pageSuffix ? " (Browse page {$page})" : "");
        $seoCanonical = route('home', array_filter(['q' => request('q'), 'page' => ($page > 1 ? $page : null)]));
    }
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDesc)
@section('meta_keywords', 'uncensoredhentaihd, uncensored hentai, watch uncensored hentai, free uncensored hentai, uncensored hentai online, 1080p uncensored hentai, uncensored hentai streaming, watch hentai, free hentai, hentai online, hentai streaming, best hentai sites, watch hentai online free, gangbang hentai, cartoon hentai, 3d hentai, full hentai episodes, english sub hentai, english dub hentai, hentai tube, hd anime, hentai videos, hanime tv, hentai haven, rule34 video, 1080p hentai, 4k hentai, sfm hentai, milf hentai, isekai hentai, harem hentai, time stop hentai, hypnosis hentai, pov hentai, ecchi uncensored, manhwa hentai, webtoon hentai')
@section('canonical_url', $seoCanonical)

@push('schema')
    @include('videos.partials.schema')
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Hero & Search Bar Section --}}
    @include('videos.partials.hero-search')

    {{-- Category Filter Navigation Bar --}}
    @include('videos.partials.category-bar')

    {{-- Video Grid, In-Feed Ads, and Pagination --}}
    @include('videos.partials.video-grid')

    {{-- Comprehensive SEO Content Hub & FAQ Section --}}
    @include('videos.partials.seo-hub')

</div>
@endsection
