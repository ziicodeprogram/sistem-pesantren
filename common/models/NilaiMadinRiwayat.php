<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Model untuk tabel `nilai_madin_riwayat` (Riwayat Nilai Rapor Madin per Tahun Ajaran & Semester).
 *
 * @property int $id
 * @property int $santri_id
 * @property int $tahun_ajaran_id
 * @property string $semester
 * @property string $mapel_key
 * @property int|null $nilai
 * @property int|null $updated_by
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property Santri $santri
 * @property TahunAkademik $tahunAjaran
 * @property User $updatedByUser
 */
class NilaiMadinRiwayat extends ActiveRecord
{
    const SEMESTER_GANJIL = 'Ganjil';
    const SEMESTER_GENAP = 'Genap';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%nilai_madin_riwayat}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['santri_id', 'tahun_ajaran_id', 'semester', 'mapel_key'], 'required'],
            [['santri_id', 'tahun_ajaran_id', 'nilai', 'updated_by'], 'integer'],
            [['semester'], 'in', 'range' => [self::SEMESTER_GANJIL, self::SEMESTER_GENAP]],
            [['mapel_key'], 'string', 'max' => 64],
            [['created_at', 'updated_at'], 'safe'],
            [
                ['santri_id', 'tahun_ajaran_id', 'semester', 'mapel_key'],
                'unique',
                'targetAttribute' => ['santri_id', 'tahun_ajaran_id', 'semester', 'mapel_key'],
            ],
            [['santri_id'], 'exist', 'skipOnError' => true, 'targetClass' => Santri::class, 'targetAttribute' => ['santri_id' => 'id']],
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
            'tahun_ajaran_id' => 'Tahun Ajaran',
            'semester' => 'Semester',
            'mapel_key' => 'Mata Pelajaran / Komponen',
            'nilai' => 'Nilai',
            'updated_by' => 'Diperbarui Oleh',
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
    public function getTahunAjaran()
    {
        return $this->hasOne(TahunAkademik::class, ['id' => 'tahun_ajaran_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUpdatedByUser()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    /**
     * Upsert nilai historis Madin secara atomik menggunakan PostgreSQL ON CONFLICT.
     */
    public static function upsertNilai(
        int $santriId,
        int $tahunAjaranId,
        string $semester,
        string $mapelKey,
        ?int $nilai,
        ?int $updatedBy = null
    ): bool {
        date_default_timezone_set('Asia/Jakarta');
        $now = date('Y-m-d H:i:s');
        $semesterNorm = (strcasecmp(trim($semester), self::SEMESTER_GENAP) === 0)
            ? self::SEMESTER_GENAP
            : self::SEMESTER_GANJIL;

        Yii::$app->db->createCommand(
            'INSERT INTO {{%nilai_madin_riwayat}} (santri_id, tahun_ajaran_id, semester, mapel_key, nilai, updated_by, created_at, updated_at)
             VALUES (:santri_id, :ta_id, :sem, :mkey, :nilai, :uby, :now, :now)
             ON CONFLICT (santri_id, tahun_ajaran_id, semester, mapel_key)
             DO UPDATE SET nilai = EXCLUDED.nilai, updated_by = EXCLUDED.updated_by, updated_at = EXCLUDED.updated_at',
            [
                ':santri_id' => $santriId,
                ':ta_id' => $tahunAjaranId,
                ':sem' => $semesterNorm,
                ':mkey' => $mapelKey,
                ':nilai' => $nilai,
                ':uby' => $updatedBy,
                ':now' => $now,
            ]
        )->execute();

        return true;
    }

    /**
     * Ambil map [mapel_key => nilai] untuk santri pada tahun ajaran & semester tertentu.
     */
    public static function getMapForPeriod(int $santriId, int $tahunAjaranId, string $semester): array
    {
        $semesterNorm = (strcasecmp(trim($semester), self::SEMESTER_GENAP) === 0)
            ? self::SEMESTER_GENAP
            : self::SEMESTER_GANJIL;

        $rows = self::find()
            ->select(['mapel_key', 'nilai'])
            ->where([
                'santri_id' => $santriId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'semester' => $semesterNorm,
            ])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['mapel_key']] = $row['nilai'] !== null ? (int)$row['nilai'] : null;
        }
        return $map;
    }

    /**
     * Daftar mata pelajaran Madin standar yang disimpan pada riwayat nilai.
     */
    public static function getStandardMapelLabels(): array
    {
        return [
            'nilai_tauhid' => 'Tauhid / Aqidah',
            'nilai_fiqih' => 'Fiqih',
            'nilai_akhlaq' => 'Akhlaq / Tasawuf',
            'nilai_nahwu' => 'Nahwu',
            'nilai_shorof' => 'Shorof',
            'nilai_tarikh' => 'Tarikh Islam',
            'nilai_tajwid' => 'Tajwid',
            'nilai_hadits' => 'Hadits',
            'nilai_tafsir' => 'Tafsir',
            'nilai_bahasa_arab' => 'Bahasa Arab',
            'nilai_kelancaran' => 'Kelancaran Al-Qur\'an',
            'nilai_tajwid_quran' => 'Tajwid Al-Qur\'an',
            'nilai_fashohah' => 'Fashohah Al-Qur\'an',
        ];
    }
}
