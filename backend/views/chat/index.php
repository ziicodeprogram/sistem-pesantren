<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Chat & Komunikasi Staf';
$this->params['breadcrumbs'][] = $this->title;

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
?>

<div class="chat-container-wrapper" id="chatAppWrapper">
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 chat-shell-card">
        <div class="row g-0 h-100 m-0">

            <!-- ========================================================
                 KOLOM KIRI: DAFTAR KONTAK & GRUP LOUNGE
                 ======================================================== -->
            <div class="col-12 col-md-4 col-lg-3 border-end h-100 d-flex flex-column bg-white chat-sidebar-col">
                
                <!-- Sidebar Header -->
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2 shadow-sm flex-shrink-0" style="width: 38px; height: 38px;">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark m-0">Obrolan Staf</h6>
                            <small class="text-muted" style="font-size: 11px;">Admin &bull; Bendahara &bull; Guru</small>
                        </div>
                    </div>
                    <span id="badge-total-unread" class="badge bg-danger text-white rounded-pill px-2 py-1 fw-bold" style="display: none;">0 Baru</span>
                </div>

                <!-- Search Input -->
                <div class="p-2 border-bottom bg-white">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="contactSearchInput" class="form-control bg-light border-start-0" placeholder="Cari kontak staf / role...">
                    </div>
                </div>

                <!-- List Kontak Scrollable -->
                <div class="flex-grow-1 overflow-auto chat-contacts-list" style="overflow-y: auto;">
                    
                    <!-- 1. Pinned: Ruang Diskusi Petugas (Umum) -->
                    <div class="contact-item p-3 border-bottom cursor-pointer transition-hover <?= ($activeContactId === 0) ? 'active-contact' : '' ?>" data-id="0" data-name="<?= Html::encode($loungeData['username']) ?>" data-role="<?= Html::encode($loungeData['role_label']) ?>" data-avatar="<?= Html::encode($loungeData['avatar']) ?>">
                        <div class="d-flex align-items-center">
                            <div class="position-relative me-3 flex-shrink-0">
                                <img src="<?= $loungeData['avatar'] ?>" alt="Grup" class="rounded-circle shadow-sm" style="width: 44px; height: 44px; object-fit: cover;">
                                <span class="position-absolute rounded-circle bg-success border border-white" style="width: 12px; height: 12px; bottom: 0; right: 0;"></span>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="d-flex justify-content-between align-items-center gap-1">
                                    <strong class="text-dark fw-bold text-truncate" style="font-size: 0.92rem;">Grup Petugas (Lounge)</strong>
                                    <small class="text-muted flex-shrink-0" style="font-size: 10px;"><?= $loungeData['last_time'] ?></small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-1 mt-1">
                                    <small class="text-muted text-truncate fst-italic" style="font-size: 11px;">
                                        <?= Html::encode($loungeData['last_message']) ?>
                                    </small>
                                    <span class="badge bg-success text-white px-2 py-1 rounded-pill fw-bold flex-shrink-0" style="font-size: 10px;">Umum</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Direct Messages (Staf Users) -->
                    <div id="contactsContainer">
                        <?php foreach ($contacts as $c): ?>
                            <div class="contact-item p-3 border-bottom cursor-pointer transition-hover <?= ($activeContactId === (int)$c['id']) ? 'active-contact' : '' ?>" data-id="<?= $c['id'] ?>" data-name="<?= Html::encode($c['username']) ?>" data-role="<?= Html::encode($c['role_label']) ?>" data-avatar="<?= Html::encode($c['avatar']) ?>">
                                <div class="d-flex align-items-center">
                                    <div class="position-relative me-3 flex-shrink-0">
                                        <img src="<?= Html::encode($c['avatar']) ?>" alt="<?= Html::encode($c['username']) ?>" class="rounded-circle shadow-sm" style="width: 44px; height: 44px; object-fit: cover;">
                                        <span class="position-absolute rounded-circle bg-success border border-white" style="width: 10px; height: 10px; bottom: 0; right: 0;"></span>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="d-flex justify-content-between align-items-center gap-1">
                                            <strong class="text-dark fw-bold text-truncate" style="font-size: 0.92rem;"><?= Html::encode($c['username']) ?></strong>
                                            <small class="text-muted flex-shrink-0" style="font-size: 10px;"><?= $c['last_time'] ?></small>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center gap-1 mt-1">
                                            <span class="badge bg-light border text-secondary fw-bold text-truncate" style="font-size: 10px; border-radius: 6px;">
                                                <?= Html::encode($c['role_label']) ?>
                                            </span>
                                            <span class="badge bg-danger text-white rounded-pill px-2 py-1 fw-bold badge-unread-count flex-shrink-0" data-contact-id="<?= $c['id'] ?>" style="<?= ($c['unread_count'] > 0) ? '' : 'display: none;' ?>">
                                                <?= $c['unread_count'] ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </div>

            <!-- ========================================================
                 KOLOM KANAN: RUANG PERCAKAPAN AKTIF
                 ======================================================== -->
            <div class="col-12 col-md-8 col-lg-9 h-100 d-flex flex-column bg-light chat-main-col">
                
                <!-- Chat Room Header -->
                <div class="p-2 p-md-3 border-bottom bg-white d-flex align-items-center justify-content-between gap-2 shadow-xs">
                    <div class="d-flex align-items-center min-w-0">
                        <button type="button" id="btnBackToContacts" class="btn btn-sm btn-light border rounded-pill me-2 d-md-none flex-shrink-0" aria-label="Daftar Kontak">
                            <i class="fas fa-arrow-left"></i>
                        </button>
                        <img id="activeChatAvatar" src="<?= Html::encode($activeContact['avatar']) ?>" alt="Avatar" class="rounded-circle shadow-sm me-2 me-md-3 flex-shrink-0" style="width: 40px; height: 40px; object-fit: cover;">
                        <div class="min-w-0">
                            <h6 id="activeChatName" class="fw-bold text-dark m-0 text-truncate"><?= Html::encode($activeContact['username']) ?></h6>
                            <span id="activeChatRole" class="badge bg-info text-white px-2 py-1 rounded-pill fw-bold mt-1" style="font-size: 10.5px;">
                                <?= Html::encode($activeContact['role_label']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center flex-shrink-0">
                        <button type="button" id="btnRefreshChat" class="btn btn-sm btn-light border rounded-pill px-3 shadow-xs" title="Perbarui Obrolan">
                            <i class="fas fa-sync-alt me-md-1"></i> <span class="d-none d-sm-inline">Segarkan</span>
                        </button>
                    </div>
                </div>

                <!-- Chat Messages Stream -->
                <div id="chatMessagesArea" class="flex-grow-1 p-3 overflow-auto" style="overflow-y: auto; background-color: #f0f2f5;">
                    <div class="text-center py-4 text-muted small">
                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                        <div>Memuat percakapan...</div>
                    </div>
                </div>

                <!-- Chat Input Form -->
                <div class="p-2 p-md-3 border-top bg-white">
                    <form id="chatSendForm" class="d-flex align-items-center gap-2">
                        <input type="hidden" id="currentReceiverId" value="<?= $activeContactId ?>">
                        <div class="flex-grow-1">
                            <input type="text" id="chatInputMessage" class="form-control rounded-pill px-3 py-2 shadow-none" placeholder="Tuliskan pesan Anda di sini..." autocomplete="off">
                        </div>
                        <button type="submit" id="btnSendChat" class="btn btn-primary rounded-circle shadow-sm d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; min-width: 44px;" aria-label="Kirim Pesan" title="Kirim Pesan">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>

            </div>

        </div>
    </div>
</div>

<style>
    .chat-shell-card {
        height: calc(100dvh - 180px);
        min-height: 520px;
    }
    .cursor-pointer { cursor: pointer; }
    .transition-hover { transition: background-color 0.15s ease-in-out; }
    .contact-item:hover { background-color: #f8f9fa; }
    .active-contact { background-color: #e8f4fd !important; border-left: 4px solid #007bff !important; }
    
    /* Mobile WhatsApp-style single-pane switcher */
    @media (max-width: 767.98px) {
        .chat-shell-card {
            height: calc(100dvh - 145px);
            min-height: 440px;
        }
        .chat-container-wrapper:not(.mobile-show-chat) .chat-main-col {
            display: none !important;
        }
        .chat-container-wrapper.mobile-show-chat .chat-sidebar-col {
            display: none !important;
        }
        .chat-bubble {
            max-width: 86% !important;
        }
    }
    
    /* Bubble Chat Styles */
    .chat-bubble-wrapper { display: flex; margin-bottom: 14px; }
    .chat-bubble-wrapper.is-me { justify-content: flex-end; }
    .chat-bubble-wrapper.is-other { justify-content: flex-start; }
    
    .chat-bubble {
        max-width: 75%;
        padding: 10px 14px;
        border-radius: 16px;
        position: relative;
        word-wrap: break-word;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
    }
    
    .chat-bubble.bubble-me {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        color: #fff;
        border-bottom-right-radius: 4px;
    }
    
    .chat-bubble.bubble-other {
        background-color: #ffffff;
        color: #212529;
        border: 1px solid #e2e8f0;
        border-bottom-left-radius: 4px;
    }
    
    .bubble-sender-title {
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 3px;
        color: #0284c7;
    }
    
    .bubble-time {
        font-size: 10px;
        opacity: 0.8;
        margin-top: 4px;
        text-align: right;
    }
    
    .bubble-me .bubble-time { color: rgba(255,255,255,0.85); }
    .bubble-other .bubble-time { color: #6c757d; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var activeContactId = parseInt(document.getElementById('currentReceiverId').value) || 0;
    var messagesArea = document.getElementById('chatMessagesArea');
    var sendForm = document.getElementById('chatSendForm');
    var inputMessage = document.getElementById('chatInputMessage');
    var lastRenderedMsgIds = [];
    var isPolling = false;

    // URL Endpoints
    var urlGetMessages = '<?= Url::to(['chat/get-messages']) ?>';
    var urlSendMessage = '<?= Url::to(['chat/send-message']) ?>';
    var urlMarkRead = '<?= Url::to(['chat/mark-read']) ?>';
    var urlUnreadCount = '<?= Url::to(['chat/get-unread-count']) ?>';
    var csrfToken = '<?= $csrfToken ?>';

    function markAsRead(contactId) {
        if (!contactId || contactId <= 0) return;
        var fd = new FormData();
        fd.append('contact_id', contactId);
        fd.append('<?= $csrfParam ?>', csrfToken);
        fetch(urlMarkRead, {
            method: 'POST',
            body: fd,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).catch(function() {});
    }

    // 1. Fungsi Mengambil & Menampilkan Pesan
    function loadMessages(contactId, autoScroll) {
        if (typeof autoScroll === 'undefined') autoScroll = true;

        return fetch(urlGetMessages + '?contact_id=' + contactId)
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.status === 'success') {
                    renderMessages(data.messages, autoScroll);
                    if (contactId > 0 && Array.isArray(data.messages)) {
                        var hasUnreadIncoming = data.messages.some(function(m) {
                            return !m.is_me && !m.is_read;
                        });
                        if (hasUnreadIncoming) {
                            markAsRead(contactId);
                        }
                    }
                }
            })
            .catch(function(err) {
                console.error('Error fetching chat messages:', err);
            });
    }

    function escapeHtml(str) {
        if (str === null || typeof str === 'undefined') return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // 2. Render Pesan ke Layar
    function renderMessages(messages, autoScroll) {
        if (!messages || messages.length === 0) {
            messagesArea.innerHTML = '<div class="text-center py-5 text-muted">' +
                '<i class="far fa-comments fa-3x d-block mb-3 text-secondary opacity-50"></i>' +
                '<h6 class="font-weight-bold text-dark">Belum Ada Pesan</h6>' +
                '<small>Mulai percakapan dengan mengetikkan pesan di bawah ini.</small>' +
            '</div>';
            return;
        }

        var html = '';
        var currentIds = [];

        messages.forEach(function(m) {
            currentIds.push(m.id + ':' + (m.is_read ? 1 : 0));
            var bubbleClass = m.is_me ? 'is-me' : 'is-other';
            var bubbleCardClass = m.is_me ? 'bubble-me' : 'bubble-other';
            var checkIcon = m.is_me
                ? ' <i class="fas ' + (m.is_read ? 'fa-check-double text-info' : 'fa-check text-muted') + ' ms-1" style="font-size: 9px;" title="' + (m.is_read ? 'Dibaca' : 'Terkirim') + '"></i>'
                : '';

            var senderTitle = '';
            if (!m.is_me && activeContactId === 0) {
                senderTitle = '<div class="bubble-sender-title">' + escapeHtml(m.sender_name) + ' (' + escapeHtml(m.sender_role) + ')</div>';
            }

            html += '<div class="chat-bubble-wrapper ' + bubbleClass + '">' +
                '<div class="chat-bubble ' + bubbleCardClass + '">' +
                    senderTitle +
                    '<div class="bubble-text">' + m.pesan + '</div>' +
                    '<div class="bubble-time">' + escapeHtml(m.time || m.waktu || '') + checkIcon + '</div>' +
                '</div>' +
            '</div>';
        });

        // Hanya perbarui DOM jika ada perbedaan pesan (mencegah flickering)
        if (JSON.stringify(lastRenderedMsgIds) !== JSON.stringify(currentIds)) {
            messagesArea.innerHTML = html;
            lastRenderedMsgIds = currentIds;
            if (autoScroll) {
                scrollToBottom();
            }
        }
    }

    function scrollToBottom() {
        messagesArea.scrollTop = messagesArea.scrollHeight;
    }

    // 3. Kirim Pesan Baru
    sendForm.addEventListener('submit', function(e) {
        e.preventDefault();
        var text = inputMessage.value.trim();
        if (!text) return;

        var formData = new FormData();
        formData.append('receiver_id', activeContactId);
        formData.append('pesan', text);
        formData.append('<?= $csrfParam ?>', csrfToken);

        inputMessage.disabled = true;

        fetch(urlSendMessage, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(res) { return res.json(); })
        .then(function(res) {
            inputMessage.disabled = false;
            if (res.status === 'success') {
                inputMessage.value = '';
                inputMessage.focus();
                loadMessages(activeContactId, true);
            } else {
                alert(res.message || 'Gagal mengirim pesan.');
            }
        })
        .catch(function(err) {
            inputMessage.disabled = false;
            console.error('Error sending message:', err);
        });
    });

    // 4. Ganti Kontak Saat Diklik (+ switch ke ruang obrolan di mobile)
    var chatWrapper = document.getElementById('chatAppWrapper');
    var btnBackContacts = document.getElementById('btnBackToContacts');
    if (btnBackContacts && chatWrapper) {
        btnBackContacts.addEventListener('click', function() {
            chatWrapper.classList.remove('mobile-show-chat');
        });
    }

    var contactItems = document.querySelectorAll('.contact-item');
    contactItems.forEach(function(item) {
        item.addEventListener('click', function() {
            if (chatWrapper && window.innerWidth < 768) {
                chatWrapper.classList.add('mobile-show-chat');
            }
            var newId = parseInt(this.getAttribute('data-id'));
            if (newId === activeContactId) return;

            activeContactId = newId;
            document.getElementById('currentReceiverId').value = newId;

            // Update UI Sidebar Active
            contactItems.forEach(function(el) { el.classList.remove('active-contact'); });
            this.classList.add('active-contact');

            // Sembunyikan badge unread kontak ini
            var badgeEl = this.querySelector('.badge-unread-count');
            if (badgeEl) badgeEl.style.display = 'none';

            // Update Header Chat
            document.getElementById('activeChatName').textContent = this.getAttribute('data-name');
            document.getElementById('activeChatRole').textContent = this.getAttribute('data-role');
            document.getElementById('activeChatAvatar').src = this.getAttribute('data-avatar');

            // Reset cache & muat ulang
            lastRenderedMsgIds = [];
            messagesArea.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary mb-2"></div><div>Memuat percakapan...</div></div>';
            if (activeContactId > 0) {
                markAsRead(activeContactId);
            }
            loadMessages(activeContactId, true);
        });
    });

    // 5. Pencarian Kontak di Sidebar
    var searchInput = document.getElementById('contactSearchInput');
    searchInput.addEventListener('input', function() {
        var query = this.value.toLowerCase().trim();
        var contacts = document.querySelectorAll('#contactsContainer .contact-item');
        contacts.forEach(function(item) {
            var name = (item.getAttribute('data-name') || '').toLowerCase();
            var role = (item.getAttribute('data-role') || '').toLowerCase();
            if (name.indexOf(query) !== -1 || role.indexOf(query) !== -1) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });

    // 6. Tombol Refresh Manual
    document.getElementById('btnRefreshChat').addEventListener('click', function() {
        loadMessages(activeContactId, false);
    });

    // 7. Polling Rutin Setiap 8 Detik (pause saat tab hidden & cegah overlap via isPolling guard)
    function runPollTick() {
        if (document.hidden || isPolling) {
            return;
        }
        isPolling = true;
        var pMessages = loadMessages(activeContactId, false);
        var pUnread = fetch(urlUnreadCount)
            .then(function(res) { return res.json(); })
            .then(function(data) {
                var totalBadge = document.getElementById('badge-total-unread');
                if (data.total_unread > 0) {
                    totalBadge.textContent = data.total_unread + ' Baru';
                    totalBadge.style.display = 'inline-block';
                } else {
                    totalBadge.style.display = 'none';
                }

                // Perbarui badge tiap kontak
                if (data.contact_unreads) {
                    for (var contactId in data.contact_unreads) {
                        if (parseInt(contactId) !== activeContactId) {
                            var count = data.contact_unreads[contactId];
                            var el = document.querySelector('.badge-unread-count[data-contact-id="' + contactId + '"]');
                            if (el) {
                                el.textContent = count;
                                el.style.display = (count > 0) ? 'inline-block' : 'none';
                            }
                        }
                    }
                }
            })
            .catch(function() {});

        Promise.all([pMessages, pUnread]).finally(function() {
            isPolling = false;
        });
    }

    function startPolling() {
        setInterval(runPollTick, 8000);
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                runPollTick();
            }
        });
    }

    // Inisialisasi awal
    if (activeContactId > 0) {
        markAsRead(activeContactId);
    }
    loadMessages(activeContactId, true);
    startPolling();
});
</script>
