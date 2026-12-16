<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\PeriodeLibur;
use common\models\User;

/**
 * PeriodeLiburSearch represents the model behind the search form of `common\models\PeriodeLibur`.
 */
class PeriodeLiburSearch extends PeriodeLibur
{
    public $q;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'unit_id', 'status_aktif', 'kelas_id'], 'integer'],
            [['nama_libur', 'kategori', 'jenis_agenda', 'tingkat', 'tipe_off_absensi', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'q'], 'safe'],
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
        $query = PeriodeLibur::find();

        // ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isGlobalViewer = $user->isSuperAdmin() || $user->isPengasuh() || $user->isPetugasAsrama() || $user->isKeamanan();
        if (!$isGlobalViewer) {
            $userUnitId = $user->getMappedUnitId();
            $pesantrenUnitId = User::resolvePesantrenUnitId();
            if ($userUnitId !== null && $userUnitId > 0) {
                if ($userUnitId === $pesantrenUnitId) {
                    $query->andWhere(['or', ['unit_id' => $pesantrenUnitId], ['kategori' => PeriodeLibur::KATEGORI_MADIN_PONDOK]]);
                } else {
                    $query->andWhere(['unit_id' => $userUnitId]);
                }
            } else {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'tanggal_mulai' => SORT_DESC,
                    'id' => SORT_DESC,
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'kelas_id' => $this->kelas_id,
            'status_aktif' => $this->status_aktif,
        ]);

        if ($isGlobalViewer) {
            $query->andFilterWhere(['unit_id' => $this->unit_id]);
        }

        if (!empty($this->q)) {
            $query->andWhere(['or',
                ['ilike', 'nama_libur', $this->q],
                ['ilike', 'keterangan', $this->q],
            ]);
        }

        $query->andFilterWhere(['ilike', 'kategori', $this->kategori])
              ->andFilterWhere(['jenis_agenda' => $this->jenis_agenda])
              ->andFilterWhere(['tingkat' => $this->tingkat])
              ->andFilterWhere(['tipe_off_absensi' => $this->tipe_off_absensi]);

        return $dataProvider;
    }
}
