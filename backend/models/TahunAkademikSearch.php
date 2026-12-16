<?php

namespace backend\models;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\TahunAkademik;
use common\models\User;

/**
 * TahunAkademikSearch represents the model behind the search form of `common\models\TahunAkademik`.
 */
class TahunAkademikSearch extends TahunAkademik
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'unit_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['nama_tahun', 'semester'], 'safe'],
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
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = TahunAkademik::find();

        // ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        if (!$isSuperadmin) {
            $userUnitId = $user->getMappedUnitId();
            if ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere([
                    'or',
                    ['unit_id' => $userUnitId],
                    ['is', 'unit_id', new \yii\db\Expression('NULL')],
                ]);
            } else {
                $query->andWhere(['is', 'unit_id', new \yii\db\Expression('NULL')]);
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'status_aktif' => $this->status_aktif,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);

        if ($isSuperadmin) {
            $query->andFilterWhere(['unit_id' => $this->unit_id]);
        }

        $query->andFilterWhere(['ilike', 'nama_tahun', $this->nama_tahun])
            ->andFilterWhere(['ilike', 'semester', $this->semester]);

        return $dataProvider;
    }
}