<?php

namespace App\Http\Requests\Home;

use App\Http\Requests\Reporting\Reports\AbstractReportFormRequest;

class PublicReportRequest extends AbstractReportFormRequest
{
    /**
     * Semua pengunjung (termasuk tamu tanpa akun) boleh mengirim laporan publik.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->baseReportRules(), [
            'reporter_name' => ['required', 'string', 'max:150'],
            'reporter_phone' => ['required', 'string', 'max:30'],
            'description' => ['required', 'string', 'max:2000'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'reporter_name.required' => 'Nama pelapor wajib diisi.',
            'reporter_name.max' => 'Nama pelapor maksimal 150 karakter.',
            'reporter_phone.required' => 'Nomor telepon wajib diisi.',
            'reporter_phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'description.max' => 'Deskripsi maksimal 2.000 karakter.',
        ]);
    }
}
