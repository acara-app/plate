<?php

declare(strict_types=1);

namespace App\Http\Requests\SnapToTrack;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class AnalyzeSnapToTrackPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'analysis_request_id' => ['sometimes', 'uuid'],
            'photo' => ['required', 'image', 'max:10240'],
            'label_photo' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:10240'],
        ];
    }
}
