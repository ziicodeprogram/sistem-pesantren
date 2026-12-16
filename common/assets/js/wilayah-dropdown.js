/**
 * wilayah-dropdown.js
 * Script terpadu untuk Cascading Dropdown Wilayah Indonesia (Provinsi, Kab/Kota, Kecamatan, Desa/Kelurahan)
 * Mendukung Bootstrap 5 & Select2 dengan Dual Fallback (Local API & External CDN).
 */
(function(window, $) {
    'use strict';

    window.initWilayahCascade = function(options) {
        var provSelector = options.provinsiSelector;
        var kabSelector = options.kabupatenSelector;
        var kecSelector = options.kecamatanSelector;
        var desaSelector = options.desaSelector;
        var urls = options.urls || {};
        var fallbackBase = 'https://www.emsifa.com/api-wilayah-indonesia/api';

        var $prov = $(provSelector);
        var $kab = $(kabSelector);
        var $kec = $(kecSelector);
        var $desa = $(desaSelector);

        if (!$prov.length || !$kab.length || !$kec.length || !$desa.length) {
            console.warn('[WilayahCascade] Elemen dropdown tidak lengkap ditemukan.');
            return;
        }

        function formatTitleCase(str) {
            if (!str) return '';
            str = str.toLowerCase();
            return str.replace(/\b\w/g, function(l) { return l.toUpperCase(); })
                      .replace(/^Dki /i, 'DKI ')
                      .replace(/^Di /i, 'DI ');
        }

        function refreshSelect2($el) {
            if (typeof $.fn.select2 !== 'undefined') {
                $el.trigger('change.select2');
            }
        }

        function initSelect2IfAvailable() {
            if (typeof $.fn.select2 !== 'undefined') {
                [$prov, $kab, $kec, $desa].forEach(function($el) {
                    if (!$el.hasClass('select2-hidden-accessible')) {
                        $el.select2({
                            theme: 'bootstrap-5',
                            width: '100%',
                            placeholder: $el.find('option:first').text(),
                            allowClear: false
                        });
                    }
                });
            }
        }

        // Inisialisasi awal Select2
        initSelect2IfAvailable();

        // 1. EVENT: PROVINSI BERUBAH
        $prov.on('change', function() {
            var selectedOpt = $prov.find('option:selected');
            var provId = selectedOpt.attr('data-id');

            // Reset bawahan
            $kab.empty().append('<option value="">-- Memuat Kabupaten/Kota... --</option>').prop('disabled', true);
            $kec.empty().append('<option value="">-- Pilih Kabupaten Terlebih Dahulu --</option>').prop('disabled', true);
            $desa.empty().append('<option value="">-- Pilih Kecamatan Terlebih Dahulu --</option>').prop('disabled', true);
            refreshSelect2($kab);
            refreshSelect2($kec);
            refreshSelect2($desa);

            if (!provId) {
                $kab.empty().append('<option value="">-- Pilih Provinsi Terlebih Dahulu --</option>');
                refreshSelect2($kab);
                return;
            }

            // Fetch Regencies
            var localUrl = (urls.regencies || '') + (urls.regencies && urls.regencies.indexOf('?') !== -1 ? '&' : '?') + 'province_id=' + provId;
            var fallbackUrl = fallbackBase + '/regencies/' + provId + '.json';

            $.ajax({
                url: localUrl,
                type: 'GET',
                dataType: 'json',
                timeout: 5000
            }).done(function(data) {
                renderKabupaten(data);
            }).fail(function() {
                // Coba fallback CDN
                $.ajax({
                    url: fallbackUrl,
                    type: 'GET',
                    dataType: 'json',
                    timeout: 6000
                }).done(function(data) {
                    renderKabupaten(data);
                }).fail(function() {
                    $kab.empty().append('<option value="">-- Gagal Memuat Data --</option>');
                    refreshSelect2($kab);
                });
            });
        });

        function renderKabupaten(data) {
            $kab.empty().append('<option value="">-- Pilih Kabupaten/Kota --</option>');
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(function(item) {
                    var name = item.name ? item.name : formatTitleCase(item.raw_name || '');
                    $kab.append($('<option>', {
                        value: name,
                        text: name,
                        'data-id': item.id
                    }));
                });
                $kab.prop('disabled', false);
            } else {
                $kab.empty().append('<option value="">-- Tidak Ada Data --</option>');
            }
            refreshSelect2($kab);
        }

        // 2. EVENT: KABUPATEN / KOTA BERUBAH
        $kab.on('change', function() {
            var selectedOpt = $kab.find('option:selected');
            var regId = selectedOpt.attr('data-id');

            // Reset bawahan
            $kec.empty().append('<option value="">-- Memuat Kecamatan... --</option>').prop('disabled', true);
            $desa.empty().append('<option value="">-- Pilih Kecamatan Terlebih Dahulu --</option>').prop('disabled', true);
            refreshSelect2($kec);
            refreshSelect2($desa);

            if (!regId) {
                $kec.empty().append('<option value="">-- Pilih Kabupaten Terlebih Dahulu --</option>');
                refreshSelect2($kec);
                return;
            }

            // Fetch Districts
            var localUrl = (urls.districts || '') + (urls.districts && urls.districts.indexOf('?') !== -1 ? '&' : '?') + 'regency_id=' + regId;
            var fallbackUrl = fallbackBase + '/districts/' + regId + '.json';

            $.ajax({
                url: localUrl,
                type: 'GET',
                dataType: 'json',
                timeout: 5000
            }).done(function(data) {
                renderKecamatan(data);
            }).fail(function() {
                // Fallback CDN
                $.ajax({
                    url: fallbackUrl,
                    type: 'GET',
                    dataType: 'json',
                    timeout: 6000
                }).done(function(data) {
                    renderKecamatan(data);
                }).fail(function() {
                    $kec.empty().append('<option value="">-- Gagal Memuat Data --</option>');
                    refreshSelect2($kec);
                });
            });
        });

        function renderKecamatan(data) {
            $kec.empty().append('<option value="">-- Pilih Kecamatan --</option>');
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(function(item) {
                    var name = item.name ? item.name : formatTitleCase(item.raw_name || '');
                    $kec.append($('<option>', {
                        value: name,
                        text: name,
                        'data-id': item.id
                    }));
                });
                $kec.prop('disabled', false);
            } else {
                $kec.empty().append('<option value="">-- Tidak Ada Data --</option>');
            }
            refreshSelect2($kec);
        }

        // 3. EVENT: KECAMATAN BERUBAH
        $kec.on('change', function() {
            var selectedOpt = $kec.find('option:selected');
            var distId = selectedOpt.attr('data-id');

            // Reset bawahan
            $desa.empty().append('<option value="">-- Memuat Desa/Kelurahan... --</option>').prop('disabled', true);
            refreshSelect2($desa);

            if (!distId) {
                $desa.empty().append('<option value="">-- Pilih Kecamatan Terlebih Dahulu --</option>');
                refreshSelect2($desa);
                return;
            }

            // Fetch Villages
            var localUrl = (urls.villages || '') + (urls.villages && urls.villages.indexOf('?') !== -1 ? '&' : '?') + 'district_id=' + distId;
            var fallbackUrl = fallbackBase + '/villages/' + distId + '.json';

            $.ajax({
                url: localUrl,
                type: 'GET',
                dataType: 'json',
                timeout: 5000
            }).done(function(data) {
                renderDesa(data);
            }).fail(function() {
                // Fallback CDN
                $.ajax({
                    url: fallbackUrl,
                    type: 'GET',
                    dataType: 'json',
                    timeout: 6000
                }).done(function(data) {
                    renderDesa(data);
                }).fail(function() {
                    $desa.empty().append('<option value="">-- Gagal Memuat Data --</option>');
                    refreshSelect2($desa);
                });
            });
        });

        function renderDesa(data) {
            $desa.empty().append('<option value="">-- Pilih Desa/Kelurahan --</option>');
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(function(item) {
                    var name = item.name ? item.name : formatTitleCase(item.raw_name || '');
                    $desa.append($('<option>', {
                        value: name,
                        text: name,
                        'data-id': item.id
                    }));
                });
                $desa.prop('disabled', false);
            } else {
                $desa.empty().append('<option value="">-- Tidak Ada Data --</option>');
            }
            refreshSelect2($desa);
        }
    };
})(window, jQuery);
