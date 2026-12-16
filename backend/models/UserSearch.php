<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\User;

/**
 * UserSearch represents the model behind the search form of `common\models\User`.
 */
class UserSearch extends User
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'unit_id', 'status', 'created_at', 'updated_at'], 'integer'],
            [['role', 'username', 'email'], 'safe'],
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
        $query = User::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'unit_id' => $this->unit_id,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        // FILTER ROLE YANG FLEKSIBEL DAN TEPAT SASARAN
        if ($this->role !== null && $this->role !== '') {
            $r = strtolower(trim((string)$this->role));
            if ($r === 'admin') {
                $query->andWhere(['role' => ['admin', '1', 'superadmin']]);
            } elseif ($r === 'keamanan') {
                $query->andWhere(['role' => ['keamanan', 'petugas_keamanan', 'kamtib']]);
            } elseif ($r === 'editor' || $r === 'editor_web') {
                $query->andWhere(['role' => ['editor', 'editor_web']]);
            } elseif ($r === 'asrama' || $r === 'petugas_asrama') {
                $query->andWhere(['role' => ['petugas_asrama', 'piket_asrama']]);
            } elseif ($r === 'dapur') {
                $query->andWhere(['role' => ['dapur']]);
            } elseif ($r === 'pengasuh') {
                $query->andWhere(['role' => ['pengasuh', 'kepala_madrasah']]);
            } elseif ($r === 'bendahara') {
                $query->andWhere(['ilike', 'role', 'bendahara']);
            } elseif ($r === 'wali' || $r === 'wali_santri' || $r === 'santri') {
                $query->andWhere(['or', ['role' => ''], ['role' => null], ['role' => 'wali_santri'], ['role' => 'santri']]);
            } else {
                $query->andWhere(['role' => $this->role]);
            }
        }

        $query->andFilterWhere(['ilike', 'username', $this->username])
            ->andFilterWhere(['ilike', 'email', $this->email]);

        return $dataProvider;
    }
}
