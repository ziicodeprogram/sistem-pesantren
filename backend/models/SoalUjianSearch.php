<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\SoalUjian;

class SoalUjianSearch extends SoalUjian
{
    public $q;

    public function rules()
    {
        return [
            [['id', 'guru_id', 'unit_id', 'mata_pelajaran_id', 'kelas_id', 'tahun_akademik_id'], 'integer'],
            [['judul', 'tingkat', 'semester', 'jenis_ujian', 'status_verifikasi', 'q'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = SoalUjian::find()->with(['guru', 'unit', 'mataPelajaran', 'kelas', 'verifikator']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'waktu_unggah' => SORT_DESC,
                    'id' => SORT_DESC,
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'soal_ujian.id' => $this->id,
            'soal_ujian.guru_id' => $this->guru_id,
            'soal_ujian.unit_id' => $this->unit_id,
            'soal_ujian.mata_pelajaran_id' => $this->mata_pelajaran_id,
            'soal_ujian.kelas_id' => $this->kelas_id,
            'soal_ujian.tahun_akademik_id' => $this->tahun_akademik_id,
            'soal_ujian.tingkat' => $this->tingkat,
            'soal_ujian.semester' => $this->semester,
            'soal_ujian.jenis_ujian' => $this->jenis_ujian,
            'soal_ujian.status_verifikasi' => $this->status_verifikasi,
        ]);

        if (!empty($this->q)) {
            $query->andWhere([
                'or',
                ['ilike', 'soal_ujian.judul', $this->q],
                ['ilike', 'soal_ujian.catatan', $this->q],
                ['ilike', 'soal_ujian.file_nama_asli', $this->q],
            ]);
        }

        return $dataProvider;
    }
}
