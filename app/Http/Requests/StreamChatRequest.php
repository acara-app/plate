<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ChatPhotoAttachment;
use App\Services\VisualCatalog;
use App\Utilities\Base64Image as DecodedImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Laravel\Ai\Files\Base64Image;

/**
 * @phpstan-type MessagePart array{type: string, text?: string, mediaType?: string, url?: string, providerMetadata?: array{plate: array{role: string}}}
 */
class StreamChatRequest extends FormRequest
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
            'messages' => ['required', 'array', 'min:1'],
            'messages.*.role' => ['required', 'string', 'in:user,assistant,system'],
            'messages.*.parts' => ['required_if:messages.*.role,user', 'array'],
            'messages.*.parts.*.type' => ['required', 'string'],
            'messages.*.parts.*.text' => ['required_if:messages.*.parts.*.type,text', 'string'],

            'messages.*.parts.*.mediaType' => ['nullable', 'string'],
            'messages.*.parts.*.url' => ['nullable', 'string'],
            'messages.*.parts.*.providerMetadata.plate.role' => ['sometimes', 'string', Rule::in([ChatPhotoAttachment::MEAL, ChatPhotoAttachment::LABEL])],

            'catalog' => ['nullable', 'array'],
            'catalog.name' => ['nullable', 'string'],
            'catalog.version' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $parts = $this->userParts();
            $paired = $parts->whereNotNull('providerMetadata.plate.role');

            if ($paired->isEmpty()) {
                return;
            }

            if ($parts->where('type', 'file')->count() !== 2 || $paired->count() !== 2
                || $paired->where('type', 'file')->pluck('providerMetadata.plate.role')->unique()->count() !== 2) {
                $validator->errors()->add('messages', __('common.chat.composer.label_pair_required'));

                return;
            }

            foreach ($paired as $part) {
                $mime = $part['mediaType'] ?? '';
                $url = $part['url'] ?? '';
                $image = str_starts_with($url, 'data:'.$mime.';base64,') ? DecodedImage::decode($url) : null;

                if (! $image instanceof DecodedImage || $image->mimeType !== $mime || $image->byteLength() > 10 * 1024 * 1024) {
                    $validator->errors()->add('messages', __('common.chat.composer.label_file_requirements'));

                    return;
                }
            }
        });
    }

    public function catalogVersion(): ?int
    {
        if ($this->validated('catalog.name') !== VisualCatalog::NAME) {
            return null;
        }

        $version = $this->validated('catalog.version');

        return is_numeric($version) ? (int) $version : null;
    }

    public function userMessage(): string
    {
        return $this->userParts()->where('type', 'text')->pluck('text')->implode('');
    }

    /**
     * @return list<Base64Image>
     */
    public function userAttachments(): array
    {
        return array_values($this->userParts()
            ->where('type', 'file')
            ->filter(fn (array $part): bool => isset($part['mediaType'], $part['url'])
                && str_starts_with($part['mediaType'], 'image/')
                && str_starts_with($part['url'], 'data:'))
            ->map(function (array $part): Base64Image {
                $url = $part['url'];
                $mediaType = $part['mediaType'];

                $base64Data = mb_substr($url, mb_strpos($url, ',') + 1);

                $role = $part['providerMetadata']['plate']['role'] ?? null;

                return $role === null
                    ? new Base64Image($base64Data, $mediaType)
                    : new ChatPhotoAttachment($base64Data, $mediaType, $role);
            })
            ->all());
    }

    public function messages(): array
    {
        return [
            'messages.required' => 'Messages are required',
        ];
    }

    /** @return Collection<int, MessagePart> */
    private function userParts(): Collection
    {
        /** @var array<int, array{role: string, parts?: array<int, MessagePart>}> $messages */
        $messages = $this->validated('messages');
        $lastUserMessage = collect($messages)->reverse()->firstWhere('role', 'user');

        return collect($lastUserMessage['parts'] ?? []);
    }
}
