<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\SantriPulang;

/**
 * SantriPulangSearch represents the model behind the search form of `common\models\SantriPulang`.
 */
class SantriPulangSearch extends SantriPulang
{
    public $q;
    public $filter_tab;
    public $tanggal_mulai;
    public $tanggal_selesai;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'santri_id', 'unit_id', 'kelas_id', 'petugas_id'], 'integer'],
            [['nomor_surat', 'komplek', 'kamar', 'alasan', 'nama_penjemput', 'status', 'q', 'filter_tab'], 'safe'],
            [['tanggal_pulang', 'tanggal_kembali_rencana', 'tanggal_kembali_aktual', 'tanggal_mulai', 'tanggal_selesai'], 'safe'],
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
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = SantriPulang::find()->joinWith(['santri s', 'unit u', 'kelas k']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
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

        // Filter berdasarkan Tab Cepat
        if ($this->filter_tab === 'sedang_pulang') {
            $query->andWhere(['santri_pulang.status' => SantriPulang::STATUS_SEDANG_PULANG]);
        } elseif ($this->filter_tab === 'terlambat') {
            // Sedang pulang tapi tanggal kembali rencananya sudah lewat hari ini ATAU status Terlambat
            $today = date('Y-m-d');
            $query->andWhere([
                'or',
                ['santri_pulang.status' => SantriPulang::STATUS_TERLAMBAT],
                [
                    'and',
                    ['santri_pulang.status' => SantriPulang::STATUS_SEDANG_PULANG],
                    ['<', 'santri_pulang.tanggal_kembali_rencana', $today],
                ]
            ]);
        } elseif ($this->filter_tab === 'kembali_hari_ini') {
            $today = date('Y-m-d');
            $query->andWhere([
                'santri_pulang.status' => SantriPulang::STATUS_SEDANG_PULANG,
                'santri_pulang.tanggal_kembali_rencana' => $today,
            ]);
        } elseif ($this->filter_tab === 'sudah_kembali') {
            $query->andWhere(['in', 'santri_pulang.status', [SantriPulang::STATUS_SUDAH_KEMBALI, SantriPulang::STATUS_TERLAMBAT]]);
        }

        // Pencarian Kata Kunci Universal ($q)
        if (!empty($this->q)) {
            $keyword = trim($this->q);
            $query->andWhere([
                'or',
                ['ilike', 's.nama_lengkap', $keyword],
                ['ilike', 's.nis', $keyword],
                ['ilike', 'santri_pulang.nomor_surat', $keyword],
                ['ilike', 'santri_pulang.nama_penjemput', $keyword],
                ['ilike', 'santri_pulang.keterangan', $keyword],
                ['ilike', 'santri_pulang.alasan', $keyword],
            ]);
        }

        // Filter atribut langsung
        $query->andFilterWhere([
            'santri_pulang.id' => $this->id,
            'santri_pulang.santri_id' => $this->santri_id,
            'santri_pulang.unit_id' => $this->unit_id,
            'santri_pulang.kelas_id' => $this->kelas_id,
            'santri_pulang.tanggal_pulang' => $this->tanggal_pulang,
            'santri_pulang.tanggal_kembali_rencana' => $this->tanggal_kembali_rencana,
            'santri_pulang.tanggal_kembali_aktual' => $this->tanggal_kembali_aktual,
        ]);

        $query->andFilterWhere(['ilike', 'santri_pulang.nomor_surat', $this->nomor_surat])
            ->andFilterWhere(['ilike', 'santri_pulang.komplek', $this->komplek])
            ->andFilterWhere(['ilike', 'santri_pulang.kamar', $this->kamar])
            ->andFilterWhere(['ilike', 'santri_pulang.alasan', $this->alasan])
            ->andFilterWhere(['ilike', 'santri_pulang.nama_penjemput', $this->nama_penjemput])
            ->andFilterWhere(['santri_pulang.status' => $this->status]);

        if (!empty($this->tanggal_mulai) && !empty($this->tanggal_selesai)) {
            $query->andWhere(['between', 'santri_pulang.tanggal_pulang', $this->tanggal_mulai, $this->tanggal_selesai]);
        } elseif (!empty($this->tanggal_mulai)) {
            $query->andWhere(['>=', 'santri_pulang.tanggal_pulang', $this->tanggal_mulai]);
        } elseif (!empty($this->tanggal_selesai)) {
            $query->andWhere(['<=', 'santri_pulang.tanggal_pulang', $this->tanggal_selesai]);
        }

        return $dataProvider;
    }
}
