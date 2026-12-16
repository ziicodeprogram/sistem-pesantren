<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\PelanggaranSantri;

/**
 * PelanggaranSantriSearch represents the model behind the search form of `common\models\PelanggaranSantri`.
 */
class PelanggaranSantriSearch extends PelanggaranSantri
{
    public $q;
    public $filter_tab;
    public $tanggal_mulai;
    public $tanggal_selesai;
    public $jenis_kelamin;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'santri_id', 'poin', 'petugas_id'], 'integer'],
            [['nomor_pelanggaran', 'tanggal_pelanggaran', 'waktu_pelanggaran', 'kategori_pelanggaran', 'tingkat_pelanggaran', 'judul_pelanggaran', 'keterangan', 'tindakan_hukuman', 'status_penyelesaian', 'komplek', 'kamar', 'q', 'filter_tab', 'tanggal_mulai', 'tanggal_selesai', 'jenis_kelamin'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = PelanggaranSantri::find()->joinWith(['santri']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort' => [
                'defaultOrder' => [
                    'tanggal_pelanggaran' => SORT_DESC,
                    'id' => SORT_DESC,
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Filter tab
        if (!empty($this->filter_tab)) {
            if ($this->filter_tab === 'dalam_proses') {
                $query->andWhere(['pelanggaran_santri.status_penyelesaian' => PelanggaranSantri::STATUS_DALAM_PROSES]);
            } elseif ($this->filter_tab === 'selesai') {
                $query->andWhere(['pelanggaran_santri.status_penyelesaian' => PelanggaranSantri::STATUS_SELESAI]);
            } elseif ($this->filter_tab === 'berat') {
                $query->andWhere(['pelanggaran_santri.tingkat_pelanggaran' => PelanggaranSantri::TINGKAT_BERAT]);
            } elseif ($this->filter_tab === 'hari_ini') {
                $query->andWhere(['pelanggaran_santri.tanggal_pelanggaran' => date('Y-m-d')]);
            } elseif ($this->filter_tab === 'pekan_ini') {
                $query->andWhere(['>=', 'pelanggaran_santri.tanggal_pelanggaran', date('Y-m-d', strtotime('-7 days'))]);
            }
        }

        // Global keyword search
        if (!empty($this->q)) {
            $kw = trim($this->q);
            $query->andWhere([
                'or',
                ['ilike', 'pelanggaran_santri.nomor_pelanggaran', $kw],
                ['ilike', 'pelanggaran_santri.judul_pelanggaran', $kw],
                ['ilike', 'pelanggaran_santri.keterangan', $kw],
                ['ilike', 'pelanggaran_santri.tindakan_hukuman', $kw],
                ['ilike', 'santri.nama_lengkap', $kw],
                ['ilike', 'santri.nis', $kw],
            ]);
        }

        // Specific filters
        $query->andFilterWhere(['pelanggaran_santri.santri_id' => $this->santri_id])
            ->andFilterWhere(['pelanggaran_santri.tingkat_pelanggaran' => $this->tingkat_pelanggaran])
            ->andFilterWhere(['pelanggaran_santri.kategori_pelanggaran' => $this->kategori_pelanggaran])
            ->andFilterWhere(['pelanggaran_santri.status_penyelesaian' => $this->status_penyelesaian]);

        if (!empty($this->komplek)) {
            $query->andWhere(['ilike', 'pelanggaran_santri.komplek', $this->komplek]);
        }

        if (!empty($this->jenis_kelamin)) {
            $query->andWhere(['santri.jenis_kelamin' => $this->jenis_kelamin]);
        }

        if (!empty($this->tanggal_mulai)) {
            $query->andWhere(['>=', 'pelanggaran_santri.tanggal_pelanggaran', $this->tanggal_mulai]);
        }
        if (!empty($this->tanggal_selesai)) {
            $query->andWhere(['<=', 'pelanggaran_santri.tanggal_pelanggaran', $this->tanggal_selesai]);
        }

        return $dataProvider;
    }
}
