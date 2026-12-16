<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Santri;
use common\models\UnitPendidikan;
use common\models\User;

class SantriSearch extends Santri
{
    public function rules()
    {
        return [
            [['id', 'unit_id', 'status_aktif', 'is_tahfidz', 'kelas_id', 'kelas_madin_id', 'tahun_masuk_sekolah', 'created_at', 'updated_at'], 'integer'],
            [['nis', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'tanggal_masuk', 'alamat_lengkap', 'nama_ayah', 'nama_ibu', 'no_telepon_wali', 'barcode', 'komplek', 'kode_santri', 'status_mukim', 'status_santri', 'tingkatan_quran'], 'safe'],
            [['kategori_prestasi', 'prestasi', 'riwayat_penyakit'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Santri::find();

        // ==============================================================
        // 1. ISOLASI ROLE & UNIT WAJIB DITERAPKAN SEBELUM load()/validate()
        // ==============================================================
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isGlobalViewer = $user->isSuperAdmin() || $user->isPengasuh() || $user->isBendaharaPusat() || $user->isKasir();
        $userUnitId = $user->getMappedUnitId();
        $pesantrenUnitId = User::resolvePesantrenUnitId();

        $isAdminMadin = false;
        if (!$isGlobalViewer && $userUnitId !== null && $userUnitId > 0) {
            if ($userUnitId === $pesantrenUnitId) {
                $isAdminMadin = true;
            } else {
                $unitPendidikan = UnitPendidikan::findOne($userUnitId);
                if ($unitPendidikan && preg_match('/madin|diniyah|pondok|pesantren/i', (string)$unitPendidikan->nama_unit)) {
                    $isAdminMadin = true;
                }
            }
        }

        if (!$isGlobalViewer && !$isAdminMadin) {
            if ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere(['santri.unit_id' => $userUnitId]);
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

        // =========================================================
        // 2. FILTER PENCARIAN BAWAAN GRIDVIEW
        // =========================================================
        $query->andFilterWhere([
            'santri.id' => $this->id,
            'santri.kelas_id' => $this->kelas_id,
            'santri.kelas_madin_id' => $this->kelas_madin_id,
            'santri.status_aktif' => $this->status_aktif,
            'santri.is_tahfidz' => $this->is_tahfidz,
            'santri.tanggal_masuk' => $this->tanggal_masuk,
            'santri.tahun_masuk_sekolah' => $this->tahun_masuk_sekolah,
            'santri.kode_santri' => $this->kode_santri,
        ]);

        if ($isGlobalViewer || $isAdminMadin) {
            $query->andFilterWhere(['santri.unit_id' => $this->unit_id]);
        }

        if ($this->status_santri !== null && $this->status_santri !== '') {
            if (strcasecmp(trim((string)$this->status_santri), 'Santri') === 0) {
                $query->andWhere(['or', ['santri.status_santri' => 'Santri'], ['santri.status_santri' => null], ['santri.status_santri' => '']]);
            } else {
                $query->andFilterWhere(['ilike', 'santri.status_santri', trim((string)$this->status_santri)]);
            }
        }

        if ($this->tingkatan_quran !== null && $this->tingkatan_quran !== '') {
            if ($this->tingkatan_quran === '__BELUM__') {
                $query->andWhere(['or', ['santri.tingkatan_quran' => null], ['santri.tingkatan_quran' => '']]);
            } else {
                $query->andWhere(['santri.tingkatan_quran' => trim((string)$this->tingkatan_quran)]);
            }
        }

        $query->andFilterWhere(['ilike', 'santri.nis', $this->nis])
            ->andFilterWhere(['ilike', 'santri.nisn', $this->nisn])
            ->andFilterWhere(['ilike', 'santri.nama_lengkap', $this->nama_lengkap])
            ->andFilterWhere(['ilike', 'santri.jenis_kelamin', $this->jenis_kelamin])
            ->andFilterWhere(['ilike', 'santri.komplek', $this->komplek])
            ->andFilterWhere(['ilike', 'santri.status_mukim', $this->status_mukim])
            ->andFilterWhere(['ilike', 'santri.barcode', $this->barcode])
            ->andFilterWhere(['ilike', 'santri.tempat_lahir', $this->tempat_lahir])
            ->andFilterWhere(['ilike', 'santri.alamat_lengkap', $this->alamat_lengkap])
            ->andFilterWhere(['ilike', 'santri.nama_ayah', $this->nama_ayah])
            ->andFilterWhere(['ilike', 'santri.nama_ibu', $this->nama_ibu])
            ->andFilterWhere(['ilike', 'santri.no_telepon_wali', $this->no_telepon_wali])
            ->andFilterWhere(['ilike', 'santri.kategori_prestasi', $this->kategori_prestasi])
            ->andFilterWhere(['ilike', 'santri.prestasi', $this->prestasi])
            ->andFilterWhere(['ilike', 'santri.riwayat_penyakit', $this->riwayat_penyakit]);

        return $dataProvider;
    }
}