<?php

namespace App\Http\Requests;

use App\Models\BugReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{8,30}$/'],
            'title' => ['required', 'string', 'max:255'],
            'scope' => ['required', Rule::in(array_keys(BugReport::SCOPES))],
            'severity' => ['required', Rule::in(array_keys(BugReport::SEVERITIES))],
            'vulnerable_path' => ['required', 'string', 'max:2000'],
            'description' => ['required', 'string', 'max:5000'],
            'impact' => ['required', 'string', 'max:3000'],
            'recommendation' => ['required', 'string', 'max:3000'],
            // `mimes` memeriksa isi file, `extensions` memeriksa nama file. SVG sengaja ditolak.
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'extensions:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'consent' => ['accepted'],
            '_hp' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (min. 8 karakter).',
            'max.string' => 'Kolom :attribute maksimal :max karakter.',
            'attachments.max' => 'Maksimal 5 file lampiran.',
            'attachments.*.mimes' => 'Lampiran hanya boleh gambar (JPG, PNG, WEBP) atau PDF.',
            'attachments.*.extensions' => 'Lampiran hanya boleh gambar (JPG, PNG, WEBP) atau PDF.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
            'attachments.*.uploaded' => 'Lampiran gagal diunggah. Pastikan ukurannya maksimal 5 MB.',
            'consent.accepted' => 'Anda harus menyetujui aturan program bug bounty.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'phone' => 'nomor telepon',
            'title' => 'bug case',
            'severity' => 'risk status',
            'vulnerable_path' => 'path celah',
            'description' => 'deskripsi',
            'recommendation' => 'rekomendasi solusi',
        ];
    }
}
