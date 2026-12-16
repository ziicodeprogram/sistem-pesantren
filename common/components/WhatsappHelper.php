<?php
namespace common\components;

use Yii;

/**
 * Helper class for WhatsApp Gateway (Fonnte API)
 */
class WhatsappHelper
{
    /**
     * Ambil token Fonnte dari konfigurasi atau environment (tanpa fallback hardcoded)
     */
    public static function getToken()
    {
        $token = Yii::$app->params['fonnte_token'] ?? getenv('FONNTE_TOKEN') ?: '';
        return trim((string)$token);
    }

    /**
     * Normalisasi nomor telepon ke format internasional Indonesia (62xxx)
     */
    public static function normalizePhone($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', (string)$phone);
        if (empty($phone)) {
            return '';
        }
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }
        return $phone;
    }

    /**
     * Kirim pesan WhatsApp melalui Fonnte
     * @param string $target Nomor HP tujuan
     * @param string $message Isi pesan WhatsApp
     * @return array ['success' => bool, 'message' => string, 'response' => array]
     */
    public static function sendMessage($target, $message)
    {
        $cleanPhone = self::normalizePhone($target);
        if (empty($cleanPhone)) {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp tidak valid atau kosong.'
            ];
        }

        $token = self::getToken();
        if ($token === '') {
            Yii::warning('Fonnte WhatsApp token belum dikonfigurasi.', __METHOD__);
            return [
                'success' => false,
                'message' => 'Token WhatsApp gateway (FONNTE_TOKEN) belum dikonfigurasi.',
            ];
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => [
                'target' => $cleanPhone,
                'message' => $message,
                'countryCode' => '62',
            ],
            CURLOPT_HTTPHEADER => ["Authorization: {$token}"],
        ]);
        SecurityHelper::applySecureCurlTls($curl);
        
        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            Yii::error("WA Fonnte Error: " . $err, __METHOD__);
            return [
                'success' => false,
                'message' => 'Gagal koneksi ke server WA gateway: ' . $err
            ];
        }

        $json = json_decode($response, true);
        $status = $json['status'] ?? false;
        $isSuccess = ($status === true || (isset($json['status']) && $json['status'] === 'success'));
        $msg = $json['reason'] ?? ($json['detail'] ?? ($isSuccess ? 'Pesan WhatsApp berhasil dikirim.' : 'Gagal mengirim pesan via gateway.'));

        return [
            'success' => $isSuccess,
            'message' => $msg,
            'response' => $json,
            'raw' => $response
        ];
    }
}
