<?php

declare(strict_types=1);

namespace App\BankSoal\Http\Requests\Teacher;

use App\BankSoal\Rules\SafeUpload;
use Illuminate\Foundation\Http\FormRequest;

class ReplaceFilesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $max = (int) config('banksoal.upload.max_mb', 20) * 1024;

        return [
            'kisi_kisi' => ['nullable', 'file', 'max:'.$max, new SafeUpload(['xlsx', 'docx', 'pdf'])],
            'naskah' => ['nullable', 'file', 'max:'.$max, new SafeUpload(['docx', 'pdf'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['kisi_kisi' => 'berkas kisi-kisi', 'naskah' => 'berkas naskah'];
    }
}
