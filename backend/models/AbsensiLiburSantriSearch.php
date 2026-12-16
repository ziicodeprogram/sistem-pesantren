<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\AbsensiLiburSantri;
use common\models\User;

/**
 * AbsensiLiburSantriSearch represents the model behind the search form of `common\models\AbsensiLiburSantri`.
 */
class AbsensiLiburSantriSearch extends AbsensiLiburSantri
{
    public $q;
    public $filter_tab;
    public $komplek;
    public $kelas_id;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'periode_libur_id', 'santri_id', 'petugas_pulang_id', 'petugas_kembali_id', 'kelas_id'], 'integer'],
            [['status_pulang', 'status_kembali', 'status_kedatangan', 'penjemput_nama', 'q', 'filter_tab', 'komplek'], 'safe'],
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
     * @param int|null $periodeId
     * @return ActiveDataProvider
     */
    public function search($params, $periodeId = null)
    {
        $query = AbsensiLiburSantri::find()->joinWith(['santri s']);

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
                    $query->andWhere(['not', ['s.kelas_madin_id' => null]]);
                } else {
                    $query->andWhere(['s.unit_id' => $userUnitId]);
                }
            } else {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_DESC,
                ],
                'attributes' => [
                    'id' => ['asc' => ['absensi_libur_santri.id' => SORT_ASC], 'desc' => ['absensi_libur_santri.id' => SORT_DESC]],
                    'status_pulang' => ['asc' => ['absensi_libur_santri.status_pulang' => SORT_ASC], 'desc' => ['absensi_libur_santri.status_pulang' => SORT_DESC]],
                    'status_kembali' => ['asc' => ['absensi_libur_santri.status_kembali' => SORT_ASC], 'desc' => ['absensi_libur_santri.status_kembali' => SORT_DESC]],
                    'status_kedatangan' => ['asc' => ['absensi_libur_santri.status_kedatangan' => SORT_ASC], 'desc' => ['absensi_libur_santri.status_kedatangan' => SORT_DESC]],
                ],
            ],
            'pagination' => [
                'pageSize' => 30,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $pId = $periodeId ?: $this->periode_libur_id;
        if (!empty($pId)) {
            $query->andWhere(['absensi_libur_santri.periode_libur_id' => $pId]);
        }

        $query->andFilterWhere([
            'absensi_libur_santri.status_pulang' => $this->status_pulang,
            'absensi_libur_santri.status_kembali' => $this->status_kembali,
            'absensi_libur_santri.status_kedatangan' => $this->status_kedatangan,
        ]);

        if (!empty($this->komplek)) {
            $query->andWhere(['s.komplek' => $this->komplek]);
        }

        if (!empty($this->kelas_id)) {
            $query->andWhere(['or', ['s.kelas_id' => $this->kelas_id], ['s.kelas_madin_id' => $this->kelas_id]]);
        }

        // Quick filter tabs
        if (!empty($this->filter_tab)) {
            if ($this->filter_tab === 'belum_pulang') {
                $query->andWhere(['absensi_libur_santri.status_pulang' => 'belum_pulang']);
            } elseif ($this->filter_tab === 'sudah_pulang') {
                $query->andWhere(['absensi_libur_santri.status_pulang' => 'sudah_pulang']);
            } elseif ($this->filter_tab === 'belum_kembali') {
                $query->andWhere([
                    'absensi_libur_santri.status_pulang' => 'sudah_pulang',
                    'absensi_libur_santri.status_kembali' => 'belum_kembali',
                ]);
            } elseif ($this->filter_tab === 'sudah_kembali') {
                $query->andWhere(['absensi_libur_santri.status_kembali' => 'sudah_kembali']);
            } elseif ($this->filter_tab === 'terlambat') {
                // Baik yang sudah balik tapi terlambat, atau yang belum balik padahal sudah lewat batas akhir libur
                $query->andWhere(['or',
                    ['absensi_libur_santri.status_kedatangan' => 'terlambat'],
                    [
                        'and',
                        ['absensi_libur_santri.status_pulang' => 'sudah_pulang'],
                        ['absensi_libur_santri.status_kembali' => 'belum_kembali'],
                        ['<', (new \yii\db\Query())->select('tanggal_selesai')->from('periode_libur')->where(['id' => $pId]), date('Y-m-d')]
                    ]
                ]);
            }
        }

        if (!empty($this->q)) {
            $query->andWhere(['or',
                ['ilike', 's.nama_lengkap', $this->q],
                ['ilike', 's.nis', $this->q],
                ['ilike', 'absensi_libur_santri.penjemput_nama', $this->q],
                ['ilike', 'absensi_libur_santri.penjemput_kontak', $this->q],
            ]);
        }

        return $dataProvider;
    }
}
