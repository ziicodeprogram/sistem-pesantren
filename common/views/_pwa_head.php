<?php
/**
 * Shared PWA Head Meta Tags, Icons, Manifest Link & Standalone Safe-Area Styles
 * @var string $appTitle Short app title for iOS/Windows home screen
 */
use yii\helpers\Html;

$webBase = rtrim((string)Yii::getAlias('@web'), '/');
$title = $appTitle ?? 'Darul Hikmah';
?>
    <!-- Progressive Web App (PWA) Manifest & Icons (Windows, Android, iOS) -->
    <link rel="manifest" href="<?= Html::encode($webBase . '/manifest.webmanifest?v=4') ?>">
    <meta name="theme-color" content="#042f1a">
    <meta name="application-name" content="<?= Html::encode($title) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= Html::encode($title) ?>">
    <meta name="msapplication-TileColor" content="#042f1a">
    <meta name="msapplication-TileImage" content="<?= Html::encode($webBase . '/icons/icon-144.png?v=3') ?>">
    <link rel="shortcut icon" href="<?= Html::encode($webBase . '/favicon.ico?v=3') ?>">
    <link rel="icon" type="image/x-icon" href="<?= Html::encode($webBase . '/favicon.ico?v=3') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= Html::encode($webBase . '/icons/apple-touch-icon.png?v=3') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= Html::encode($webBase . '/icons/favicon-32.png?v=3') ?>">
    <link rel="icon" type="image/png" sizes="48x48" href="<?= Html::encode($webBase . '/icons/icon-48.png?v=3') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= Html::encode($webBase . '/icons/icon-192.png?v=3') ?>">
    <link rel="icon" type="image/png" sizes="256x256" href="<?= Html::encode($webBase . '/icons/icon-256.png?v=3') ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= Html::encode($webBase . '/icons/icon-512.png?v=3') ?>">
    <style>
        [data-pwa-install-btn][hidden] {
            display: none !important;
        }
        [data-pwa-install-btn][aria-disabled="true"] {
            opacity: 0.65;
            cursor: progress;
        }
        .btn-pwa-install {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.82rem;
            padding: 0 14px;
            height: 38px;
            line-height: 1;
            white-space: nowrap;
            border: 1.5px solid rgba(245, 158, 11, 0.75);
            background: linear-gradient(135deg, #042f1a 0%, #065f46 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(4, 47, 26, 0.22);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            cursor: pointer;
        }
        .btn-pwa-install:hover,
        .btn-pwa-install:focus-visible {
            color: #ffffff;
            filter: brightness(1.08);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(4, 47, 26, 0.32);
        }
        .btn-pwa-install i {
            color: #fbbf24;
        }
        @media (display-mode: standalone) {
            body {
                padding-top: env(safe-area-inset-top, 0px);
                padding-bottom: env(safe-area-inset-bottom, 0px);
            }
        }
    </style>
