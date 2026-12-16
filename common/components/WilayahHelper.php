<?php

namespace common\components;

use Yii;
use yii\helpers\FileHelper;

class WilayahHelper
{
    const BASE_URL = 'https://www.emsifa.com/api-wilayah-indonesia/api';

    /**
     * Cache directory path
     */
    public static function getCacheDir($sub = '')
    {
        $dir = Yii::getAlias('@common/data/wilayah');
        if ($sub) {
            $dir .= '/' . trim($sub, '/');
        }
        if (!is_dir($dir)) {
            FileHelper::createDirectory($dir, 0755, true);
        }
        return $dir;
    }

    /**
     * Format administrative area name to clean Title Case
     */
    public static function formatName($name)
    {
        $name = trim((string)$name);
        if ($name === '') return '';

        $formatted = ucwords(strtolower($name));

        // Format acronyms and special cases in Indonesian administrative names
        $replacements = [
            'Dki ' => 'DKI ',
            'Di ' => 'DI ',
            'D.i. ' => 'D.I. ',
            'D.k.i. ' => 'D.K.I. ',
        ];
        foreach ($replacements as $search => $replace) {
            if (stripos($formatted, $search) === 0) {
                $formatted = $replace . substr($formatted, strlen($search));
            }
        }

        return $formatted;
    }

    /**
     * Fetch from URL with timeout and fallback
     */
    protected static function fetchJson($url, $cacheFilePath = null)
    {
        if ($cacheFilePath && file_exists($cacheFilePath) && filesize($cacheFilePath) > 10) {
            $cached = @file_get_contents($cacheFilePath);
            $decoded = json_decode($cached, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }

        $content = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) PesantrenApp/1.0');
            SecurityHelper::applySecureCurlTls($ch);
            $res = curl_exec($ch);
            $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($http >= 200 && $http < 300 && $res) {
                $content = $res;
            }
        } else {
            // Fallback hanya bila ekstensi cURL tidak tersedia (hindari stall ganda 12 detik)
            $sslOpts = [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ];
            $caFile = SecurityHelper::getCaBundlePath();
            if ($caFile !== null) {
                $sslOpts['cafile'] = $caFile;
            }
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 6,
                    'follow_location' => 0,
                ],
                'ssl' => $sslOpts,
            ]);
            $content = @file_get_contents($url, false, $ctx);
        }

        if ($content) {
            $decoded = json_decode($content, true);
            if (is_array($decoded) && !empty($decoded)) {
                if ($cacheFilePath) {
                    $encoded = json_encode($decoded, JSON_PRETTY_PRINT);
                    if ($encoded !== false) {
                        $tmpFile = $cacheFilePath . '.' . uniqid('tmp_', true);
                        if (@file_put_contents($tmpFile, $encoded, LOCK_EX) !== false) {
                            if (!@rename($tmpFile, $cacheFilePath)) {
                                @unlink($tmpFile);
                                @file_put_contents($cacheFilePath, $encoded, LOCK_EX);
                            }
                        }
                    }
                }
                return $decoded;
            }
        }

        return [];
    }

    /**
     * Get all provinces
     */
    public static function getProvinces()
    {
        $cacheFile = self::getCacheDir() . '/provinces.json';
        $data = self::fetchJson(self::BASE_URL . '/provinces.json', $cacheFile);
        if (empty($data)) {
            $data = self::getDefaultProvinces();
        }

        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id' => (string)$item['id'],
                'name' => self::formatName($item['name']),
                'raw_name' => $item['name'],
            ];
        }

        usort($result, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return $result;
    }

    /**
     * Get regencies by province ID
     */
    public static function getRegencies($provinceId)
    {
        $provinceId = preg_replace('/[^0-9]/', '', (string)$provinceId);
        if (!$provinceId) return [];

        $cacheFile = self::getCacheDir('regencies') . '/' . $provinceId . '.json';
        $data = self::fetchJson(self::BASE_URL . '/regencies/' . $provinceId . '.json', $cacheFile);

        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id' => (string)$item['id'],
                'province_id' => (string)($item['province_id'] ?? $provinceId),
                'name' => self::formatName($item['name']),
                'raw_name' => $item['name'],
            ];
        }

        usort($result, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return $result;
    }

    /**
     * Get districts by regency ID
     */
    public static function getDistricts($regencyId)
    {
        $regencyId = preg_replace('/[^0-9]/', '', (string)$regencyId);
        if (!$regencyId) return [];

        $cacheFile = self::getCacheDir('districts') . '/' . $regencyId . '.json';
        $data = self::fetchJson(self::BASE_URL . '/districts/' . $regencyId . '.json', $cacheFile);

        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id' => (string)$item['id'],
                'regency_id' => (string)($item['regency_id'] ?? $regencyId),
                'name' => self::formatName($item['name']),
                'raw_name' => $item['name'],
            ];
        }

        usort($result, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return $result;
    }

    /**
     * Get villages by district ID
     */
    public static function getVillages($districtId)
    {
        $districtId = preg_replace('/[^0-9]/', '', (string)$districtId);
        if (!$districtId) return [];

        $cacheFile = self::getCacheDir('villages') . '/' . $districtId . '.json';
        $data = self::fetchJson(self::BASE_URL . '/villages/' . $districtId . '.json', $cacheFile);

        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id' => (string)$item['id'],
                'district_id' => (string)($item['district_id'] ?? $districtId),
                'name' => self::formatName($item['name']),
                'raw_name' => $item['name'],
            ];
        }

        usort($result, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return $result;
    }

    /**
     * Resolve hierarchical region data for a model
     * Supports Santri or PendaftaranPpdb models
     */
    public static function getHierarchyForModel($model)
    {
        $provinces = self::getProvinces();
        $provVal = trim((string)($model->provinsi ?? ''));
        $kabVal = trim((string)($model->kota_kabupaten ?? ''));
        $kecVal = trim((string)($model->kecamatan ?? ''));
        $desaVal = trim((string)($model->desa_kelurahan ?? ''));

        $selectedProvId = null;
        $selectedProvName = $provVal;
        if ($provVal !== '') {
            foreach ($provinces as $p) {
                if (strcasecmp($p['name'], $provVal) === 0 || strcasecmp($p['raw_name'], $provVal) === 0 || stripos($provVal, $p['name']) !== false || stripos($p['name'], $provVal) !== false) {
                    $selectedProvId = $p['id'];
                    $selectedProvName = $p['name'];
                    break;
                }
            }
        }

        $regencies = $selectedProvId ? self::getRegencies($selectedProvId) : [];
        $selectedRegId = null;
        $selectedRegName = $kabVal;
        if ($kabVal !== '' && !empty($regencies)) {
            $cleanKab = trim(preg_replace('/^(kabupaten|kab\.?|kota)\s+/i', '', $kabVal));
            foreach ($regencies as $r) {
                $cleanR = trim(preg_replace('/^(kabupaten|kab\.?|kota)\s+/i', '', $r['name']));
                if (strcasecmp($r['name'], $kabVal) === 0 || strcasecmp($cleanR, $cleanKab) === 0 || stripos($r['name'], $kabVal) !== false || stripos($kabVal, $r['name']) !== false) {
                    $selectedRegId = $r['id'];
                    $selectedRegName = $r['name'];
                    break;
                }
            }
        }

        $districts = $selectedRegId ? self::getDistricts($selectedRegId) : [];
        $selectedDistId = null;
        $selectedDistName = $kecVal;
        if ($kecVal !== '' && !empty($districts)) {
            $cleanKec = trim(preg_replace('/^(kecamatan|kec\.?)\s+/i', '', $kecVal));
            foreach ($districts as $d) {
                $cleanD = trim(preg_replace('/^(kecamatan|kec\.?)\s+/i', '', $d['name']));
                if (strcasecmp($d['name'], $kecVal) === 0 || strcasecmp($cleanD, $cleanKec) === 0 || stripos($d['name'], $kecVal) !== false || stripos($kecVal, $d['name']) !== false) {
                    $selectedDistId = $d['id'];
                    $selectedDistName = $d['name'];
                    break;
                }
            }
        }

        $villages = $selectedDistId ? self::getVillages($selectedDistId) : [];
        $selectedVillName = $desaVal;
        if ($desaVal !== '' && !empty($villages)) {
            $cleanDesa = trim(preg_replace('/^(desa|kelurahan|kel\.?)\s+/i', '', $desaVal));
            foreach ($villages as $v) {
                $cleanV = trim(preg_replace('/^(desa|kelurahan|kel\.?)\s+/i', '', $v['name']));
                if (strcasecmp($v['name'], $desaVal) === 0 || strcasecmp($cleanV, $cleanDesa) === 0 || stripos($v['name'], $desaVal) !== false || stripos($desaVal, $v['name']) !== false) {
                    $selectedVillName = $v['name'];
                    break;
                }
            }
        }

        return [
            'provinces' => $provinces,
            'selectedProvId' => $selectedProvId,
            'selectedProvName' => $selectedProvName,
            'regencies' => $regencies,
            'selectedRegId' => $selectedRegId,
            'selectedRegName' => $selectedRegName,
            'districts' => $districts,
            'selectedDistId' => $selectedDistId,
            'selectedDistName' => $selectedDistName,
            'villages' => $villages,
            'selectedVillName' => $selectedVillName,
        ];
    }

    /**
     * Fallback standard 34 provinces of Indonesia
     */
    public static function getDefaultProvinces()
    {
        return [
            ['id' => '11', 'name' => 'ACEH'],
            ['id' => '12', 'name' => 'SUMATERA UTARA'],
            ['id' => '13', 'name' => 'SUMATERA BARAT'],
            ['id' => '14', 'name' => 'RIAU'],
            ['id' => '15', 'name' => 'JAMBI'],
            ['id' => '16', 'name' => 'SUMATERA SELATAN'],
            ['id' => '17', 'name' => 'BENGKULU'],
            ['id' => '18', 'name' => 'LAMPUNG'],
            ['id' => '19', 'name' => 'KEPULAUAN BANGKA BELITUNG'],
            ['id' => '21', 'name' => 'KEPULAUAN RIAU'],
            ['id' => '31', 'name' => 'DKI JAKARTA'],
            ['id' => '32', 'name' => 'JAWA BARAT'],
            ['id' => '33', 'name' => 'JAWA TENGAH'],
            ['id' => '34', 'name' => 'DAERAH ISTIMEWA YOGYAKARTA'],
            ['id' => '35', 'name' => 'JAWA TIMUR'],
            ['id' => '36', 'name' => 'BANTEN'],
            ['id' => '51', 'name' => 'BALI'],
            ['id' => '52', 'name' => 'NUSA TENGGARA BARAT'],
            ['id' => '53', 'name' => 'NUSA TENGGARA TIMUR'],
            ['id' => '61', 'name' => 'KALIMANTAN BARAT'],
            ['id' => '62', 'name' => 'KALIMANTAN TENGAH'],
            ['id' => '63', 'name' => 'KALIMANTAN SELATAN'],
            ['id' => '64', 'name' => 'KALIMANTAN TIMUR'],
            ['id' => '65', 'name' => 'KALIMANTAN UTARA'],
            ['id' => '71', 'name' => 'SULAWESI UTARA'],
            ['id' => '72', 'name' => 'SULAWESI TENGAH'],
            ['id' => '73', 'name' => 'SULAWESI SELATAN'],
            ['id' => '74', 'name' => 'SULAWESI TENGGARA'],
            ['id' => '75', 'name' => 'GORONTALO'],
            ['id' => '76', 'name' => 'SULAWESI BARAT'],
            ['id' => '81', 'name' => 'MALUKU'],
            ['id' => '82', 'name' => 'MALUKU UTARA'],
            ['id' => '91', 'name' => 'PAPUA BARAT'],
            ['id' => '94', 'name' => 'PAPUA'],
        ];
    }
}
