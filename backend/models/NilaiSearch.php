<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Nilai;
use common\models\User;

/**
 * NilaiSearch represents the model behind the search form of `common\models\Nilai`.
 */
class NilaiSearch extends Nilai
{
    public function rules()
    {
        return [
            [['id', 'pengampu_id', 'santri_id', 'created_at', 'updated_at'], 'integer'],
            [['nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir'], 'number'],
            [['grade', 'keterangan'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Nilai::find()->joinWith(['pengampu']);

        // ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        if (!$user->isSuperAdmin() && !$user->isPengasuh()) {
            if ($user->isGuru()) {
                $guruId = \common\models\Guru::find()
                    ->select('id')
                    ->where(['or', ['user_id' => $user->id], ['id' => (int)$user->guru_id]])
                    ->scalar();
                if ($guruId) {
                    $query->andWhere(['pengampu.guru_id' => (int)$guruId]);
                } else {
                    $query->where('0=1');
                }
            } elseif ($user->isUnitAdmin() && ($userUnitId = $user->getMappedUnitId()) !== null && $userUnitId > 0) {
                $query->andWhere(['pengampu.unit_id' => (int)$userUnitId]);
            } else {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['nilai.id' => SORT_ASC], 'desc' => ['nilai.id' => SORT_DESC]],
                    'pengampu_id' => ['asc' => ['nilai.pengampu_id' => SORT_ASC], 'desc' => ['nilai.pengampu_id' => SORT_DESC]],
                    'santri_id' => ['asc' => ['nilai.santri_id' => SORT_ASC], 'desc' => ['nilai.santri_id' => SORT_DESC]],
                    'nilai_tugas' => ['asc' => ['nilai.nilai_tugas' => SORT_ASC], 'desc' => ['nilai.nilai_tugas' => SORT_DESC]],
                    'nilai_uts' => ['asc' => ['nilai.nilai_uts' => SORT_ASC], 'desc' => ['nilai.nilai_uts' => SORT_DESC]],
                    'nilai_uas' => ['asc' => ['nilai.nilai_uas' => SORT_ASC], 'desc' => ['nilai.nilai_uas' => SORT_DESC]],
                    'nilai_akhir' => ['asc' => ['nilai.nilai_akhir' => SORT_ASC], 'desc' => ['nilai.nilai_akhir' => SORT_DESC]],
                    'grade' => ['asc' => ['nilai.grade' => SORT_ASC], 'desc' => ['nilai.grade' => SORT_DESC]],
                    'created_at' => ['asc' => ['nilai.created_at' => SORT_ASC], 'desc' => ['nilai.created_at' => SORT_DESC]],
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'nilai.id' => $this->id,
            'nilai.pengampu_id' => $this->pengampu_id,
            'nilai.santri_id' => $this->santri_id,
            'nilai.nilai_tugas' => $this->nilai_tugas,
            'nilai.nilai_uts' => $this->nilai_uts,
            'nilai.nilai_uas' => $this->nilai_uas,
            'nilai.nilai_akhir' => $this->nilai_akhir,
        ]);

        $query->andFilterWhere(['ilike', 'nilai.grade', $this->grade])
            ->andFilterWhere(['ilike', 'nilai.keterangan', $this->keterangan]);

        return $dataProvider;
    }
}