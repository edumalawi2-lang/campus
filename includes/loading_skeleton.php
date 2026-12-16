<?php
declare(strict_types=1);

function stream_public_loading_skeleton(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
        || headers_sent()
        || defined('STREAMED_SITE_SKELETON')) {
        return;
    }

    define('STREAMED_SITE_SKELETON', true);
    header('Content-Type: text/html; charset=UTF-8');
    echo <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Campus Buzz Media</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body.home-page { min-height: 100vh; margin: 0; background: #f7f8fa; }
        #site-loading-skeleton { position: fixed; z-index: 9999; inset: 0; overflow: auto; color: #182332; background: #fff; }
        .loading-skeleton-inner { width: min(1120px, calc(100% - 48px)); margin: 0 auto; }
        .loading-skeleton-topbar { height: 45px; background: #142031; }
        .loading-skeleton-topbar .loading-skeleton-inner { height: 100%; display: flex; align-items: center; justify-content: space-between; }
        .loading-skeleton-masthead { height: 112px; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
        .loading-skeleton-brand { display: flex; align-items: center; gap: 15px; }
        .loading-skeleton-mark { width: 70px; height: 70px; border-radius: 8px; }
        .loading-skeleton-brand-copy { display: grid; gap: 10px; }
        .loading-skeleton-nav { height: 54px; display: flex; align-items: center; gap: 28px; border-top: 1px solid #e6e9ed; border-bottom: 1px solid #e6e9ed; }
        .loading-skeleton-hero { min-height: 360px; display: grid; grid-template-columns: 1.4fr .8fr; gap: 30px; padding: 38px 0; }
        .loading-skeleton-feature { display: grid; align-content: center; gap: 20px; padding: 38px; background: #f3f5f7; }
        .loading-skeleton-aside { display: grid; align-content: center; gap: 14px; padding: 30px; border: 1px solid #e6e9ed; }
        .loading-skeleton-stories { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; padding: 28px 0; }
        .loading-skeleton-card { min-height: 135px; display: grid; align-content: center; gap: 15px; padding: 22px; border: 1px solid #e6e9ed; }
        .loading-skeleton-bar, .loading-skeleton-mark, .loading-skeleton-card, .loading-skeleton-feature, .loading-skeleton-aside { position: relative; overflow: hidden; }
        .loading-skeleton-bar, .loading-skeleton-mark { background: #e8ebef; }
        .loading-skeleton-bar { height: 12px; border-radius: 3px; }
        .loading-skeleton-bar-short { width: 34%; }
        .loading-skeleton-bar-medium { width: 58%; }
        .loading-skeleton-bar-long { width: 82%; }
        .loading-skeleton-bar-title { height: 30px; width: 76%; }
        .loading-skeleton-bar::after, .loading-skeleton-mark::after, .loading-skeleton-card::after, .loading-skeleton-feature::after, .loading-skeleton-aside::after { position: absolute; inset: 0; background: linear-gradient(100deg, transparent 20%, rgba(255,255,255,.72) 48%, transparent 76%); content: ""; transform: translateX(-100%); animation: loading-skeleton-shimmer 1.5s infinite; }
        @keyframes loading-skeleton-shimmer { to { transform: translateX(100%); } }
        .loading-skeleton-label { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        @media (prefers-reduced-motion: reduce) { .loading-skeleton-bar::after, .loading-skeleton-mark::after, .loading-skeleton-card::after, .loading-skeleton-feature::after, .loading-skeleton-aside::after { animation: none; } }
        @media (max-width: 700px) {
            .loading-skeleton-inner { width: calc(100% - 32px); }
            .loading-skeleton-masthead { height: 85px; }
            .loading-skeleton-mark { width: 50px; height: 50px; }
            .loading-skeleton-nav { gap: 14px; }
            .loading-skeleton-hero { min-height: 0; grid-template-columns: 1fr; padding: 20px 0; }
            .loading-skeleton-feature { min-height: 250px; padding: 24px; }
            .loading-skeleton-aside { display: none; }
            .loading-skeleton-stories { grid-template-columns: 1fr; padding: 12px 0; }
            .loading-skeleton-card { min-height: 85px; }
        }
    </style>
</head>
<body class="home-page">
    <div id="site-loading-skeleton" role="status" aria-live="polite">
        <span class="loading-skeleton-label">Loading Campus Buzz Media</span>
        <div class="loading-skeleton-topbar"><div class="loading-skeleton-inner"><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span><span class="loading-skeleton-bar loading-skeleton-bar-short"></span></div></div>
        <div class="loading-skeleton-inner">
            <div class="loading-skeleton-masthead">
                <div class="loading-skeleton-brand"><span class="loading-skeleton-mark"></span><span class="loading-skeleton-brand-copy"><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span><span class="loading-skeleton-bar loading-skeleton-bar-short"></span></span></div>
                <span class="loading-skeleton-mark"></span>
            </div>
            <div class="loading-skeleton-nav"><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-short"></span></div>
            <div class="loading-skeleton-hero">
                <div class="loading-skeleton-feature"><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-title"></span><span class="loading-skeleton-bar loading-skeleton-bar-long"></span><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span></div>
                <div class="loading-skeleton-aside"><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span><span class="loading-skeleton-bar loading-skeleton-bar-long"></span><span class="loading-skeleton-bar loading-skeleton-bar-long"></span><span class="loading-skeleton-bar loading-skeleton-bar-short"></span></div>
            </div>
            <div class="loading-skeleton-stories">
                <div class="loading-skeleton-card"><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-long"></span><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span></div>
                <div class="loading-skeleton-card"><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-long"></span><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span></div>
                <div class="loading-skeleton-card"><span class="loading-skeleton-bar loading-skeleton-bar-short"></span><span class="loading-skeleton-bar loading-skeleton-bar-long"></span><span class="loading-skeleton-bar loading-skeleton-bar-medium"></span></div>
            </div>
        </div>
    </div>
HTML;

    if (ob_get_level() > 0) {
        ob_flush();
    }
    flush();
}
