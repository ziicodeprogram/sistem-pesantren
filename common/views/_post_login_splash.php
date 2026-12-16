<?php
use yii\helpers\Html;

/**
 * One-Time Post-Login Smooth Welcome Loading & Curtain Unveil Animation
 * Triggers ONLY once immediately after a successful login across all roles & portals.
 */
if (!Yii::$app->has('session') || !Yii::$app->session->has('_post_login_splash')) {
    return;
}

$splash = Yii::$app->session->remove('_post_login_splash');
if (empty($splash)) {
    return;
}

$splashData = is_array($splash) ? $splash : [];
$username = (string)($splashData['username'] ?? (Yii::$app->user->identity->username ?? 'Pengguna'));
$roleLabel = (string)($splashData['role_label'] ?? 'Pengguna Sistem');
$brandInfo = \common\models\User::getPesantrenBrand();
$brandTitle = (string)($splashData['brand_title'] ?? ($brandInfo['full'] ?? 'Pondok Pesantren Darul Hikmah Kyai Abdan'));
$logoUrl = $splashData['logo_url'] ?? \common\models\User::getPesantrenLogoUrl();
?>
<style>
#post-login-splash {
    position: fixed;
    inset: 0;
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    opacity: 1;
    transition:
        display,
        opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1);
    /* Separate declaration so browsers without allow-discrete don't drop the whole transition */
    transition-behavior: allow-discrete;
}

#post-login-splash:where([hidden], [data-closing]) {
    opacity: 0;
    pointer-events: none;
}

#post-login-splash[hidden] {
    display: none;
}

/* Split Silk Curtains (Top & Bottom) */
.pls-curtain {
    position: absolute;
    left: 0;
    right: 0;
    height: 50.5%;
    z-index: 1;
    background: linear-gradient(135deg, #011b0e 0%, #03331c 48%, #065430 100%);
    transition: transform 1.2s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.75s ease;
}

.pls-curtain-top {
    top: 0;
    border-bottom: 1px solid rgba(251, 191, 36, 0.22);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.35);
}

.pls-curtain-bottom {
    bottom: 0;
    background: linear-gradient(315deg, #011b0e 0%, #03331c 48%, #065430 100%);
    border-top: 1px solid rgba(251, 191, 36, 0.22);
    box-shadow: 0 -12px 40px rgba(0, 0, 0, 0.35);
}

/* Ambient radial glow behind center stage */
.pls-ambient-glow {
    position: absolute;
    width: min(540px, 90vw);
    height: min(540px, 90vw);
    border-radius: 50%;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.22) 0%, rgba(245, 158, 11, 0.08) 45%, transparent 72%);
    z-index: 2;
    pointer-events: none;
    transition: opacity 0.45s ease;
}

/* Center Welcome Card */
.pls-stage {
    position: relative;
    z-index: 3;
    width: min(410px, 90vw);
    padding: 34px 28px 30px;
    border-radius: 26px;
    background: rgba(2, 44, 25, 0.72);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1px solid rgba(255, 255, 255, 0.14);
    box-shadow: 0 28px 70px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.12);
    text-align: center;
    color: #ffffff;
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    opacity: 1;
    transform: translate3d(0, 0, 0) scale(1);
    transition: opacity 0.42s cubic-bezier(0.22, 1, 0.36, 1), transform 0.42s cubic-bezier(0.22, 1, 0.36, 1);
}

@starting-style {
    .pls-stage {
        opacity: 0;
        transform: translate3d(0, 16px, 0) scale(0.96);
    }
}

/* Crest + Halo Ring */
.pls-crest-wrap {
    position: relative;
    width: 82px;
    height: 82px;
    margin: 0 auto 18px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.pls-crest-ring {
    position: absolute;
    inset: -6px;
    border-radius: 26px;
    border: 2px solid transparent;
    border-top-color: #fbbf24;
    border-right-color: #34d399;
    border-bottom-color: rgba(251, 191, 36, 0.2);
}

.pls-crest-box {
    width: 78px;
    height: 78px;
    border-radius: 22px;
    background: rgba(255, 255, 255, 0.09);
    border: 1.5px solid rgba(251, 191, 36, 0.55);
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35), 0 0 26px rgba(16, 185, 129, 0.28);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px;
    overflow: hidden;
}

.pls-crest-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    border-radius: 12px;
}

.pls-crest-box i {
    font-size: 2rem;
    color: #fbbf24;
}

.pls-verified-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 9999px;
    background: rgba(16, 185, 129, 0.18);
    border: 1px solid rgba(52, 211, 153, 0.45);
    color: #a7f3d0;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.pls-greeting {
    font-size: 1.32rem;
    font-weight: 800;
    color: #ffffff;
    letter-spacing: -0.02em;
    line-height: 1.25;
    margin: 0 0 6px;
}

.pls-role-badge {
    display: inline-block;
    font-size: 0.78rem;
    font-weight: 700;
    color: #fde047;
    background: rgba(245, 158, 11, 0.16);
    border: 1px solid rgba(251, 191, 36, 0.35);
    padding: 3px 12px;
    border-radius: 9999px;
    margin-bottom: 6px;
}

.pls-brand-name {
    font-size: 0.76rem;
    color: rgba(226, 232, 240, 0.72);
    font-weight: 500;
    margin-bottom: 22px;
}

/* Progress Track (Compositor-only scaleX) */
.pls-progress-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    font-size: 0.76rem;
    color: rgba(226, 232, 240, 0.85);
    margin-bottom: 8px;
}

.pls-status-text {
    text-align: start;
    font-weight: 500;
    transition: opacity 0.22s ease;
}

.pls-percent {
    font-weight: 800;
    color: #fbbf24;
    font-variant-numeric: tabular-nums;
    min-width: 36px;
    text-align: end;
}

.pls-progress-track {
    width: 100%;
    height: 5px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.14);
    overflow: hidden;
}

.pls-progress-fill {
    display: block;
    width: 100%;
    height: 100%;
    border-radius: inherit;
    background: linear-gradient(90deg, #10b981 0%, #34d399 45%, #fbbf24 100%);
    box-shadow: 0 0 14px rgba(251, 191, 36, 0.65);
    transform-origin: 0 50%;
    transform: scaleX(0);
    will-change: transform;
}

/* Opening Curtain State */
#post-login-splash.is-opening .pls-stage {
    opacity: 0;
    transform: translate3d(0, -14px, 0) scale(0.95);
}

#post-login-splash.is-opening .pls-ambient-glow {
    opacity: 0;
}

@media (prefers-reduced-motion: no-preference) {
    .pls-crest-ring {
        animation: plsRingSpin 1.25s linear infinite;
    }
    @keyframes plsRingSpin {
        to { transform: rotate(360deg); }
    }

    #post-login-splash.is-opening .pls-curtain-top {
        transform: translate3d(0, -104%, 0);
    }
    #post-login-splash.is-opening .pls-curtain-bottom {
        transform: translate3d(0, 104%, 0);
    }

    /* Smooth underlying page settle using `backwards` so NO stacking context remains afterwards */
    body.post-login-unveil .app-wrapper,
    body.post-login-unveil main {
        animation: plsPageReveal 1.1s cubic-bezier(0.16, 1, 0.3, 1) backwards;
    }
    @keyframes plsPageReveal {
        from { opacity: 0.35; transform: scale(0.985); }
        to { opacity: 1; transform: scale(1); }
    }
}

@media (prefers-reduced-motion: reduce) {
    .pls-stage {
        transform: none;
    }
    @starting-style {
        .pls-stage {
            opacity: 0;
            transform: none;
        }
    }
    #post-login-splash.is-opening .pls-stage {
        opacity: 0;
        transform: none;
    }
    #post-login-splash.is-opening .pls-curtain {
        opacity: 0;
    }
    body.post-login-unveil .app-wrapper,
    body.post-login-unveil main {
        animation: plsGentleReveal 0.75s ease-out backwards;
    }
    @keyframes plsGentleReveal {
        from { opacity: 0.3; }
        to { opacity: 1; }
    }
}
</style>

<div id="post-login-splash" role="status" aria-live="polite" aria-label="Menyiapkan halaman setelah login">
    <div class="pls-curtain pls-curtain-top" aria-hidden="true"></div>
    <div class="pls-curtain pls-curtain-bottom" aria-hidden="true"></div>
    <div class="pls-ambient-glow" aria-hidden="true"></div>

    <div class="pls-stage">
        <div class="pls-crest-wrap">
            <span class="pls-crest-ring" aria-hidden="true"></span>
            <div class="pls-crest-box">
                <?php if (!empty($logoUrl)): ?>
                    <img src="<?= Html::encode($logoUrl) ?>" alt="">
                <?php else: ?>
                    <i class="fas fa-mosque" aria-hidden="true"></i>
                <?php endif; ?>
            </div>
        </div>

        <div class="pls-verified-pill">
            <i class="fas fa-check-circle" aria-hidden="true"></i>
            <span>Login Berhasil</span>
        </div>

        <h2 class="pls-greeting">Assalamu'alaikum, <?= Html::encode($username) ?></h2>
        <div class="pls-role-badge"><?= Html::encode($roleLabel) ?></div>
        <div class="pls-brand-name"><?= Html::encode($brandTitle) ?></div>

        <div class="pls-progress-head">
            <span class="pls-status-text" id="plsStatusText">Memverifikasi sesi &amp; hak akses...</span>
            <span class="pls-percent" id="plsPercent">0%</span>
        </div>
        <div class="pls-progress-track">
            <span class="pls-progress-fill" id="plsProgressFill"></span>
        </div>
    </div>
</div>
<noscript><style>#post-login-splash{display:none!important;}</style></noscript>

<script>
(function () {
    'use strict';
    const splash = document.getElementById('post-login-splash');
    if (!splash) return;

    const fillEl = document.getElementById('plsProgressFill');
    const pctEl = document.getElementById('plsPercent');
    const statusEl = document.getElementById('plsStatusText');
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Probe real discrete display transition support (handles Firefox 129+ bug 1882408)
    function canTransitionDisplay() {
        if (!window.CSS || !CSS.supports || !CSS.supports('transition-behavior', 'allow-discrete') || !document.body) {
            return false;
        }
        const probe = document.createElement('div');
        probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
        document.body.appendChild(probe);
        getComputedStyle(probe).display;
        probe.style.display = 'none';
        const supported = getComputedStyle(probe).display === 'block';
        probe.remove();
        return supported;
    }

    const loadDuration = prefersReduced ? 1800 : 2500; // Smooth & sedikit lebih lama (~2.5s loading + ~1.2s unveil)
    const startTime = performance.now();
    let currentStep = 0;

    function updateProgress(now) {
        const elapsed = now - startTime;
        const t = Math.min(1, elapsed / loadDuration);
        // Smooth ease-in-out cubic curve
        const eased = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        const pct = Math.round(eased * 100);

        if (fillEl) fillEl.style.transform = 'scaleX(' + eased.toFixed(4) + ')';
        if (pctEl) pctEl.textContent = pct + '%';

        if (pct >= 82 && currentStep < 2) {
            currentStep = 2;
            if (statusEl) statusEl.textContent = 'Berhasil! Membuka halaman...';
        } else if (pct >= 40 && currentStep < 1) {
            currentStep = 1;
            if (statusEl) statusEl.textContent = 'Menyiapkan ruang kerja & data...';
        }

        if (t < 1) {
            requestAnimationFrame(updateProgress);
        } else {
            // Brief 320ms pause at 100% before smoothly parting the curtains
            setTimeout(openCurtains, 320);
        }
    }

    async function openCurtains() {
        splash.classList.add('is-opening');
        document.body.classList.add('post-login-unveil');

        // Wait for curtain split animation before hiding & removing the splash
        await new Promise(function (resolve) {
            setTimeout(resolve, prefersReduced ? 650 : 1050);
        });

        if (canTransitionDisplay()) {
            splash.hidden = true;
        } else {
            splash.setAttribute('data-closing', '');
        }

        const anims = typeof splash.getAnimations === 'function' ? splash.getAnimations() : [];
        if (anims.length > 0) {
            await Promise.race([
                Promise.allSettled(anims.map(function (a) { return a.finished; })),
                new Promise(function (r) { setTimeout(r, 900); })
            ]);
        }

        splash.remove();
    }

    requestAnimationFrame(updateProgress);
})();
</script>
