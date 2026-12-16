<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\SesiAbsensi;
use common\models\User;

/**
 * SesiAbsensiSearch represents the model behind the search form of `common\models\SesiAbsensi`.
 */
class SesiAbsensiSearch extends SesiAbsensi
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'unit_id', 'pengampu_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['nama_sesi', 'kategori', 'komplek_target', 'tanggal', 'waktu_mulai', 'waktu_selesai'], 'safe'],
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
    public function search($params)
    {
        $query = SesiAbsensi::find();

        // ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        $userUnitId = $user->getMappedUnitId();
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        if (!$isSuperadmin) {
            if ($user->isPetugasAsrama() || $user->isDapur() || $user->isKeamanan()) {
                $query->andWhere(['kategori' => ['Makan', 'Jamaah', 'makan', 'jamaah']]);
            } elseif ($userUnitId === $pesantrenUnitId || in_array($user->getRoleLower(), ['admin_pondok', 'admin_madin'], true)) {
                $query->andWhere(['or',
                    ['unit_id' => $pesantrenUnitId],
                    ['kategori' => ['Makan', 'Jamaah', 'Pesantren', 'Kajian']],
                ]);
            } elseif ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere(['unit_id' => $userUnitId]);
            } else {
                $query->where('0=1');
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

        $query->andFilterWhere(['ilike', 'nama_sesi', $this->nama_sesi])
            ->andFilterWhere(['ilike', 'kategori', $this->kategori])
            ->andFilterWhere(['ilike', 'komplek_target', $this->komplek_target]);

        return $dataProvider;
    }
}
