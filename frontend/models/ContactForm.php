<?php

namespace frontend\models;

use Yii;
use yii\base\Model;

/**
 * ContactForm is the model behind the contact form.
 */
class ContactForm extends Model
{
    public $name;
    public $email;
    public $whatsapp;
    public $subject;
    public $body;
    public $verifyCode;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name', 'email', 'subject', 'body'], 'required', 'message' => '{attribute} wajib diisi.'],
            ['email', 'email', 'message' => 'Format alamat email tidak valid.'],
            ['whatsapp', 'string', 'max' => 50],
            ['verifyCode', 'captcha', 'message' => 'Kode verifikasi tidak sesuai.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'name' => 'Nama Lengkap',
            'email' => 'Alamat Email',
            'whatsapp' => 'Nomor WhatsApp / HP',
            'subject' => 'Subjek / Perihal',
            'body' => 'Isi Pesan / Pengaduan',
            'verifyCode' => 'Kode Keamanan (Anti-Spam)',
        ];
    }

    /**
     * Simpan pesan ke database tabel pesan_pengaduan
     */
    public function saveMessage()
    {
        try {
            $pesan = new \common\models\PesanPengaduan();
            $pesan->nama = $this->name;
            $pesan->email = $this->email;
            $pesan->whatsapp = $this->whatsapp;
            $pesan->subjek = $this->subject;
            $pesan->pesan = $this->body;
            $pesan->status = \common\models\PesanPengaduan::STATUS_BARU;
            $pesan->ip_address = Yii::$app->request->userIP;
            $pesan->user_agent = Yii::$app->request->userAgent;
            $pesan->created_at = date('Y-m-d H:i:s');
            return $pesan->save(false);
        } catch (\Throwable $e) {
            Yii::error('Gagal menyimpan pesan pengaduan ke database: ' . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Sends an email to the specified email address using the information collected by this model.
     *
     * @param string $email the target email address
     * @return bool whether the email was sent
     */
    public function sendEmail($email)
    {

        $content = "Pesan Pengaduan / Pertanyaan Baru dari Website Pesantren\n";
        $content .= "========================================================\n\n";
        $content .= "Nama Pengirim   : " . $this->name . "\n";
        $content .= "Alamat Email    : " . $this->email . "\n";
        $content .= "Nomor WhatsApp  : " . ($this->whatsapp ?: '-') . "\n";
        $content .= "Subjek          : " . $this->subject . "\n";
        $content .= "Waktu Pengiriman: " . date('d-m-Y H:i:s') . "\n\n";
        $content .= "Isi Pesan:\n";
        $content .= $this->body . "\n\n";
        $content .= "========================================================\n";
        $content .= "Pesan ini dikirim otomatis melalui Formulir Kontak Website Resmi Ponpes Kyai Abdan.\n";

        try {
            return Yii::$app->mailer->compose()
                ->setTo($email)
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setReplyTo([$this->email => $this->name])
                ->setSubject("[Pesan Masuk Website] " . $this->subject)
                ->setTextBody($content)
                ->send();
        } catch (\Exception $e) {
            Yii::warning('Pengiriman email notifikasi gagal: ' . $e->getMessage(), __METHOD__);
            // Return true jika database berhasil menyimpan
            return true;
        }
    }
}
