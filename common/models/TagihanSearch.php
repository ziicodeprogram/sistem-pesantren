<?php

namespace common\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Tagihan;
use common\models\Santri;
use common\models\User;

class TagihanSearch extends Tagihan
{
    public function rules()
    {
        return [
            [['id', 'santri_id'], 'integer'],
            [['jenis_tagihan', 'jatuh_tempo', 'status_tagihan', 'keterangan', 'created_at'], 'safe'],
            [['nominal'], 'number'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params, $formName = null)
    {
        // Join dengan tabel santri
        $query = Tagihan::find()->joinWith('santri');

        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperAdmin     = $user->isSuperAdmin() || $user->isPengasuh();
        $isBendaharaPusat = $user->isBendaharaPusat();
        $isGuru           = $user->isGuru();
        $isUnitAdmin      = $user->isUnitAdmin();
        $isBendaharaUnit  = $user->isBendaharaUnit();

        // =====================================================================
        // FIREWALL 1: WALI SANTRI / NON-STAFF
        // =====================================================================
        if (!$isSuperAdmin && !$isUnitAdmin && !$isGuru && !$isBendaharaPusat && !$isBendaharaUnit) {
            $santri = Santri::findByUser($user);
            if ($santri) {
                $query->andWhere(['tagihan.santri_id' => $santri->id]);
            } else {
                $query->andWhere('0=1');
            }
        } elseif ($isUnitAdmin || $isBendaharaUnit) {
            // =====================================================================
            // FIREWALL 2: FILTER UNIT & PONDOK (PostgreSQL ilike / not ilike)
            // =====================================================================
            $unitId = $user->getMappedUnitId();
            $pesantrenUnitId = User::resolvePesantrenUnitId();

            if ($unitId === $pesantrenUnitId) {
                $query->andWhere([
                    'or',
                    ['santri.unit_id' => $pesantrenUnitId],
                    ['ilike', 'tagihan.jenis_tagihan', 'MADIN'],
                    ['ilike', 'tagihan.jenis_tagihan', 'PONDOK'],
                    ['ilike', 'tagihan.jenis_tagihan', 'PESANTREN'],
                    ['ilike', 'tagihan.jenis_tagihan', 'DINIYAH'],
                    ['ilike', 'tagihan.jenis_tagihan', 'ASRAMA'],
                    ['ilike', 'tagihan.jenis_tagihan', 'TOP'],
                    ['ilike', 'tagihan.jenis_tagihan', 'SAKU'],
                    ['ilike', 'tagihan.jenis_tagihan', 'SALDO'],
                    ['ilike', 'tagihan.jenis_tagihan', 'DEPOSIT'],
                    ['ilike', 'tagihan.keterangan', 'MADIN'],
                ]);
            } elseif ($unitId !== null && $unitId > 0) {
                $query->andWhere(['santri.unit_id' => $unitId]);
                $query->andWhere([
                    'and',
                    ['not ilike', 'tagihan.jenis_tagihan', 'MADIN'],
                    ['not ilike', 'tagihan.jenis_tagihan', 'PONDOK'],
                    ['not ilike', 'tagihan.jenis_tagihan', 'TOP'],
                    ['not ilike', 'tagihan.jenis_tagihan', 'SAKU'],
                    ['not ilike', 'tagihan.jenis_tagihan', 'SALDO'],
                    ['not ilike', 'tagihan.jenis_tagihan', 'DEPOSIT'],
                ]);
            } else {
                $query->where('0=1');
            }
        }

        // PENANGKAP FILTER KELAS (Validasi integer ketat untuk mencegah PostgreSQL error)
        if (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request) {
            $rawKelasId = Yii::$app->request->get('kelas_id');
            if (is_scalar($rawKelasId) && ctype_digit((string)$rawKelasId) && (int)$rawKelasId > 0) {
                $query->andWhere(['santri.kelas_id' => (int)$rawKelasId]);
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['tagihan.id' => SORT_ASC], 'desc' => ['tagihan.id' => SORT_DESC]],
                    'santri_id' => ['asc' => ['tagihan.santri_id' => SORT_ASC], 'desc' => ['tagihan.santri_id' => SORT_DESC]],
                    'jenis_tagihan' => ['asc' => ['tagihan.jenis_tagihan' => SORT_ASC], 'desc' => ['tagihan.jenis_tagihan' => SORT_DESC]],
                    'nominal' => ['asc' => ['tagihan.nominal' => SORT_ASC], 'desc' => ['tagihan.nominal' => SORT_DESC]],
                    'jatuh_tempo' => ['asc' => ['tagihan.jatuh_tempo' => SORT_ASC], 'desc' => ['tagihan.jatuh_tempo' => SORT_DESC]],
                    'status_tagihan' => ['asc' => ['tagihan.status_tagihan' => SORT_ASC], 'desc' => ['tagihan.status_tagihan' => SORT_DESC]],
                    'created_at' => ['asc' => ['tagihan.created_at' => SORT_ASC], 'desc' => ['tagihan.created_at' => SORT_DESC]],
                ],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'tagihan.id' => $this->id,
            'tagihan.santri_id' => $this->santri_id,
            'tagihan.nominal' => $this->nominal,
            'tagihan.jatuh_tempo' => $this->jatuh_tempo,
            'tagihan.created_at' => $this->created_at,
        ]);

        $query->andFilterWhere(['ilike', 'tagihan.jenis_tagihan', $this->jenis_tagihan])
            ->andFilterWhere(['ilike', 'tagihan.status_tagihan', $this->status_tagihan])
            ->andFilterWhere(['ilike', 'tagihan.keterangan', $this->keterangan]);

        return $dataProvider;
    }
}