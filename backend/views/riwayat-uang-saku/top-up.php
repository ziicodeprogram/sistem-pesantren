<?php
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$this->title = 'Top-Up Saldo Uang Saku';
$this->params['breadcrumbs'][] = ['label' => 'Uang Saku', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$urlCariSantri = Url::to(['cari-santri']);
$totalSantriAktif = (int)\common\models\Santri::find()->where(['status_aktif' => 1])->count();
?>

<style>
.tu-shell .tu-input {
    font: inherit;
    font-size: max(1rem, 1em);
    min-height: 48px;
    border-radius: 10px;
    border: 1.5px solid #cbd5e1;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.tu-shell .tu-input:focus-visible {
    outline: 3px solid rgba(37, 99, 235, 0.25);
    outline-offset: 1px;
    border-color: #2563eb;
    box-shadow: none;
}
.tu-shell .tu-input:is(:user-invalid, .tu-invalid) {
    border-color: #dc2626;
    background-color: #fef2f2;
}
.tu-error-msg {
    display: none;
    color: #dc2626;
    font-size: 0.82rem;
    font-weight: 600;
    margin-top: 0.35rem;
}
.tu-error-msg.is-visible {
    display: block;
}
.tu-combobox-wrap {
    position: relative;
}
.tu-search-icon {
    position: absolute;
    inset-inline-start: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    pointer-events: none;
}
.tu-search-input {
    padding-inline-start: 40px !important;
    padding-inline-end: 44px !important;
}
.tu-clear-btn {
    position: absolute;
    inset-inline-end: 8px;
    top: 50%;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: #64748b;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.tu-clear-btn:hover,
.tu-clear-btn:focus-visible {
    background: #f1f5f9;
    color: #0f172a;
}
.tu-clear-btn.is-visible {
    display: inline-flex;
}
.tu-listbox {
    position: absolute;
    z-index: 1050;
    left: 0;
    right: 0;
    top: calc(100% + 4px);
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 12px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.14);
    max-height: 290px;
    overflow-y: auto;
    padding: 6px;
    margin: 0;
    list-style: none;
    display: none;
}
.tu-listbox.is-open {
    display: block;
}
.tu-option {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    min-height: 48px;
    border-radius: 8px;
    cursor: pointer;
    border: 1px solid transparent;
}
.tu-option:hover,
.tu-option.is-active {
    background: #eff6ff;
    border-color: #bfdbfe;
}
.tu-option-name {
    font-weight: 700;
    color: #0f172a;
    font-size: 0.94rem;
    line-height: 1.25;
}
.tu-option-meta {
    font-size: 0.78rem;
    color: #64748b;
    margin-top: 2px;
}
.tu-option-saldo {
    font-size: 0.8rem;
    font-weight: 700;
    color: #047857;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    padding: 3px 9px;
    border-radius: 999px;
    white-space: nowrap;
}
.tu-empty-state {
    padding: 14px 12px;
    text-align: center;
    color: #64748b;
    font-size: 0.85rem;
}
.tu-selected-card {
    display: none;
    background: linear-gradient(135deg, #f0fdf4 0%, #eff6ff 100%);
    border: 1.5px solid #86efac;
    border-radius: 12px;
    padding: 12px 14px;
    margin-top: 10px;
}
.tu-selected-card.is-visible {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.tu-chip-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.tu-chip {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #1e293b;
    border-radius: 999px;
    padding: 6px 12px;
    min-height: 36px;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tu-chip:hover,
.tu-chip:focus-visible {
    background: #eff6ff;
    border-color: #2563eb;
    color: #1d4ed8;
}
.tu-preview-bar {
    display: none;
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px dashed #94a3b8;
    font-size: 0.85rem;
}
.tu-preview-bar.is-visible {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.tu-visually-hidden:where(:not(:focus-within, :active)) {
    position: absolute !important;
    clip-path: inset(50%) !important;
    overflow: hidden !important;
    width: 1px !important;
    height: 1px !important;
    margin: -1px !important;
    padding: 0 !important;
    border: 0 !important;
    white-space: nowrap !important;
}
@media (pointer: coarse) {
    .tu-shell .tu-input,
    .tu-option {
        min-height: 52px;
    }
    .tu-chip {
        min-height: 42px;
        padding: 8px 14px;
    }
}
</style>

<div class="riwayat-uang-saku-topup tu-shell">
    <div id="tuLiveAnnouncer" class="tu-visually-hidden" aria-live="polite" aria-atomic="true"></div>

    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-7">

            <div class="card card-outline card-primary shadow-lg" style="border-radius: 14px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title font-weight-bold text-dark mb-0" id="tuFormHeading">
                        <i class="fas fa-donate text-primary mr-2" aria-hidden="true"></i> Pengisian Saldo Uang Saku
                    </h3>
                    <span class="badge badge-light border px-2 py-1 text-muted">
                        <i class="fas fa-users text-primary mr-1" aria-hidden="true"></i> <?= number_format($totalSantriAktif, 0, ',', '.') ?> Santri Aktif
                    </span>
                </div>

                <?php $form = ActiveForm::begin([
                    'id' => 'form-topup-saldo',
                    'options' => [
                        'autocomplete' => 'off',
                        'aria-labelledby' => 'tuFormHeading',
                    ],
                ]); ?>

                <div class="card-body p-4">

                    <div class="alert alert-primary text-sm shadow-sm mb-4" style="border-radius: 10px;">
                        <i class="fas fa-info-circle mr-1" aria-hidden="true"></i> <b>Info Bendahara:</b><br>
                        Ketik <b>Nama Santri, NIS, NISN, atau Barcode</b> pada kolom pencarian di bawah ini, pilih santri dari hasil pencarian, lalu masukkan nominal setoran tunai. Saldo bertambah secara <em>real-time</em>.
                    </div>

                    <!-- 1. KOLOM PENCARIAN NAMA SANTRI (LIVE SEARCH COMBOBOX) -->
                    <div class="form-group mb-4">
                        <label for="tu-santri-search" class="text-secondary small font-weight-bold d-block mb-1">
                            CARI NAMA / NIS / BARCODE SANTRI <span class="text-danger" aria-hidden="true">*</span>
                        </label>

                        <input type="hidden" id="tu-santri-id" name="santri_id" value="">

                        <div class="tu-combobox-wrap">
                            <i class="fas fa-search tu-search-icon" aria-hidden="true"></i>
                            <input
                                type="search"
                                id="tu-santri-search"
                                class="form-control tu-input tu-search-input font-weight-bold"
                                placeholder="Ketik nama santri, NIS, atau scan barcode..."
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="tu-santri-listbox"
                                aria-invalid="false"
                                aria-describedby="tu-santri-help"
                                data-error="tu-santri-error"
                                autocomplete="off"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                enterkeyhint="next"
                                required
                            >
                            <button type="button" id="tu-clear-search" class="tu-clear-btn" aria-label="Hapus pencarian santri" title="Bersihkan">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>

                            <ul id="tu-santri-listbox" class="tu-listbox" role="listbox" aria-label="Daftar hasil pencarian santri"></ul>
                        </div>

                        <small id="tu-santri-help" class="form-text text-muted mt-1">
                            Gunakan tombol panah atas/bawah dan <kbd>Enter</kbd> atau klik langsung nama santri pada daftar.
                        </small>
                        <div id="tu-santri-error" class="tu-error-msg">
                            <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i> Silakan cari dan pilih salah satu santri dari daftar terlebih dahulu.
                        </div>

                        <!-- Kartu Ringkasan Santri Terpilih -->
                        <div id="tu-selected-card" class="tu-selected-card" role="status">
                            <div>
                                <div class="small text-success font-weight-bold text-uppercase" style="letter-spacing: 0.04em;">
                                    <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Santri Terpilih
                                </div>
                                <div id="tu-selected-name" class="font-weight-bold text-dark" style="font-size: 1.02rem;"></div>
                                <div id="tu-selected-meta" class="small text-muted"></div>
                            </div>
                            <div class="text-right">
                                <div class="small text-muted">Saldo Saat Ini</div>
                                <div id="tu-selected-saldo" class="font-weight-bold text-success" style="font-size: 1.08rem;"></div>
                                <button type="button" id="tu-change-santri" class="btn btn-xs btn-outline-secondary rounded-pill mt-1 px-2">
                                    <i class="fas fa-exchange-alt mr-1" aria-hidden="true"></i> Ganti Santri
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 2. NOMINAL ISI SALDO -->
                    <div class="form-group mb-4">
                        <label for="tu-nominal" class="text-secondary small font-weight-bold d-block mb-1">
                            NOMINAL ISI SALDO (RP) <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold bg-primary text-white" style="border-top-left-radius: 10px; border-bottom-left-radius: 10px;">Rp</span>
                            </div>
                            <input
                                type="text"
                                id="tu-nominal"
                                name="nominal"
                                class="form-control tu-input font-weight-bold text-primary"
                                style="border-top-left-radius: 0; border-bottom-left-radius: 0; font-size: 1.15rem;"
                                placeholder="Contoh: 50000"
                                inputmode="numeric"
                                pattern="[0-9\.,]+"
                                enterkeyhint="next"
                                aria-invalid="false"
                                data-error="tu-nominal-error"
                                required
                            >
                        </div>
                        <div id="tu-nominal-error" class="tu-error-msg">
                            <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i> Masukkan nominal angka lebih dari Rp 0.
                        </div>

                        <div class="tu-chip-row" aria-label="Pilihan cepat nominal top-up">
                            <button type="button" class="tu-chip" data-nominal="10000">+ Rp 10.000</button>
                            <button type="button" class="tu-chip" data-nominal="20000">+ Rp 20.000</button>
                            <button type="button" class="tu-chip" data-nominal="50000">+ Rp 50.000</button>
                            <button type="button" class="tu-chip" data-nominal="100000">+ Rp 100.000</button>
                            <button type="button" class="tu-chip" data-nominal="200000">+ Rp 200.000</button>
                        </div>

                        <div id="tu-preview-bar" class="tu-preview-bar">
                            <span class="text-muted"><i class="fas fa-calculator mr-1 text-primary" aria-hidden="true"></i> Estimasi Total Saldo Setelah Top-Up:</span>
                            <strong id="tu-preview-total" class="text-success" style="font-size: 1rem;">Rp 0</strong>
                        </div>
                    </div>

                    <!-- 3. KETERANGAN -->
                    <div class="form-group mb-2">
                        <label for="tu-keterangan" class="text-secondary small font-weight-bold d-block mb-1">
                            KETERANGAN / CATATAN (OPSIONAL)
                        </label>
                        <?= Html::textInput('keterangan', 'Top-Up Tunai Kasir', [
                            'id' => 'tu-keterangan',
                            'class' => 'form-control tu-input',
                            'placeholder' => 'Cth: Dititipkan lewat wali kelas / bayar cash',
                            'enterkeyhint' => 'done',
                            'maxlength' => 255,
                        ]) ?>
                    </div>

                </div>

                <div class="card-footer bg-light border-0 d-flex justify-content-between align-items-center flex-wrap gap-2 p-3" style="border-bottom-left-radius: 14px; border-bottom-right-radius: 14px;">
                    <?= Html::a('<i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Batal', ['index'], ['class' => 'btn btn-default rounded-pill px-4 font-weight-bold']) ?>
                    <button type="submit" id="tu-submit-btn" class="btn btn-primary rounded-pill px-5 font-weight-bold shadow-sm">
                        <i class="fas fa-bolt mr-1" aria-hidden="true"></i> Suntik Saldo Sekarang
                    </button>
                </div>

                <?php ActiveForm::end(); ?>
            </div>

        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const SEARCH_URL = <?= Json::htmlEncode($urlCariSantri) ?>;

    const form = document.getElementById('form-topup-saldo');
    const searchInput = document.getElementById('tu-santri-search');
    const hiddenSantriId = document.getElementById('tu-santri-id');
    const clearBtn = document.getElementById('tu-clear-search');
    const listbox = document.getElementById('tu-santri-listbox');
    const selectedCard = document.getElementById('tu-selected-card');
    const selectedName = document.getElementById('tu-selected-name');
    const selectedMeta = document.getElementById('tu-selected-meta');
    const selectedSaldo = document.getElementById('tu-selected-saldo');
    const changeBtn = document.getElementById('tu-change-santri');
    const nominalInput = document.getElementById('tu-nominal');
    const previewBar = document.getElementById('tu-preview-bar');
    const previewTotal = document.getElementById('tu-preview-total');
    const submitBtn = document.getElementById('tu-submit-btn');
    const announcer = document.getElementById('tuLiveAnnouncer');

    let items = [];
    let activeIndex = -1;
    let selectedSantri = null;
    let debounceTimer = null;
    let announceTimer = null;
    let activeController = null;
    let isSubmitting = false;

    const formatRp = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    const parseNominal = (raw) => {
        const digits = String(raw || '').replace(/[^0-9]/g, '');
        return digits === '' ? 0 : parseInt(digits, 10);
    };

    const announce = (msg) => {
        clearTimeout(announceTimer);
        announcer.textContent = '';
        announceTimer = setTimeout(() => { announcer.textContent = msg; }, 120);
    };

    const setFieldError = (inputEl, hasError, doAnnounce = false) => {
        const errorId = inputEl.dataset.error;
        const errorEl = errorId ? document.getElementById(errorId) : null;
        inputEl.setAttribute('aria-invalid', hasError ? 'true' : 'false');
        inputEl.classList.toggle('tu-invalid', hasError);

        if (errorEl) {
            errorEl.classList.toggle('is-visible', hasError);
            const ids = (inputEl.getAttribute('aria-describedby') || '')
                .split(/\s+/)
                .filter((id) => id && id !== errorId);
            if (hasError) ids.push(errorId);
            if (ids.length) inputEl.setAttribute('aria-describedby', ids.join(' '));
            else inputEl.removeAttribute('aria-describedby');

            if (hasError && doAnnounce) {
                announce(errorEl.textContent.trim());
            }
        }
    };

    const updatePreview = () => {
        const nom = parseNominal(nominalInput.value);
        if (selectedSantri && nom > 0) {
            previewTotal.textContent = formatRp(selectedSantri.saldo_uang_saku + nom);
            previewBar.classList.add('is-visible');
        } else {
            previewBar.classList.remove('is-visible');
        }
    };

    const closeListbox = () => {
        listbox.classList.remove('is-open');
        searchInput.setAttribute('aria-expanded', 'false');
        searchInput.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    };

    const selectSantri = (santri) => {
        selectedSantri = santri;
        hiddenSantriId.value = String(santri.id);
        searchInput.value = santri.nama_lengkap + ' (NIS: ' + santri.nis + ')';
        clearBtn.classList.add('is-visible');

        selectedName.textContent = santri.nama_lengkap;
        const metaParts = ['NIS: ' + santri.nis];
        if (santri.kelas_info) metaParts.push(santri.kelas_info);
        if (santri.komplek) metaParts.push('Komplek ' + santri.komplek);
        selectedMeta.textContent = metaParts.join(' • ');
        selectedSaldo.textContent = formatRp(santri.saldo_uang_saku);
        selectedCard.classList.add('is-visible');

        setFieldError(searchInput, false);
        closeListbox();
        updatePreview();
        nominalInput.focus();
    };

    const clearSelection = (focusSearch = true) => {
        selectedSantri = null;
        hiddenSantriId.value = '';
        searchInput.value = '';
        clearBtn.classList.remove('is-visible');
        selectedCard.classList.remove('is-visible');
        updatePreview();
        if (focusSearch) {
            searchInput.focus();
            fetchSantri('');
        }
    };

    const highlightOption = (idx) => {
        const opts = listbox.querySelectorAll('.tu-option');
        opts.forEach((o, i) => {
            const isAct = i === idx;
            o.classList.toggle('is-active', isAct);
            o.setAttribute('aria-selected', isAct ? 'true' : 'false');
            if (isAct) {
                searchInput.setAttribute('aria-activedescendant', o.id);
                o.scrollIntoView({ block: 'nearest' });
            }
        });
    };

    const renderList = (list, query) => {
        listbox.textContent = '';
        activeIndex = -1;

        if (!list.length) {
            const li = document.createElement('li');
            li.className = 'tu-empty-state';
            li.textContent = query
                ? 'Tidak ada santri aktif yang cocok dengan "' + query + '".'
                : 'Belum ada data santri aktif.';
            listbox.appendChild(li);
        } else {
            list.forEach((s, idx) => {
                const li = document.createElement('li');
                li.className = 'tu-option';
                li.id = 'tu-opt-' + s.id;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');

                const left = document.createElement('div');
                const nameEl = document.createElement('div');
                nameEl.className = 'tu-option-name';
                nameEl.textContent = s.nama_lengkap;

                const metaEl = document.createElement('div');
                metaEl.className = 'tu-option-meta';
                const parts = ['NIS: ' + s.nis];
                if (s.kelas_info) parts.push(s.kelas_info);
                if (s.komplek) parts.push('Komplek ' + s.komplek);
                metaEl.textContent = parts.join(' • ');

                left.appendChild(nameEl);
                left.appendChild(metaEl);

                const right = document.createElement('span');
                right.className = 'tu-option-saldo';
                right.textContent = formatRp(s.saldo_uang_saku);

                li.appendChild(left);
                li.appendChild(right);

                li.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectSantri(s);
                });
                li.addEventListener('mouseenter', () => {
                    activeIndex = idx;
                    highlightOption(activeIndex);
                });

                listbox.appendChild(li);
            });
        }

        listbox.classList.add('is-open');
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const fetchSantri = (query) => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const sep = SEARCH_URL.indexOf('?') === -1 ? '?' : '&';
        const url = SEARCH_URL + sep + 'q=' + encodeURIComponent(query);

        fetch(url, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal,
        })
            .then((r) => (r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status))))
            .then((data) => {
                items = Array.isArray(data.items) ? data.items : [];
                renderList(items, query);
            })
            .catch((err) => {
                if (err.name !== 'AbortError') {
                    listbox.textContent = '';
                    const li = document.createElement('li');
                    li.className = 'tu-empty-state text-danger';
                    li.textContent = 'Gagal memuat data santri. Coba ketik ulang.';
                    listbox.appendChild(li);
                    listbox.classList.add('is-open');
                }
            });
    };

    searchInput.addEventListener('focus', () => {
        if (!selectedSantri) {
            fetchSantri(searchInput.value.trim());
        }
    });

    searchInput.addEventListener('input', () => {
        const val = searchInput.value;
        clearBtn.classList.toggle('is-visible', val.length > 0);
        if (selectedSantri) {
            selectedSantri = null;
            hiddenSantriId.value = '';
            selectedCard.classList.remove('is-visible');
            updatePreview();
        }
        setFieldError(searchInput, false);
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchSantri(val.trim()), 180);
    });

    searchInput.addEventListener('keydown', (e) => {
        if (e.isComposing) return;
        const isOpen = listbox.classList.contains('is-open');

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) {
                fetchSantri(searchInput.value.trim());
                return;
            }
            if (items.length) {
                activeIndex = (activeIndex + 1) % items.length;
                highlightOption(activeIndex);
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (isOpen && items.length) {
                activeIndex = activeIndex <= 0 ? items.length - 1 : activeIndex - 1;
                highlightOption(activeIndex);
            }
        } else if (e.key === 'Enter' && isOpen) {
            if (items.length > 0) {
                e.preventDefault();
                const pick = activeIndex >= 0 ? items[activeIndex] : items[0];
                if (pick) selectSantri(pick);
            }
        } else if (e.key === 'Escape') {
            closeListbox();
        }
    });

    searchInput.addEventListener('blur', () => {
        setTimeout(() => {
            closeListbox();
            if (searchInput.value.trim() !== '' && !hiddenSantriId.value) {
                setFieldError(searchInput, true, true);
            }
        }, 150);
    });

    clearBtn.addEventListener('click', () => clearSelection(true));
    changeBtn.addEventListener('click', () => clearSelection(true));

    // Nominal input formatting & quick chips
    nominalInput.addEventListener('input', () => {
        const num = parseNominal(nominalInput.value);
        nominalInput.value = num > 0 ? num.toLocaleString('id-ID') : '';
        if (num > 0) setFieldError(nominalInput, false);
        updatePreview();
    });

    nominalInput.addEventListener('blur', () => {
        if (nominalInput.value.trim() !== '' && parseNominal(nominalInput.value) < 1) {
            setFieldError(nominalInput, true, true);
        }
    });

    document.querySelectorAll('.tu-chip').forEach((btn) => {
        btn.addEventListener('click', () => {
            const addVal = parseInt(btn.dataset.nominal || '0', 10);
            const curVal = parseNominal(nominalInput.value);
            const nextVal = curVal + addVal;
            nominalInput.value = nextVal.toLocaleString('id-ID');
            setFieldError(nominalInput, false);
            updatePreview();
            nominalInput.focus();
        });
    });

    // Final form validation & double-submit protection
    form.addEventListener('submit', (e) => {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }

        let firstInvalid = null;
        if (!hiddenSantriId.value || !selectedSantri) {
            setFieldError(searchInput, true, false);
            firstInvalid = searchInput;
        } else {
            setFieldError(searchInput, false);
        }

        const nom = parseNominal(nominalInput.value);
        if (nom < 1) {
            setFieldError(nominalInput, true, false);
            if (!firstInvalid) firstInvalid = nominalInput;
        } else {
            setFieldError(nominalInput, false);
        }

        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.focus();
            announce('Mohon periksa kembali santri yang dipilih dan nominal top-up.');
            return;
        }

        const ok = window.confirm(
            'Konfirmasi Top-Up Saldo Uang Saku:\n\n' +
            'Santri : ' + selectedSantri.nama_lengkap + ' (NIS: ' + selectedSantri.nis + ')\n' +
            'Nominal: ' + formatRp(nom) + '\n' +
            'Estimasi Total Saldo: ' + formatRp(selectedSantri.saldo_uang_saku + nom) + '\n\n' +
            'Apakah nominal pengisian sudah sesuai?'
        );
        if (!ok) {
            e.preventDefault();
            return;
        }

        isSubmitting = true;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Memproses...';
    });
})();
</script>
