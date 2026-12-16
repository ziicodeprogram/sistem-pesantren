<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\PesanPengaduan;

/**
 * PesanPengaduanSearch represents the model behind the search form of `common\models\PesanPengaduan`.
 */
class PesanPengaduanSearch extends PesanPengaduan
{
    public $search_keyword;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'dibalas_oleh'], 'integer'],
            [['nama', 'email', 'whatsapp', 'subjek', 'pesan', 'status', 'created_at', 'search_keyword'], 'safe'],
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
        $query = PesanPengaduan::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 15,
            ],
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_DESC,
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Direct status filter
        if (!empty($this->status) && $this->status !== 'Semua') {
            $query->andWhere(['status' => $this->status]);
        }

        // General search keyword
        if (!empty($this->search_keyword)) {
            $query->andWhere([
                'or',
                ['ilike', 'nama', $this->search_keyword],
                ['ilike', 'email', $this->search_keyword],
                ['ilike', 'whatsapp', $this->search_keyword],
                ['ilike', 'subjek', $this->search_keyword],
                ['ilike', 'pesan', $this->search_keyword],
            ]);
        }

        // Grid filters
        $query->andFilterWhere([
            'id' => $this->id,
            'dibalas_oleh' => $this->dibalas_oleh,
        ]);

        $query->andFilterWhere(['ilike', 'nama', $this->nama])
            ->andFilterWhere(['ilike', 'email', $this->email])
            ->andFilterWhere(['ilike', 'whatsapp', $this->whatsapp])
            ->andFilterWhere(['ilike', 'subjek', $this->subjek])
            ->andFilterWhere(['ilike', 'pesan', $this->pesan]);

        return $dataProvider;
    }
}
