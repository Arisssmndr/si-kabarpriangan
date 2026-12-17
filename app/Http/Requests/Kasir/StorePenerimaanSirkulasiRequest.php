<?php

namespace App\Http\Requests\Kasir;

use App\Models\Agen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePenerimaanSirkulasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agen_id' => ['nullable', 'integer'],
            'kode_agen' => ['nullable', 'string', 'max:50'],
            'no_faktur' => ['nullable', 'string', 'max:50'],
            'nominal_setoran' => ['required', 'numeric', 'min:1'],
            'metode_pembayaran' => ['required', 'string', 'in:tunai,transfer,qris'],
            'penagih_inkaso' => ['nullable', 'string', 'max:150'],
            'bank_tujuan' => ['nullable', 'string', 'max:150'],
            'no_referensi_transfer' => ['nullable', 'string', 'max:100'],
            'no_blanko' => ['nullable', 'string', 'max:100'],
            'kode_perkiraan' => ['nullable', 'string', 'max:50'],
            'no_bapr' => ['nullable', 'string', 'max:100'],
            'retur_eks' => ['nullable', 'integer', 'min:0'],
            'nilai_retur' => ['nullable', 'numeric', 'min:0'],
            'potongan_pajak' => ['nullable', 'numeric', 'min:0'],
            'periode' => ['nullable', 'string', 'max:20'],
            'status_piutang' => ['nullable', 'string', 'max:30'],
            'no_kuitansi_sementara' => ['nullable', 'string', 'max:60'],
            'is_cicilan' => ['nullable', 'boolean'],
            'bulan_faktur_asal' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun_faktur_asal' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'manager_otorisasi' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'agen_id' => 'agen sirkulasi',
            'kode_agen' => 'kode agen',
            'nominal_setoran' => 'nominal pembayaran',
            'metode_pembayaran' => 'metode pembayaran',
            'penagih_inkaso' => 'petugas inkaso',
            'bank_tujuan' => 'bank tujuan',
            'no_referensi_transfer' => 'nomor referensi transfer',
            'no_blanko' => 'nomor blanko',
            'no_bapr' => 'nomor BAPR',
            'retur_eks' => 'jumlah retur eksemplar',
            'nilai_retur' => 'nilai retur',
            'potongan_pajak' => 'potongan pajak',
            'no_kuitansi_sementara' => 'nomor kuitansi sementara',
            'manager_otorisasi' => 'otorisasi manajer',
            'keterangan' => 'keterangan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'min' => 'Kolom :attribute minimal :min.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $agenId = $this->input('agen_id');
            $kodeAgen = trim((string) $this->input('kode_agen', ''));

            if (empty($agenId) && $kodeAgen === '') {
                $validator->errors()->add('kode_agen', 'Kode agen wajib diisi dan dipilih sebelum menyimpan kas masuk.');

                return;
            }

            if ($agenId && ! Agen::where('id', $agenId)->exists()) {
                $validator->errors()->add('agen_id', 'Data agen tidak ditemukan di master sirkulasi.');
            }
        });
    }
}
