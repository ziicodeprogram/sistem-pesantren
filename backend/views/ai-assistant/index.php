<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'AI Asisten Administrasi Pesantren';
$this->params['breadcrumbs'][] = ['label' => 'Sistem Administrasi', 'url' => ['/site/index']];
$this->params['breadcrumbs'][] = $this->title;

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;

$adminName = $user ? $user->username : 'Pengguna';
$roleLabel = $aiContext['role_label'] ?? 'Administrator';
$unitScope = $aiContext['unit_name'] ?? 'Seluruh Unit';
$isBendahara = !empty($aiContext['is_bendahara']);
$isSuperAdmin = !empty($aiContext['is_super_admin']);
$isPengasuh = ($user && method_exists($user, 'isPengasuh') && $user->isPengasuh());
$canWriteOp = !empty($aiContext['can_write_operational']);
$sapaanUser = $isPengasuh ? 'Pengasuh' : ($isBendahara ? 'Bendahara ' . $adminName : 'Ustadz ' . $adminName);

if ($user && !empty($user->foto)) {
    $avatarUrl = Yii::getAlias('@web/uploads/profile/') . $user->foto;
} else {
    $bgHex = $isBendahara ? '0284c7' : '047857';
    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($adminName) . '&background=' . $bgHex . '&color=fff&bold=true';
}

$botAvatarUrl = 'https://ui-avatars.com/api/?name=AI&background=0f766e&color=fff&bold=true';
$pendingMap = [];
if (!empty($pendingProposals) && is_array($pendingProposals)) {
    foreach ($pendingProposals as $pp) {
        $pendingMap[$pp['token']] = $pp;
    }
}
?>

<!-- CDN Marked.js + DOMPurify untuk Rendering Markdown Aman & Highlight.js untuk Code/Surat -->
<script src="https://cdn.jsdelivr.net/npm/marked@11.1.1/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.2.4/dist/purify.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>

<style>
/* ========================================================
   STYLES: AI ASISTEN SIAKAD PESANTREN (EMERALD LUXURY)
   ======================================================== */
:root {
    --ai-primary: #047857;
    --ai-primary-dark: #064e3b;
    --ai-primary-light: #10b981;
    --ai-accent: #f59e0b;
    --ai-bg-soft: #f8fafc;
    --ai-border: #e2e8f0;
    --ai-user-bubble: #064e3b;
    --ai-bot-bubble: #ffffff;
}

.ai-container-shell {
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    animation: fadeInPage 0.3s ease-out;
}

@keyframes fadeInPage {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Card Outer */
.ai-main-card {
    border: none;
    border-radius: 20px;
    background: #ffffff;
    box-shadow: 0 10px 30px -5px rgba(6, 78, 59, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
    overflow: hidden;
    height: calc(100dvh - 185px);
    min-height: 540px;
}

/* Sidebar Tooling */
.ai-tools-col {
    background: #f8fafc;
    border-right: 1px solid var(--ai-border);
    display: flex;
    flex-direction: column;
    height: 100%;
}

.ai-tools-header {
    padding: 18px 20px;
    border-bottom: 1px solid var(--ai-border);
    background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
    color: #ffffff;
}

.ai-pulse-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #10b981;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulseDot 2s infinite;
}

@keyframes pulseDot {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.ai-stats-badge {
    background: #ffffff;
    border-radius: 12px;
    padding: 12px;
    margin: 14px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.ai-prompt-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    text-align: left;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid transparent;
    background: #ffffff;
    color: #1e293b;
    font-size: 0.85rem;
    font-weight: 500;
    margin-bottom: 8px;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}

.ai-prompt-btn:hover {
    background: #ecfdf5;
    border-color: #a7f3d0;
    color: #064e3b;
    transform: translateX(3px);
}

.ai-prompt-btn i {
    width: 22px;
    font-size: 1rem;
    color: #047857;
}

/* Chat Main Area */
.ai-chat-stage {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #fdfdfd;
}

.ai-chat-header {
    padding: 14px 22px;
    border-bottom: 1px solid var(--ai-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #ffffff;
}

.ai-messages-scroll {
    flex: 1;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 24px;
    scroll-behavior: smooth;
    background: radial-gradient(circle at 10% 20%, rgba(240, 253, 244, 0.5) 0%, rgba(255, 255, 255, 0.9) 90%);
}

/* Messages */
.ai-msg-row {
    display: flex;
    margin-bottom: 22px;
    gap: 14px;
    animation: slideUpMsg 0.25s ease-out;
}

@keyframes slideUpMsg {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.ai-msg-user {
    justify-content: flex-end;
}

.ai-msg-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.ai-bubble {
    max-width: 82%;
    min-inline-size: 0;
    border-radius: 18px;
    padding: 16px 20px;
    font-size: 0.93rem;
    line-height: 1.6;
    position: relative;
    overflow-wrap: break-word;
}

.ai-bubble-bot {
    background: #ffffff;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 4px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
    padding-top: 38px;
}
.ai-bubble-bot :where(a, code) {
    overflow-wrap: anywhere;
}
.ai-bubble-bot pre {
    overflow-x: auto;
    max-inline-size: 100%;
    border-radius: 10px;
    padding: 12px;
}
.ai-table-wrap {
    overflow-x: auto;
    max-inline-size: 100%;
    margin: 12px 0;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    -webkit-overflow-scrolling: touch;
}
.ai-table-wrap table {
    margin: 0 !important;
    min-width: 420px;
}

.ai-bubble-user {
    background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
    color: #ffffff;
    border-bottom-right-radius: 4px;
    box-shadow: 0 4px 12px rgba(6, 78, 59, 0.2);
}

/* Markdown styling inside bot bubble */
.ai-bubble-bot h1, .ai-bubble-bot h2, .ai-bubble-bot h3 {
    color: #064e3b;
    font-weight: 700;
    margin-top: 14px;
    margin-bottom: 8px;
}
.ai-bubble-bot h2 { font-size: 1.15rem; }
.ai-bubble-bot h3 { font-size: 1.05rem; }
.ai-bubble-bot p { margin-bottom: 10px; }
.ai-bubble-bot p:last-child { margin-bottom: 0; }
.ai-bubble-bot ul, .ai-bubble-bot ol { padding-left: 20px; margin-bottom: 10px; }
.ai-bubble-bot li { margin-bottom: 4px; }
.ai-bubble-bot blockquote {
    border-left: 4px solid #047857;
    background: #f0fdf4;
    padding: 12px 16px;
    margin: 12px 0;
    border-radius: 0 8px 8px 0;
    color: #065f46;
    font-size: 0.9rem;
}
.ai-bubble-bot table {
    width: 100%;
    border-collapse: collapse;
    margin: 14px 0;
    font-size: 0.86rem;
}
.ai-bubble-bot th, .ai-bubble-bot td {
    border: 1px solid #cbd5e1;
    padding: 8px 12px;
    text-align: left;
}
.ai-bubble-bot th {
    background: #f1f5f9;
    font-weight: 600;
    color: #0f172a;
}
.ai-bubble-bot tr:nth-child(even) {
    background: #f8fafc;
}

/* Copy Action */
.ai-copy-btn {
    position: absolute;
    top: 10px;
    right: 12px;
    opacity: 0.7;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 4px 8px;
    font-size: 0.75rem;
    color: #64748b;
    cursor: pointer;
    transition: all 0.2s;
}
.ai-copy-btn:hover {
    opacity: 1;
    background: #047857;
    color: #ffffff;
    border-color: #047857;
}

/* Typing Indicator */
.ai-typing-indicator {
    display: none;
    align-items: center;
    gap: 5px;
    padding: 12px 18px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    border-bottom-left-radius: 4px;
    width: fit-content;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    margin-bottom: 16px;
}
.ai-typing-dot {
    width: 8px;
    height: 8px;
    background: #047857;
    border-radius: 50%;
    animation: typingBounce 1.4s infinite ease-in-out both;
}
.ai-typing-dot:nth-child(1) { animation-delay: -0.32s; }
.ai-typing-dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes typingBounce {
    0%, 80%, 100% { transform: scale(0); opacity: 0.4; }
    40% { transform: scale(1); opacity: 1; }
}

/* Input Area */
.ai-input-dock {
    padding: 16px 22px;
    background: #ffffff;
    border-top: 1px solid var(--ai-border);
}

.ai-chip-suggestions {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 8px;
    scrollbar-width: none;
}
.ai-chip-suggestions::-webkit-scrollbar { display: none; }

.ai-chip {
    white-space: nowrap;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 5px 12px;
    font-size: 0.78rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}
.ai-chip:hover {
    background: #ecfdf5;
    color: #047857;
    border-color: #a7f3d0;
}

.ai-input-wrapper {
    position: relative;
    display: flex;
    align-items: flex-end;
    gap: 10px;
    background: #f8fafc;
    border: 1.5px solid #cbd5e1;
    border-radius: 16px;
    padding: 8px 12px;
    transition: all 0.2s ease;
}

.ai-input-wrapper:focus-within {
    border-color: #047857;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.12);
}

.ai-textarea {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    resize: none;
    max-height: 140px;
    min-height: 40px;
    font-size: 0.95rem;
    line-height: 1.5;
    color: #0f172a;
    padding: 4px 6px;
}

.ai-send-btn {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    flex-shrink: 0;
    box-shadow: 0 4px 8px rgba(6, 78, 59, 0.25);
}

.ai-send-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(6, 78, 59, 0.35);
}

.ai-send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    box-shadow: none;
}

/* Empty Hero */
.ai-hero-empty {
    text-align: center;
    padding: 35px 20px;
    max-width: 680px;
    margin: 0 auto;
}
.ai-hero-icon {
    width: 72px;
    height: 72px;
    border-radius: 24px;
    background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
    color: #ffffff;
    font-size: 2rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 18px;
    box-shadow: 0 10px 20px rgba(6, 78, 59, 0.2);
}

.ai-starter-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px;
    text-align: left;
    cursor: pointer;
    transition: all 0.2s;
    height: 100%;
}
.ai-starter-card:hover {
    border-color: #047857;
    background: #f0fdf4;
    transform: translateY(-3px);
    box-shadow: 0 6px 12px rgba(4, 120, 87, 0.08);
}

/* Tool Transparency Pills */
.ai-tools-used-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px dashed #e2e8f0;
}
.ai-tool-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.7rem;
    font-weight: 700;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    padding: 2px 8px;
    border-radius: 999px;
}

/* Approval Proposal Card */
.ai-proposal-card {
    margin-top: 14px;
    border: 1.5px solid #f59e0b;
    background: #fffbeb;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.12);
}
.ai-proposal-card.is-executed {
    border-color: #10b981;
    background: #ecfdf5;
}
.ai-proposal-card.is-rejected {
    border-color: #cbd5e1;
    background: #f8fafc;
}
.ai-proposal-card.is-failed {
    border-color: #ef4444;
    background: #fef2f2;
}
.ai-proposal-head {
    padding: 10px 14px;
    background: rgba(245, 158, 11, 0.14);
    border-bottom: 1px solid rgba(245, 158, 11, 0.25);
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.ai-proposal-body {
    padding: 12px 14px;
    font-size: 0.84rem;
}
.ai-diff-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    margin-top: 8px;
}
.ai-diff-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 10px 12px;
}
.ai-diff-box.is-after {
    border-color: #6ee7b7;
    background: #f0fdf4;
}
.ai-proposal-actions {
    padding: 10px 14px;
    background: rgba(255, 255, 255, 0.7);
    border-top: 1px solid rgba(226, 232, 240, 0.8);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

/* Native Audit Dialog */
dialog.ai-audit-dialog {
    border: none;
    border-radius: 18px;
    padding: 0;
    width: min(920px, calc(100vw - 1.5rem));
    max-height: calc(100dvh - 2rem);
    box-shadow: 0 24px 54px rgba(2, 44, 25, 0.28);
    overflow: hidden;
    background: #fff;
}
dialog.ai-audit-dialog[open] {
    display: flex;
    flex-direction: column;
}
dialog.ai-audit-dialog:modal {
    overscroll-behavior: contain;
}
dialog.ai-audit-dialog::backdrop {
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(4px);
    overflow: hidden;
    overscroll-behavior: contain;
}

@media (pointer: coarse) {
    .ai-container-shell :where(.ai-send-btn, .ai-chip, .ai-prompt-btn, .js-btn-approve, .js-btn-reject) {
        min-block-size: 44px;
    }
}

@media (max-width: 991.98px) {
    .ai-main-card {
        height: calc(100dvh - 165px);
        min-height: 450px;
        border-radius: 16px;
    }
}

@media (max-width: 767.98px) {
    .ai-container-shell {
        margin-bottom: 0.5rem !important;
    }
    .ai-top-banner {
        padding: 0.75rem 0.9rem !important;
        margin-bottom: 0.65rem !important;
        border-radius: 14px !important;
    }
    .ai-top-banner-icon {
        width: 36px !important;
        height: 36px !important;
        flex-shrink: 0;
    }
    .ai-top-banner-title {
        font-size: 0.95rem !important;
    }
    .ai-top-banner-sub {
        display: none;
    }
    .ai-top-banner-badges {
        width: 100%;
        margin-top: 0.5rem !important;
        gap: 0.35rem !important;
    }
    .ai-top-banner-badges .badge,
    .ai-top-banner-badges .btn {
        font-size: 0.7rem !important;
        padding: 0.3rem 0.65rem !important;
    }
    .ai-main-card {
        height: calc(100dvh - 195px);
        min-height: 410px;
        border-radius: 14px;
    }
    .ai-chat-header {
        padding: 10px 12px;
        gap: 8px;
    }
    .ai-chat-header-title {
        font-size: 0.88rem;
    }
    .ai-chat-header-sub {
        display: none;
    }
    .ai-messages-scroll {
        padding: 12px 10px;
    }
    .ai-msg-row {
        gap: 8px;
        margin-bottom: 14px;
    }
    .ai-msg-avatar {
        width: 28px;
        height: 28px;
    }
    .ai-msg-user .ai-msg-avatar {
        display: none;
    }
    .ai-bubble {
        max-width: calc(100% - 36px);
        padding: 12px 13px;
        font-size: 0.88rem;
        border-radius: 14px;
    }
    .ai-bubble-bot {
        padding-top: 36px;
    }
    .ai-bubble-user {
        max-width: 88%;
    }
    .ai-copy-btn {
        top: 6px;
        right: 8px;
        padding: 3px 8px;
        font-size: 0.7rem;
    }
    .ai-hero-empty {
        padding: 14px 6px;
    }
    .ai-hero-icon {
        width: 52px;
        height: 52px;
        border-radius: 16px;
        font-size: 1.45rem;
        margin-bottom: 12px;
    }
    .ai-hero-empty h4 {
        font-size: 1.1rem;
        text-wrap: balance;
    }
    .ai-hero-empty p {
        font-size: 0.84rem !important;
        margin-bottom: 1rem !important;
    }
    .ai-starter-card {
        padding: 12px;
    }
    .ai-input-dock {
        padding: 10px 10px max(10px, env(safe-area-inset-bottom, 0px));
    }
    .ai-chip-suggestions {
        padding-bottom: 6px;
        margin-bottom: 6px;
    }
    .ai-chip {
        padding: 6px 11px;
        font-size: 0.74rem;
    }
    .ai-input-wrapper {
        padding: 6px 8px;
        border-radius: 14px;
        gap: 6px;
    }
    .ai-textarea {
        font-size: 1rem;
        min-height: 36px;
        padding: 4px;
    }
    .ai-send-btn {
        width: 44px;
        height: 44px;
    }
    .ai-diff-grid {
        grid-template-columns: 1fr;
    }
    .ai-proposal-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .ai-proposal-actions .d-flex {
        width: 100%;
    }
    .ai-proposal-actions .d-flex > button {
        flex: 1;
    }
}
</style>

<div class="ai-container-shell mb-4">

    <!-- Top Alert / Security Banner -->
    <div class="ai-top-banner d-flex flex-wrap align-items-center justify-content-between p-3 mb-3 bg-white rounded-4 shadow-sm border border-light">
        <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
            <div class="ai-top-banner-icon rounded-circle bg-success text-white d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: linear-gradient(135deg, #064e3b, #047857)!important;">
                <i class="fa-solid fa-wand-magic-sparkles fa-lg text-warning" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
                <h5 class="ai-top-banner-title fw-bold mb-0 text-dark d-flex flex-wrap align-items-center gap-1">
                    <span>AI Asisten SIAKAD</span>
                    <span class="badge bg-warning text-dark fw-semibold" style="font-size: 0.7rem;">
                        <i class="fa-solid fa-bolt me-1" aria-hidden="true"></i><?= Html::encode($modelName) ?>
                    </span>
                </h5>
                <small class="ai-top-banner-sub text-muted">
                    Database-Aware Function Calling &bull; Cakupan: <b><?= Html::encode($unitScope) ?></b> &bull; Keuangan: <b class="text-danger">Read-Only</b> &bull; <b class="text-success"><?= $canWriteOp ? 'Boleh Tambah Non-Keuangan (Approval)' : 'Mode Baca' ?></b> &bull; <b class="text-danger">Anti-Hapus</b>
                </small>
            </div>
        </div>
        <div class="ai-top-banner-badges d-flex flex-wrap align-items-center gap-2 mt-2 mt-md-0">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold d-none d-sm-inline-flex align-items-center">
                <span class="ai-pulse-dot me-1"></span> Database-Aware
            </span>
            <span class="badge <?= $isBendahara ? 'bg-info-subtle text-info border-info-subtle' : 'bg-light text-secondary' ?> border px-3 py-2 rounded-pill fw-medium">
                <i class="fa-solid fa-shield-halved <?= $isBendahara ? 'text-info' : 'text-success' ?> me-1" aria-hidden="true"></i> <?= Html::encode($roleLabel) ?>
            </span>
            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-2 rounded-pill fw-semibold d-inline-flex d-md-none">
                Keuangan Read-Only
            </span>
            <?php if ($isSuperAdmin): ?>
                <button type="button" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-semibold" id="btnOpenAuditLogs">
                    <i class="fa-solid fa-clipboard-list me-1" aria-hidden="true"></i> Audit Log
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Chat Workspace Card -->
    <div class="ai-main-card">
        <div class="row g-0 h-100">

            <!-- ========================================================
                 KOLOM KIRI: TOOLS, TEMPLATE PROMPT & STATISTIK PESANTREN
                 ======================================================== -->
            <div class="col-lg-4 col-xl-3 ai-tools-col d-none d-lg-flex">
                
                <!-- Tools Header -->
                <div class="ai-tools-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="fw-bold">
                            <i class="fa-solid fa-sliders me-1 text-warning"></i> Pusat Pintasan Admin
                        </div>
                        <small class="badge bg-success" style="font-size: 0.68rem;">SIAKAD v4.6</small>
                    </div>
                </div>

                <!-- Scrollable Tools Body -->
                <div class="flex-grow-1 overflow-auto p-3" style="scrollbar-width: thin;">
                    
                    <!-- 1. Ringkasan Statistik SIAKAD Terkini -->
                    <div class="ai-stats-badge m-0 mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                            <span class="fw-bold text-dark" style="font-size: 0.8rem;">
                                <i class="fa-solid fa-chart-pie text-success me-1"></i> Data Realtime Pondok
                            </span>
                            <small class="text-muted" style="font-size: 0.7rem;">Grounded AI</small>
                        </div>
                        <div class="row g-2 text-center" style="font-size: 0.78rem;">
                            <div class="col-6">
                                <div class="bg-light p-2 rounded-3 border">
                                    <div class="fw-bold text-success fs-6"><?= (int)($pesantrenContext['total_santri_aktif'] ?? 0) ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Santri Aktif</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-light p-2 rounded-3 border">
                                    <div class="fw-bold text-primary fs-6"><?= (int)($pesantrenContext['santri_sedang_pulang'] ?? 0) ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Izin Pulang</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-light p-2 rounded-3 border">
                                    <div class="fw-bold text-danger fs-6"><?= (int)($pesantrenContext['santri_sedang_sakit'] ?? 0) ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Santri Sakit</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-light p-2 rounded-3 border">
                                    <div class="fw-bold text-secondary fs-6"><?= (int)($pesantrenContext['total_guru_asatidz'] ?? 0) ?></div>
                                    <div class="text-muted" style="font-size: 0.7rem;">Asatidz/Guru</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Kategori: Pintasan Analisis Database Real-Time -->
                    <div class="mb-3">
                        <small class="text-uppercase fw-bold text-muted d-block mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                            <i class="fa-solid fa-database text-success me-1"></i> <?= $isBendahara ? 'Analisis Keuangan (Read-Only)' : 'Pintasan Data & Operasional' ?>
                        </small>
                        <?php if ($isBendahara): ?>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('ringkasan_kas')">
                                <i class="fa-solid fa-chart-pie text-success"></i>
                                <span>Ringkasan Kas Bulan Ini</span>
                            </button>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('analisis_tunggakan')">
                                <i class="fa-solid fa-file-invoice-dollar text-danger"></i>
                                <span>Analisis Tunggakan Jatuh Tempo</span>
                            </button>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('banding_periode')">
                                <i class="fa-solid fa-scale-balanced text-primary"></i>
                                <span>Bandingkan Keuangan Bulanan</span>
                            </button>
                        <?php else: ?>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('cek_bentrok')">
                                <i class="fa-solid fa-calendar-xmark text-danger"></i>
                                <span>Cek Bentrok Jadwal Pelajaran</span>
                            </button>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('cek_kamar')">
                                <i class="fa-solid fa-bed text-success"></i>
                                <span>Cek Ketersediaan Kamar Asrama</span>
                            </button>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('rekap_absensi')">
                                <i class="fa-solid fa-clipboard-user text-info"></i>
                                <span>Rekap Absensi &amp; Top Alfa</span>
                            </button>
                            <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('ringkasan_kas')">
                                <i class="fa-solid fa-coins text-warning"></i>
                                <span>Ringkasan Keuangan (Read-Only)</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <?php if (!$isBendahara): ?>
                    <!-- 3. Kategori: Persuratan & Maklumat Resmi -->
                    <div class="mb-3">
                        <small class="text-uppercase fw-bold text-muted d-block mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                            <i class="fa-solid fa-envelope-open-text text-success me-1"></i> Draf Surat &amp; Maklumat
                        </small>
                        <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('undangan_wali')">
                            <i class="fa-solid fa-file-signature text-warning"></i>
                            <span>Undangan Rapat Wali Santri</span>
                        </button>
                        <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('maklumat_libur')">
                            <i class="fa-solid fa-bullhorn text-success"></i>
                            <span>Maklumat Libur Semester</span>
                        </button>
                        <button type="button" class="ai-prompt-btn" onclick="applyQuickPrompt('sp_santri')">
                            <i class="fa-solid fa-triangle-exclamation text-danger"></i>
                            <span>Draf SP-1 Pelanggaran Disiplin</span>
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- 4. Keamanan & Kebijakan -->
                    <div class="p-3 bg-light rounded-3 border text-secondary" style="font-size: 0.72rem; line-height: 1.45;">
                        <i class="fa-solid fa-lock text-success me-1"></i> <strong>Kebijakan Keamanan AI:</strong>
                        <ul class="ps-3 mb-0 mt-1">
                            <li>Modul Keuangan <b>100% Read-Only</b> untuk semua role.</li>
                            <li><?= $canWriteOp ? 'Perubahan jadwal/kamar/agenda wajib melalui <b>Persetujuan Eksplisit</b> Anda.' : 'Akun Bendahara hanya memiliki akses baca &amp; analisis.' ?></li>
                            <li>Semua aktivitas tercatat di <b>Audit Log AI</b>.</li>
                        </ul>
                    </div>

                </div>

                <!-- Footer Sidebar -->
                <div class="p-3 border-top bg-white">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100 rounded-pill fw-semibold" onclick="clearAiHistory()">
                        <i class="fa-solid fa-trash-can me-1"></i> Bersihkan Riwayat Chat
                    </button>
                </div>

            </div>

            <!-- ========================================================
                 KOLOM KANAN: CHAT AREA & DOCK INPUT
                 ======================================================== -->
            <div class="col-lg-8 col-xl-9 ai-chat-stage">

                <!-- Header Chat -->
                <div class="ai-chat-header">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <img src="<?= $botAvatarUrl ?>" alt="AI" class="rounded-circle shadow-sm flex-shrink-0" style="width: 36px; height: 36px;">
                        <div class="min-w-0">
                            <div class="ai-chat-header-title fw-bold text-dark d-flex align-items-center gap-2">
                                <span class="text-truncate">Asisten AI Pesantren</span>
                                <span class="badge bg-success rounded-pill fw-normal flex-shrink-0" style="font-size: 0.66rem;">Aktif</span>
                            </div>
                            <small class="ai-chat-header-sub text-muted text-truncate d-block" style="font-size: 0.75rem;">
                                <?= Html::encode($pesantrenContext['nama_pesantren'] ?? 'Pesantren Darul Hikmah') ?>
                            </small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-2 px-sm-3 d-lg-none fw-semibold" id="btnOpenMobileTools" aria-label="Buka Pintasan dan Statistik">
                            <i class="fa-solid fa-sliders me-1" aria-hidden="true"></i><span>Pintasan</span>
                        </button>
                        <button type="button" class="btn btn-light btn-sm rounded-pill border px-2 px-sm-3" onclick="clearAiHistory()" title="Mulai Percakapan Baru" aria-label="Reset Riwayat Chat">
                            <i class="fa-solid fa-arrows-rotate text-muted" aria-hidden="true"></i> <span class="d-none d-sm-inline ms-1">Reset</span>
                        </button>
                    </div>
                </div>

                <!-- Messages Container -->
                <div class="ai-messages-scroll" id="aiMessagesContainer">

                    <?php if (empty($chatHistory)): ?>
                        <!-- Welcome Hero Screen -->
                        <div class="ai-hero-empty" id="aiHeroEmpty">
                            <div class="ai-hero-icon">
                                <i class="fa-solid fa-brain"></i>
                            </div>
                            <h4 class="fw-bold text-dark mb-2">
                                Assalamu'alaikum, <?= Html::encode($sapaanUser) ?>!
                            </h4>
                            <p class="text-muted mb-4" style="font-size: 0.95rem;">
                                Saya adalah Asisten AI Administrasi SIAKAD Pesantren yang ditenagai oleh <b>Google Gemini 3.8 Flash</b>. 
                                Saya siap membantu menyusun draf persuratan, merancang maklumat libur, menganalisis data kehadiran, dan menjawab pertanyaan operasional pondok.
                            </p>

                            <!-- 4 Starter Recommendation Cards -->
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="ai-starter-card" onclick="sendStarterPrompt('Buatkan draf Surat Undangan Pengajian & Rapat Pertemuan Wali Santri Semester Genap lengkap dengan susunan acara dan ketentuan kedatangan.')">
                                        <div class="fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-envelope-open-text text-warning me-1"></i> Surat Undangan Wali Santri
                                        </div>
                                        <small class="text-muted d-block">
                                            Draf formal dengan salam pembuka, rincian agenda, dan tanda tangan pimpinan pondok.
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="ai-starter-card" onclick="sendStarterPrompt('Tolong buatkan draf Maklumat Resmi Liburan Akhir Semester Santri beserta syarat perizinan pulang dan sanksi keterlambatan.')">
                                        <div class="fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-bullhorn text-success me-1"></i> Maklumat Liburan Semester
                                        </div>
                                        <small class="text-muted d-block">
                                            Pengumuman resmi batas waktu kepulangan dan tanggal wajib kembali ke asrama.
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="ai-starter-card" onclick="sendStarterPrompt('Berdasarkan data statistik pesantren yang kamu miliki, tolong berikan ringkasan kondisi santri aktif dan rekomendasi peningkatan disiplin.')">
                                        <div class="fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-chart-line text-info me-1"></i> Ringkasan & Analisis Santri
                                        </div>
                                        <small class="text-muted d-block">
                                            Insight jumlah santri aktif, kamar, izin perizinan, dan rekomendasi manajemen.
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="ai-starter-card" onclick="sendStarterPrompt('Tolong susun draf Surat Peringatan Pertama (SP-1) untuk santri yang melanggar tata tertib asrama/jam malam secara edukatif.')">
                                        <div class="fw-bold text-dark mb-1">
                                            <i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> Draf SP Disiplin Santri
                                        </div>
                                        <small class="text-muted d-block">
                                            Format surat penertiban santri bernuansa tarbiyah islami dan mendidik.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Render Previous Conversation from Session -->
                        <?php foreach ($chatHistory as $idx => $msg): ?>
                            <?php if ($msg['role'] === 'user'): ?>
                                <div class="ai-msg-row ai-msg-user">
                                    <div class="ai-bubble ai-bubble-user">
                                        <?= nl2br(Html::encode($msg['text'])) ?>
                                    </div>
                                    <img src="<?= $avatarUrl ?>" alt="Admin" class="ai-msg-avatar">
                                </div>
                            <?php else: ?>
                                <div class="ai-msg-row">
                                    <img src="<?= $botAvatarUrl ?>" alt="AI" class="ai-msg-avatar">
                                    <div class="ai-bubble ai-bubble-bot markdown-body" data-raw="<?= Html::encode($msg['text']) ?>">
                                        <button type="button" class="ai-copy-btn" onclick="copyMessageText(this)" title="Salin teks">
                                            <i class="fa-regular fa-copy"></i> Salin
                                        </button>
                                        <?php if (!empty($msg['tools_used']) && is_array($msg['tools_used'])): ?>
                                            <div class="ai-tools-used-bar">
                                                <?php foreach ($msg['tools_used'] as $tn): ?>
                                                    <span class="ai-tool-pill"><i class="fa-solid fa-database"></i> <?= Html::encode($tn) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="ai-rendered-content">
                                            <?= nl2br(Html::encode($msg['text'])) ?>
                                        </div>
                                        <?php if (!empty($msg['proposals']) && is_array($msg['proposals'])): ?>
                                            <div class="ai-proposals-slot" data-proposals="<?= Html::encode(json_encode($msg['proposals'], JSON_UNESCAPED_UNICODE)) ?>"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Typing Indicator -->
                    <div class="ai-msg-row" id="aiTypingRow" style="display: none;">
                        <img src="<?= $botAvatarUrl ?>" alt="AI" class="ai-msg-avatar">
                        <div class="ai-typing-indicator" id="aiTypingIndicator" style="display: flex;">
                            <span class="ai-typing-dot"></span>
                            <span class="ai-typing-dot"></span>
                            <span class="ai-typing-dot"></span>
                            <span class="small text-muted ms-2" style="font-size: 0.78rem;">Gemini sedang memikirkan jawaban...</span>
                        </div>
                    </div>

                </div>

                <!-- Input Dock -->
                <div class="ai-input-dock">

                    <!-- Quick suggestion pills -->
                    <div class="ai-chip-suggestions">
                        <span class="ai-chip" onclick="insertChipPrompt('Buatkan draf Surat Undangan Wali Santri')">
                            <i class="fa-solid fa-envelope me-1 text-warning"></i> Surat Undangan
                        </span>
                        <span class="ai-chip" onclick="insertChipPrompt('Buatkan maklumat resmi libur pesantren')">
                            <i class="fa-solid fa-bullhorn me-1 text-success"></i> Maklumat Libur
                        </span>
                        <span class="ai-chip" onclick="insertChipPrompt('Rangkum statistik santri dan operasional pondok hari ini')">
                            <i class="fa-solid fa-chart-simple me-1 text-info"></i> Rekap Santri
                        </span>
                        <span class="ai-chip" onclick="insertChipPrompt('Buatkan draf SP 1 untuk santri yang melanggar aturan')">
                            <i class="fa-solid fa-gavel me-1 text-danger"></i> Format SP
                        </span>
                        <span class="ai-chip" onclick="insertChipPrompt('Tolong ide materi kultum subuh untuk ustadz')">
                            <i class="fa-solid fa-kaaba me-1 text-primary"></i> Kultum Subuh
                        </span>
                    </div>

                    <!-- Input Box -->
                    <div class="ai-input-wrapper">
                        <textarea id="aiMessageInput" class="ai-textarea" rows="1" placeholder="Ketik pertanyaan atau perintah untuk AI..." maxlength="4000" aria-label="Pesan untuk Asisten AI"></textarea>
                        <button type="button" id="aiSendBtn" class="ai-send-btn" onclick="sendAiMessage()" title="Kirim Pesan" aria-label="Kirim Pesan">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mt-2 px-1 gap-2">
                        <small class="text-muted d-none d-sm-inline" style="font-size: 0.72rem;">
                            <i class="fa-solid fa-circle-info text-success me-1" aria-hidden="true"></i> 
                            Enter kirim &bull; Shift+Enter baris baru &bull; Keuangan Read-Only &amp; Anti-Hapus.
                        </small>
                        <small id="aiCharCounter" class="text-muted ms-auto" style="font-size: 0.72rem;">0 / 4000</small>
                    </div>
                </div>

            </div>

        </div>
    </div>

</div>

<!-- NATIVE DIALOG: PINTASAN & STATISTIK MOBILE (< lg) -->
<dialog id="dialogAiMobileTools" class="ai-audit-dialog" closedby="any" aria-labelledby="dialogAiMobileToolsTitle">
    <div class="p-3 text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #064e3b, #047857);">
        <h6 class="m-0 fw-bold text-white" id="dialogAiMobileToolsTitle">
            <i class="fa-solid fa-sliders text-warning me-2" aria-hidden="true"></i>Pintasan &amp; Statistik Pondok
        </h6>
        <button type="button" class="btn-close btn-close-white" id="btnCloseMobileTools" aria-label="Tutup"></button>
    </div>
    <div class="p-3 overflow-auto flex-grow-1">
        <div class="row g-2 text-center mb-3" style="font-size: 0.78rem;">
            <div class="col-6"><div class="bg-light p-2 rounded-3 border"><div class="fw-bold text-success fs-6"><?= (int)($pesantrenContext['total_santri_aktif'] ?? 0) ?></div><div class="text-muted" style="font-size: 0.7rem;">Santri Aktif</div></div></div>
            <div class="col-6"><div class="bg-light p-2 rounded-3 border"><div class="fw-bold text-primary fs-6"><?= (int)($pesantrenContext['santri_sedang_pulang'] ?? 0) ?></div><div class="text-muted" style="font-size: 0.7rem;">Izin Pulang</div></div></div>
            <div class="col-6"><div class="bg-light p-2 rounded-3 border"><div class="fw-bold text-danger fs-6"><?= (int)($pesantrenContext['santri_sedang_sakit'] ?? 0) ?></div><div class="text-muted" style="font-size: 0.7rem;">Santri Sakit</div></div></div>
            <div class="col-6"><div class="bg-light p-2 rounded-3 border"><div class="fw-bold text-secondary fs-6"><?= (int)($pesantrenContext['total_guru_asatidz'] ?? 0) ?></div><div class="text-muted" style="font-size: 0.7rem;">Asatidz/Guru</div></div></div>
        </div>
        <div class="mb-3">
            <small class="text-uppercase fw-bold text-muted d-block mb-2" style="font-size: 0.7rem;">Pintasan Cepat</small>
            <?php if ($isBendahara): ?>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('ringkasan_kas')"><i class="fa-solid fa-chart-pie text-success"></i><span>Ringkasan Kas Bulan Ini</span></button>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('analisis_tunggakan')"><i class="fa-solid fa-file-invoice-dollar text-danger"></i><span>Analisis Tunggakan</span></button>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('banding_periode')"><i class="fa-solid fa-scale-balanced text-primary"></i><span>Bandingkan Bulanan</span></button>
            <?php else: ?>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('ringkasan_kas')"><i class="fa-solid fa-coins text-warning"></i><span>Ringkasan Keuangan (Read-Only)</span></button>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('rekap_absensi')"><i class="fa-solid fa-clipboard-user text-info"></i><span>Rekap Absensi &amp; Top Alfa</span></button>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('cek_kamar')"><i class="fa-solid fa-bed text-success"></i><span>Cek Ketersediaan Kamar</span></button>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('cek_bentrok')"><i class="fa-solid fa-calendar-xmark text-danger"></i><span>Cek Bentrok Jadwal</span></button>
                <button type="button" class="ai-prompt-btn" onclick="applyMobileQuickPrompt('undangan_wali')"><i class="fa-solid fa-file-signature text-warning"></i><span>Draf Undangan Wali Santri</span></button>
            <?php endif; ?>
        </div>
        <button type="button" class="btn btn-outline-danger btn-sm w-100 rounded-pill fw-semibold" onclick="clearAiHistory()">
            <i class="fa-solid fa-trash-can me-1"></i> Bersihkan Riwayat Chat
        </button>
    </div>
</dialog>

<?php if ($isSuperAdmin): ?>
<!-- NATIVE DIALOG: AUDIT LOG AI -->
<dialog id="dialogAiAuditLogs" class="ai-audit-dialog" closedby="any" aria-labelledby="dialogAiAuditTitle">
    <div class="p-3 bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="m-0 fw-bold text-white" id="dialogAiAuditTitle">
            <i class="fa-solid fa-shield-halved text-warning me-2"></i>Audit Log Aktivitas SIAKAD AI (50 Terbaru)
        </h5>
        <button type="button" class="btn-close btn-close-white" id="btnCloseAuditDialog" aria-label="Tutup"></button>
    </div>
    <div class="p-3 overflow-auto flex-grow-1" id="auditLogsContent">
        <div class="text-center text-muted py-4">Memuat log audit...</div>
    </div>
</dialog>
<?php endif; ?>

<!-- Audio Feedback (Opsional / Elegan) -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    const chatContainer = document.getElementById('aiMessagesContainer');
    const messageInput = document.getElementById('aiMessageInput');
    const sendBtn = document.getElementById('aiSendBtn');
    const typingRow = document.getElementById('aiTypingRow');
    const charCounter = document.getElementById('aiCharCounter');
    const heroEmpty = document.getElementById('aiHeroEmpty');

    const csrfParam = '<?= $csrfParam ?>';
    const csrfToken = '<?= $csrfToken ?>';
    const chatUrl = '<?= Url::to(['/ai-assistant/chat']) ?>';
    const approveUrl = '<?= Url::to(['/ai-assistant/approve']) ?>';
    const rejectUrl = '<?= Url::to(['/ai-assistant/reject']) ?>';
    const auditLogsUrl = '<?= Url::to(['/ai-assistant/audit-logs']) ?>';
    const clearUrl = '<?= Url::to(['/ai-assistant/clear-history']) ?>';
    const quickPromptUrl = '<?= Url::to(['/ai-assistant/quick-prompt']) ?>';

    const userAvatar = <?= \yii\helpers\Json::htmlEncode($avatarUrl) ?>;
    const botAvatar = <?= \yii\helpers\Json::htmlEncode($botAvatarUrl) ?>;

    // Konfigurasi Marked.js untuk Markdown yang Aman & Cantik
    if (typeof marked !== 'undefined') {
        marked.setOptions({
            breaks: true,
            gfm: true,
            highlight: function (code, lang) {
                if (typeof hljs !== 'undefined' && lang && hljs.getLanguage(lang)) {
                    return hljs.highlight(code, { language: lang }).value;
                }
                return code;
            }
        });
    }

    function renderSafeMarkdown(rawText) {
        if (typeof marked === 'undefined') {
            return escapeHtml(rawText || '');
        }
        const parsed = marked.parse(String(rawText || ''));
        let safeHtml = (typeof DOMPurify !== 'undefined' && typeof DOMPurify.sanitize === 'function')
            ? DOMPurify.sanitize(parsed)
            : escapeHtml(rawText || '');
        // Bungkus semua <table> dalam container scroll responsif agar tidak meluber di layar mobile
        safeHtml = safeHtml.replace(/<table([\s\S]*?)<\/table>/gi, '<div class="ai-table-wrap" tabindex="0" role="region" aria-label="Tabel Data AI"><table$1</table></div>');
        return safeHtml;
    }

    // Render ulang pesan-pesan sebelumnya dari sesi yang disimpan + kartu approval
    document.querySelectorAll('.ai-bubble-bot.markdown-body').forEach(function(el) {
        const raw = el.getAttribute('data-raw');
        if (raw) {
            const contentEl = el.querySelector('.ai-rendered-content');
            if (contentEl) {
                contentEl.innerHTML = renderSafeMarkdown(raw);
            }
        }
        const slot = el.querySelector('.ai-proposals-slot');
        if (slot) {
            try {
                const props = JSON.parse(slot.getAttribute('data-proposals') || '[]');
                if (Array.isArray(props)) {
                    props.forEach(function(p) {
                        slot.appendChild(buildProposalCard(p));
                    });
                }
            } catch (e) {}
        }
    });

    scrollToBottom();

    // Auto-resize Textarea & Char Counter
    messageInput.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 140) + 'px';
        charCounter.textContent = this.value.length + ' / 4000';
    });

    // Enter to Send, Shift+Enter for newline
    messageInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendAiMessage();
        }
    });

    // Fungsi Kirim Pesan
    window.sendAiMessage = function () {
        const message = messageInput.value.trim();
        if (!message) return;

        if (heroEmpty) {
            heroEmpty.style.display = 'none';
        }

        // 1. Tampilkan pesan user di chat
        appendUserMessage(message);

        // Reset input
        messageInput.value = '';
        messageInput.style.height = 'auto';
        charCounter.textContent = '0 / 4000';

        // Disable send button & tampilkan typing indicator
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        typingRow.style.display = 'flex';
        scrollToBottom();

        // 2. Request AJAX ke backend Yii2 AiAssistantController
        const formData = new FormData();
        formData.append(csrfParam, csrfToken);
        formData.append('message', message);

        fetch(chatUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                if (response.status === 403) {
                    throw new Error('Akses ditolak: Anda tidak memiliki wewenang untuk menggunakan fitur AI ini.');
                }
                throw new Error('Terjadi kendala server (HTTP ' + response.status + '). Silakan coba lagi.');
            }
            return response.json();
        })
        .then(data => {
            typingRow.style.display = 'none';
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i>';

            if (data.status === 'success') {
                appendBotMessage(data.reply, data.tools_used || [], data.proposals || []);
            } else {
                appendErrorMessage(data.message || 'Gagal memproses jawaban dari AI.');
            }
            scrollToBottom();
        })
        .catch(err => {
            typingRow.style.display = 'none';
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i>';
            appendErrorMessage(err.message || 'Koneksi ke asisten AI terganggu.');
            scrollToBottom();
        });
    };

    function appendUserMessage(text) {
        const row = document.createElement('div');
        row.className = 'ai-msg-row ai-msg-user';
        
        const bubble = document.createElement('div');
        bubble.className = 'ai-bubble ai-bubble-user';
        bubble.textContent = text;

        const img = document.createElement('img');
        img.className = 'ai-msg-avatar';
        img.src = userAvatar;
        img.alt = 'User';

        row.appendChild(bubble);
        row.appendChild(img);
        chatContainer.insertBefore(row, typingRow);
    }

    function renderKeyValLines(obj) {
        if (!obj || typeof obj !== 'object') return '<div class="text-muted small">-</div>';
        return Object.keys(obj).map(function(k) {
            const v = obj[k];
            const valStr = (v === null || v === undefined || v === '') ? '-' : String(v);
            return '<div class="d-flex justify-content-between gap-2 py-1 border-bottom border-light small">' +
                '<span class="text-muted">' + escapeHtml(k) + '</span>' +
                '<strong class="text-dark text-end">' + escapeHtml(valStr) + '</strong>' +
            '</div>';
        }).join('');
    }

    function buildProposalCard(prop) {
        const card = document.createElement('div');
        const st = prop.status || 'pending';
        card.className = 'ai-proposal-card' + (st !== 'pending' ? ' is-' + st : '');
        card.setAttribute('data-token', prop.token || '');

        let badgeHtml = '<span class="badge text-bg-warning text-dark">MENUNGGU PERSETUJUAN</span>';
        if (st === 'executed') badgeHtml = '<span class="badge text-bg-success">DISETUJUI &amp; TERSIMPAN</span>';
        else if (st === 'rejected') badgeHtml = '<span class="badge text-bg-secondary">DIBATALKAN</span>';
        else if (st === 'failed') badgeHtml = '<span class="badge text-bg-danger">GAGAL DIEKSEKUSI</span>';

        const actionArea = (st === 'pending')
            ? '<div class="ai-proposal-actions">' +
                '<small class="text-muted"><i class="fa-regular fa-clock me-1"></i>Berlaku s/d ' + escapeHtml(prop.expires_at_label || '15 menit') + '</small>' +
                '<div class="d-flex gap-2">' +
                    '<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold js-btn-reject"><i class="fa-solid fa-xmark me-1"></i>Batalkan</button>' +
                    '<button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-bold js-btn-approve"><i class="fa-solid fa-check me-1"></i>Setujui Perubahan</button>' +
                '</div>' +
              '</div>'
            : '<div class="ai-proposal-actions"><small class="text-muted">Status akhir: <b>' + escapeHtml(st.toUpperCase()) + '</b></small></div>';

        card.innerHTML =
            '<div class="ai-proposal-head">' +
                '<div class="fw-bold text-dark small"><i class="fa-solid fa-file-pen text-warning me-1"></i>' + escapeHtml(prop.summary_title || 'Usulan Perubahan Data') + '</div>' +
                '<div class="js-prop-badge">' + badgeHtml + '</div>' +
            '</div>' +
            '<div class="ai-proposal-body">' +
                (prop.summary_description ? '<div class="text-muted small mb-2">' + escapeHtml(prop.summary_description) + '</div>' : '') +
                '<div class="ai-diff-grid">' +
                    '<div class="ai-diff-box">' +
                        '<div class="small fw-bold text-secondary text-uppercase mb-1"><i class="fa-solid fa-clock-rotate-left me-1"></i>Sebelum</div>' +
                        renderKeyValLines(prop.before_data) +
                    '</div>' +
                    '<div class="ai-diff-box is-after">' +
                        '<div class="small fw-bold text-success text-uppercase mb-1"><i class="fa-solid fa-arrow-right-long me-1"></i>Sesudah</div>' +
                        renderKeyValLines(prop.after_data) +
                    '</div>' +
                '</div>' +
            '</div>' +
            actionArea;

        const btnApprove = card.querySelector('.js-btn-approve');
        const btnReject  = card.querySelector('.js-btn-reject');
        if (btnApprove && btnReject) {
            const handleDecision = function(url, isApprove) {
                btnApprove.disabled = true;
                btnReject.disabled = true;
                const activeBtn = isApprove ? btnApprove : btnReject;
                activeBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Memproses...';

                const fd = new FormData();
                fd.append(csrfParam, csrfToken);
                fd.append('token', prop.token);

                fetch(url, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(res => {
                    const badgeWrap = card.querySelector('.js-prop-badge');
                    const actWrap = card.querySelector('.ai-proposal-actions');
                    if (res.status === 'success') {
                        const finalSt = isApprove ? 'executed' : 'rejected';
                        card.className = 'ai-proposal-card is-' + finalSt;
                        badgeWrap.innerHTML = isApprove
                            ? '<span class="badge text-bg-success">DISETUJUI &amp; TERSIMPAN</span>'
                            : '<span class="badge text-bg-secondary">DIBATALKAN</span>';
                        actWrap.innerHTML = '<small class="fw-semibold ' + (isApprove ? 'text-success' : 'text-secondary') + '"><i class="fa-solid ' + (isApprove ? 'fa-circle-check' : 'fa-ban') + ' me-1"></i>' + escapeHtml(res.message) + '</small>';
                        appendBotMessage((isApprove ? '✅ **Perubahan Disetujui & Berhasil Disimpan:** ' : 'ℹ️ **Perubahan Dibatalkan:** ') + (res.message || ''), [], []);
                    } else {
                        card.className = 'ai-proposal-card is-failed';
                        badgeWrap.innerHTML = '<span class="badge text-bg-danger">GAGAL</span>';
                        actWrap.innerHTML = '<small class="text-danger fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>' + escapeHtml(res.message || 'Gagal memproses persetujuan.') + '</small>';
                        appendErrorMessage(res.message || 'Gagal memproses persetujuan.');
                    }
                    scrollToBottom();
                })
                .catch(function() {
                    btnApprove.disabled = false;
                    btnReject.disabled = false;
                    appendErrorMessage('Gagal menghubungi server saat memproses persetujuan.');
                });
            };

            btnApprove.addEventListener('click', function() { handleDecision(approveUrl, true); });
            btnReject.addEventListener('click', function() { handleDecision(rejectUrl, false); });
        }

        return card;
    }

    function appendBotMessage(markdownText, toolsUsed, proposals) {
        const row = document.createElement('div');
        row.className = 'ai-msg-row';

        const img = document.createElement('img');
        img.className = 'ai-msg-avatar';
        img.src = botAvatar;
        img.alt = 'AI';

        const bubble = document.createElement('div');
        bubble.className = 'ai-bubble ai-bubble-bot markdown-body';
        bubble.setAttribute('data-raw', markdownText);

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.className = 'ai-copy-btn';
        copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i> Salin';
        copyBtn.onclick = function() { copyMessageText(copyBtn); };

        bubble.appendChild(copyBtn);

        if (Array.isArray(toolsUsed) && toolsUsed.length > 0) {
            const toolsBar = document.createElement('div');
            toolsBar.className = 'ai-tools-used-bar';
            toolsUsed.forEach(function(tn) {
                const pill = document.createElement('span');
                pill.className = 'ai-tool-pill';
                pill.innerHTML = '<i class="fa-solid fa-database"></i> ' + escapeHtml(tn);
                toolsBar.appendChild(pill);
            });
            bubble.appendChild(toolsBar);
        }

        const contentDiv = document.createElement('div');
        contentDiv.className = 'ai-rendered-content';
        if (typeof marked !== 'undefined') {
            contentDiv.innerHTML = renderSafeMarkdown(markdownText);
        } else {
            contentDiv.textContent = markdownText;
        }
        bubble.appendChild(contentDiv);

        if (Array.isArray(proposals) && proposals.length > 0) {
            proposals.forEach(function(prop) {
                bubble.appendChild(buildProposalCard(prop));
            });
        }

        row.appendChild(img);
        row.appendChild(bubble);

        chatContainer.insertBefore(row, typingRow);
    }

    // Mobile Quick Tools Dialog (< lg)
    const btnOpenMobileTools = document.getElementById('btnOpenMobileTools');
    const dialogMobileTools  = document.getElementById('dialogAiMobileTools');
    const btnCloseMobileTools = document.getElementById('btnCloseMobileTools');
    if (btnOpenMobileTools && dialogMobileTools) {
        btnOpenMobileTools.addEventListener('click', function() { dialogMobileTools.showModal(); });
        if (btnCloseMobileTools) btnCloseMobileTools.addEventListener('click', function() { dialogMobileTools.close(); });
    }
    window.applyMobileQuickPrompt = function (type) {
        if (dialogMobileTools && dialogMobileTools.open) dialogMobileTools.close();
        window.applyQuickPrompt(type);
    };

    // Super Admin Audit Log Dialog
    const btnOpenAudit = document.getElementById('btnOpenAuditLogs');
    const dialogAudit  = document.getElementById('dialogAiAuditLogs');
    const btnCloseAudit = document.getElementById('btnCloseAuditDialog');
    if (btnOpenAudit && dialogAudit) {
        btnOpenAudit.addEventListener('click', function() {
            dialogAudit.showModal();
            const wrap = document.getElementById('auditLogsContent');
            wrap.innerHTML = '<div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin me-1"></i>Memuat audit log...</div>';
            fetch(auditLogsUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(res => {
                    const logs = (res && res.logs) ? res.logs : [];
                    if (!logs.length) {
                        wrap.innerHTML = '<div class="text-center text-muted py-4">Belum ada catatan aktivitas AI.</div>';
                        return;
                    }
                    let rowsHtml = logs.map(function(l) {
                        const dt = l.created_at ? new Date(l.created_at * 1000).toLocaleString('id-ID') : '-';
                        return '<tr>' +
                            '<td class="text-nowrap small">' + escapeHtml(dt) + '</td>' +
                            '<td><b>' + escapeHtml(l.username) + '</b><br><small class="text-muted">' + escapeHtml(l.role) + '</small></td>' +
                            '<td><span class="badge text-bg-light border">' + escapeHtml(l.event_type) + '</span></td>' +
                            '<td class="small">' + escapeHtml(l.tool_name || '-') + '</td>' +
                            '<td class="small">' + escapeHtml(l.target_resource || '-') + '</td>' +
                            '<td><span class="badge text-bg-' + (l.execution_status === 'ok' || l.execution_status === 'executed' ? 'success' : (l.execution_status === 'denied' || l.execution_status === 'failed' ? 'danger' : 'warning')) + '">' + escapeHtml(l.execution_status) + '</span></td>' +
                        '</tr>';
                    }).join('');
                    wrap.innerHTML = '<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">' +
                        '<thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Event</th><th>Tool</th><th>Target</th><th>Status</th></tr></thead>' +
                        '<tbody>' + rowsHtml + '</tbody></table></div>';
                })
                .catch(function() {
                    wrap.innerHTML = '<div class="alert alert-danger mb-0">Gagal memuat audit log AI.</div>';
                });
        });
        if (btnCloseAudit) btnCloseAudit.addEventListener('click', function() { dialogAudit.close(); });
    }

    function appendErrorMessage(errorText) {
        const row = document.createElement('div');
        row.className = 'ai-msg-row';

        const img = document.createElement('img');
        img.className = 'ai-msg-avatar';
        img.src = botAvatar;
        img.alt = 'AI';

        const bubble = document.createElement('div');
        bubble.className = 'ai-bubble ai-bubble-bot border-danger bg-danger-subtle text-danger';
        bubble.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> <strong>Pemberitahuan:</strong> ' + escapeHtml(errorText);

        row.appendChild(img);
        row.appendChild(bubble);
        chatContainer.insertBefore(row, typingRow);
    }

    function scrollToBottom() {
        setTimeout(() => {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }, 50);
    }

    window.copyMessageText = function (btn) {
        const bubble = btn.closest('.ai-bubble');
        const raw = bubble.getAttribute('data-raw');
        const textToCopy = raw || bubble.innerText.replace('Salin', '').trim();

        navigator.clipboard.writeText(textToCopy).then(() => {
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check text-success"></i> Tersalin!';
            btn.classList.add('bg-success', 'text-white');
            setTimeout(() => {
                btn.innerHTML = original;
                btn.classList.remove('bg-success', 'text-white');
            }, 2000);
        }).catch(err => {
            alert('Gagal menyalin teks.');
        });
    };

    window.clearAiHistory = function () {
        if (!confirm('Apakah Anda yakin ingin menghapus seluruh riwayat obrolan AI saat ini?')) {
            return;
        }

        const formData = new FormData();
        formData.append(csrfParam, csrfToken);

        fetch(clearUrl, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            window.location.reload();
        })
        .catch(err => {
            alert('Gagal membersihkan riwayat.');
        });
    };

    window.applyQuickPrompt = function (type) {
        fetch(quickPromptUrl + '?type=' + encodeURIComponent(type))
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success' && data.prompt) {
                    messageInput.value = data.prompt;
                    messageInput.style.height = 'auto';
                    messageInput.style.height = Math.min(messageInput.scrollHeight, 140) + 'px';
                    messageInput.focus();
                    charCounter.textContent = messageInput.value.length + ' / 4000';
                }
            });
    };

    window.insertChipPrompt = function (text) {
        messageInput.value = text;
        messageInput.style.height = 'auto';
        messageInput.style.height = Math.min(messageInput.scrollHeight, 140) + 'px';
        messageInput.focus();
        charCounter.textContent = messageInput.value.length + ' / 4000';
    };

    window.sendStarterPrompt = function (text) {
        messageInput.value = text;
        sendAiMessage();
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
</script>
