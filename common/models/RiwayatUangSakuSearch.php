<?php

namespace common\models;
use common\models\Santri;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\RiwayatUangSaku;

/**
 * RiwayatUangSakuSearch represents the model behind the search form of `common\models\RiwayatUangSaku`.
 */
class RiwayatUangSakuSearch extends RiwayatUangSaku
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'santri_id', 'nominal'], 'integer'],
            [['jenis_transaksi', 'keterangan', 'created_at'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = RiwayatUangSaku::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'santri_id' => $this->santri_id,
            'nominal' => $this->nominal,
            'created_at' => $this->created_at,
        ]);

        $query->andFilterWhere(['ilike', 'jenis_transaksi', $this->jenis_transaksi])
            ->andFilterWhere(['ilike', 'keterangan', $this->keterangan]);

        return $dataProvider;
    }
}
