<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\EvaluasiDiri;
use common\models\User;

/**
 * EvaluasiDiriSearch represents the model behind the search form of `common\models\EvaluasiDiri`.
 */
class EvaluasiDiriSearch extends EvaluasiDiri
{
    public function rules()
    {
        return [
            [['id', 'guru_id', 'tahun_akademik_id', 'nilai_pedagogik', 'nilai_profesional', 'nilai_kepribadian', 'nilai_sosial', 'created_at', 'updated_at'], 'integer'],
            [['rata_rata'], 'number'],
            [['catatan'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = EvaluasiDiri::find()->joinWith(['guru']);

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
                    $query->andWhere(['evaluasi_diri.guru_id' => (int)$guruId]);
                } else {
                    $query->where('0=1');
                }
            } elseif ($user->isUnitAdmin() && ($userUnitId = $user->getMappedUnitId()) !== null && $userUnitId > 0) {
                $query->andWhere(['guru.unit_id' => (int)$userUnitId]);
            } else {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['evaluasi_diri.id' => SORT_ASC], 'desc' => ['evaluasi_diri.id' => SORT_DESC]],
                    'guru_id' => ['asc' => ['evaluasi_diri.guru_id' => SORT_ASC], 'desc' => ['evaluasi_diri.guru_id' => SORT_DESC]],
                    'tahun_akademik_id' => ['asc' => ['evaluasi_diri.tahun_akademik_id' => SORT_ASC], 'desc' => ['evaluasi_diri.tahun_akademik_id' => SORT_DESC]],
                    'nilai_pedagogik' => ['asc' => ['evaluasi_diri.nilai_pedagogik' => SORT_ASC], 'desc' => ['evaluasi_diri.nilai_pedagogik' => SORT_DESC]],
                    'nilai_profesional' => ['asc' => ['evaluasi_diri.nilai_profesional' => SORT_ASC], 'desc' => ['evaluasi_diri.nilai_profesional' => SORT_DESC]],
                    'nilai_kepribadian' => ['asc' => ['evaluasi_diri.nilai_kepribadian' => SORT_ASC], 'desc' => ['evaluasi_diri.nilai_kepribadian' => SORT_DESC]],
                    'nilai_sosial' => ['asc' => ['evaluasi_diri.nilai_sosial' => SORT_ASC], 'desc' => ['evaluasi_diri.nilai_sosial' => SORT_DESC]],
                    'rata_rata' => ['asc' => ['evaluasi_diri.rata_rata' => SORT_ASC], 'desc' => ['evaluasi_diri.rata_rata' => SORT_DESC]],
                    'created_at' => ['asc' => ['evaluasi_diri.created_at' => SORT_ASC], 'desc' => ['evaluasi_diri.created_at' => SORT_DESC]],
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'evaluasi_diri.id' => $this->id,
            'evaluasi_diri.guru_id' => $this->guru_id,
            'evaluasi_diri.tahun_akademik_id' => $this->tahun_akademik_id,
            'evaluasi_diri.nilai_pedagogik' => $this->nilai_pedagogik,
            'evaluasi_diri.nilai_profesional' => $this->nilai_profesional,
            'evaluasi_diri.nilai_kepribadian' => $this->nilai_kepribadian,
            'evaluasi_diri.nilai_sosial' => $this->nilai_sosial,
            'evaluasi_diri.rata_rata' => $this->rata_rata,
        ]);

        $query->andFilterWhere(['ilike', 'evaluasi_diri.catatan', $this->catatan]);

        return $dataProvider;
    }
}