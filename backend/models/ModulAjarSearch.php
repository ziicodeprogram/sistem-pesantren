<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\ModulAjar;

class ModulAjarSearch extends ModulAjar
{
    public $q;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'guru_id', 'unit_id', 'mata_pelajaran_id', 'kelas_id', 'tahun_akademik_id'], 'integer'],
            [['judul', 'tingkat', 'semester', 'status_publikasi', 'q'], 'safe'],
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
        $query = ModulAjar::find();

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

        $query->andFilterWhere([
            'id' => $this->id,
            'guru_id' => $this->guru_id,
            'unit_id' => $this->unit_id,
            'mata_pelajaran_id' => $this->mata_pelajaran_id,
            'kelas_id' => $this->kelas_id,
            'tahun_akademik_id' => $this->tahun_akademik_id,
            'tingkat' => $this->tingkat,
            'semester' => $this->semester,
            'status_publikasi' => $this->status_publikasi,
        ]);

        if (!empty($this->q)) {
            $query->andWhere(['or',
                ['ilike', 'judul', $this->q],
                ['ilike', 'deskripsi', $this->q],
            ]);
        }

        return $dataProvider;
    }
}
