<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model untuk tabel `tahfidz_setoran` (Pencatatan Ziyadah, Deresan, dan Murojaah Santri).
 *
 * @property int $id
 * @property int $santri_id
 * @property int|null $ustadz_id
 * @property string $tanggal
 * @property string $jenis
 * @property int $juz
 * @property string $surah
 * @property int|null $ayat_mulai
 * @property int|null $ayat_selesai
 * @property string $predikat
 * @property string|null $catatan
 * @property int|null $created_by
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Santri $santri
 * @property Guru $ustadz
 * @property User $creator
 */
class TahfidzSetoran extends ActiveRecord
{
    const JENIS_ZIYADAH = 'Ziyadah';
    const JENIS_DERESAN = 'Deresan';
    const JENIS_MUROJAAH = 'Murojaah';

    const PREDIKAT_MUMTAZ = 'Mumtaz';
    const PREDIKAT_JAYYID_JIDDAN = 'Jayyid Jiddan';
    const PREDIKAT_JAYYID = 'Jayyid';
    const PREDIKAT_MAQBUL = 'Maqbul';
    const PREDIKAT_ULANG = 'Ulang';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%tahfidz_setoran}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'tanggal', 'jenis', 'juz', 'surah', 'predikat'], 'required', 'message' => '{attribute} wajib diisi.'],
            [['santri_id', 'ustadz_id', 'juz', 'ayat_mulai', 'ayat_selesai', 'created_by'], 'integer'],
            [['juz'], 'integer', 'min' => 1, 'max' => 30, 'tooSmall' => 'Juz minimal 1.', 'tooBig' => 'Juz maksimal 30.'],
            [['ayat_mulai', 'ayat_selesai'], 'integer', 'min' => 1],
            [
                ['ayat_selesai'],
                'compare',
                'compareAttribute' => 'ayat_mulai',
                'operator' => '>=',
                'type' => 'number',
                'skipOnEmpty' => true,
                'message' => 'Ayat selesai harus lebih besar atau sama dengan ayat mulai.',
            ],
            [['tanggal'], 'date', 'format' => 'php:Y-m-d'],
            [['jenis'], 'in', 'range' => array_keys(self::getJenisOptions())],
            [['predikat'], 'in', 'range' => array_keys(self::getPredikatOptions())],
            [['surah'], 'trim'],
            [['surah'], 'string', 'max' => 100],
            [['catatan'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
            [['ustadz_id'], 'exist', 'skipOnError' => true, 'targetClass' => Guru::class, 'targetAttribute' => ['ustadz_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'santri_id' => 'Santri',
            'ustadz_id' => 'Ustadz / Pembimbing',
            'tanggal' => 'Tanggal Setoran',
            'jenis' => 'Jenis Setoran',
            'juz' => 'Juz',
            'surah' => 'Nama Surah',
            'ayat_mulai' => 'Ayat Mulai',
            'ayat_selesai' => 'Ayat Selesai',
            'predikat' => 'Predikat',
            'catatan' => 'Catatan Ustadz',
            'created_by' => 'Dicatat Oleh',
            'created_at' => 'Dibuat Pada',
            'updated_at' => 'Diperbarui Pada',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        date_default_timezone_set('Asia/Jakarta');
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        if ($insert) {
            $this->created_at = $now;
            if (empty($this->created_by) && Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest) {
                $this->created_by = Yii::$app->user->id;
            }
        }
        $this->updated_at = $now;
        return true;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSantri()
    {
        return $this->hasOne(Santri::class, ['id' => 'santri_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUstadz()
    {
        return $this->hasOne(Guru::class, ['id' => 'ustadz_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCreator()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public static function getJenisOptions(): array
    {
        return [
            self::JENIS_ZIYADAH => 'Ziyadah (Hafalan Baru)',
            self::JENIS_DERESAN => 'Deresan (Setoran Lancar)',
            self::JENIS_MUROJAAH => 'Murojaah (Mengulang)',
        ];
    }

    public static function getPredikatOptions(): array
    {
        return [
            self::PREDIKAT_MUMTAZ => 'Mumtaz (Istimewa)',
            self::PREDIKAT_JAYYID_JIDDAN => 'Jayyid Jiddan (Sangat Baik)',
            self::PREDIKAT_JAYYID => 'Jayyid (Baik)',
            self::PREDIKAT_MAQBUL => 'Maqbul (Cukup)',
            self::PREDIKAT_ULANG => 'Ulang (Perlu Diulang)',
        ];
    }

    public function getJenisBadgeClass(): string
    {
        switch ($this->jenis) {
            case self::JENIS_ZIYADAH:
                return 'bg-success';
            case self::JENIS_DERESAN:
                return 'bg-primary';
            case self::JENIS_MUROJAAH:
                return 'bg-info text-dark';
            default:
                return 'bg-secondary';
        }
    }

    public function getPredikatBadgeClass(): string
    {
        switch ($this->predikat) {
            case self::PREDIKAT_MUMTAZ:
                return 'bg-success';
            case self::PREDIKAT_JAYYID_JIDDAN:
                return 'bg-primary';
            case self::PREDIKAT_JAYYID:
                return 'bg-info text-dark';
            case self::PREDIKAT_MAQBUL:
                return 'bg-warning text-dark';
            case self::PREDIKAT_ULANG:
                return 'bg-danger';
            default:
                return 'bg-secondary';
        }
    }
}
