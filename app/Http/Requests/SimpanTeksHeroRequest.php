<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PesanIndonesia;
use App\Services\TeksHero;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Simpan teks hero beranda (khusus admin, Gate 'kelola-katalog'; rute juga di grup peran:admin).
 *
 * Field:
 * - hero_judul (wajib, maks TeksHero::MAKS_JUDUL karakter).
 * - hero_subjudul (opsional, maks TeksHero::MAKS_SUBJUDUL karakter; kosong = tidak tampil).
 * Spasi/baris baru berlebih diringkas menjadi satu spasi sebelum divalidasi (teks hero satu paragraf).
 */
class SimpanTeksHeroRequest extends FormRequest
{
    use PesanIndonesia;

    public function authorize(): bool
    {
        return Gate::allows('kelola-katalog');
    }

    protected function prepareForValidation(): void
    {
        foreach (['hero_judul', 'hero_subjudul'] as $k) {
            if (is_string($this->input($k))) {
                $this->merge([$k => trim(preg_replace('/\s+/u', ' ', $this->input($k)))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'hero_judul'    => ['required', 'string', 'max:' . TeksHero::MAKS_JUDUL],
            'hero_subjudul' => ['nullable', 'string', 'max:' . TeksHero::MAKS_SUBJUDUL],
        ];
    }

    public function messages(): array
    {
        return $this->pesanUmum();
    }

    public function attributes(): array
    {
        return [
            'hero_judul'    => 'Judul hero',
            'hero_subjudul' => 'Subjudul hero',
        ];
    }

    /** @return array{judul: string, subjudul: string} */
    public function teks(): array
    {
        $v = $this->validated();

        return [
            'judul'    => (string) $v['hero_judul'],
            'subjudul' => (string) ($v['hero_subjudul'] ?? ''),
        ];
    }
}
