<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateCaptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'song_title' => ['required', 'string', 'max:255'],
            'artist' => ['required', 'string', 'max:255'],
            'platform' => ['required', 'string', 'in:tiktok,instagram,youtube,twitter,whatsapp'],
            'genre' => ['nullable', 'string', 'max:100'],
            'release_year' => ['nullable', 'integer', 'between:1000,9999'],
        ];
    }
}
