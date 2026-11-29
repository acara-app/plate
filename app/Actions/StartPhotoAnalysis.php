<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\Billing\PhotoAnalysisContext;
use App\Enums\PhotoAnalysisFailure;
use App\Enums\PhotoAnalysisStatus;
use App\Jobs\ProcessPhotoAnalysis;
use App\Models\PhotoAnalysisRequest;
use App\Models\User;
use App\Utilities\Base64Image;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class StartPhotoAnalysis
{
    private const int MAX_BYTES = 10 * 1024 * 1024;

    private const array ANALYZABLE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private FailPhotoAnalysis $failures) {}

    public function handle(string $requestId, string $base64, string $mimeType, PhotoAnalysisContext $context, bool $keepPhoto = false, ?Base64Image $labelPhoto = null): PhotoAnalysisRequest
    {
        if (mb_strlen($base64, '8bit') > 4 * (int) ceil(self::MAX_BYTES / 3)) {
            throw ValidationException::withMessages(['photo' => 'Choose a photo up to 10MB to analyze.']);
        }

        $image = Base64Image::decode($base64);

        if (! Str::isUuid($requestId) || $context->requestId !== $requestId || ! $image instanceof Base64Image || $image->byteLength() > self::MAX_BYTES || $image->mimeType !== $mimeType || ! in_array($mimeType, self::ANALYZABLE_TYPES, true) || ! hash_equals($context->fingerprint, hash('sha256', $base64))) {
            throw ValidationException::withMessages(['photo' => 'Choose a JPG, PNG or WebP photo up to 10MB to analyze.']);
        }

        if ($labelPhoto instanceof Base64Image) {
            if ($labelPhoto->byteLength() > self::MAX_BYTES || ! in_array($labelPhoto->mimeType, self::ANALYZABLE_TYPES, true)) {
                throw ValidationException::withMessages(['labelPhoto' => 'Choose a JPG, PNG or WebP label photo up to 10MB.']);
            }

            $context = $context->withLabel($labelPhoto);
        }

        abort_if(! $context->user instanceof User && $context->guestId === null, 422, 'A browser session or account is required.');

        $driver = config('queue.connections.'.config()->string('queue.default').'.driver');
        abort_if(! Queue::isFake() && in_array($driver, ['sync', 'null', 'deferred', 'background'], true), 503, 'Photo analysis needs a running background queue. Please try again shortly.');

        $createdId = null;

        try {
            return DB::transaction(function () use ($requestId, $base64, $mimeType, $context, $keepPhoto, $labelPhoto, &$createdId): PhotoAnalysisRequest {
                $request = PhotoAnalysisRequest::query()->createOrFirst(['request_id' => $requestId], [
                    'user_id' => $context->user?->id,
                    'guest_hash' => $context->guestId === null ? null : hash('sha256', $context->guestId),
                    'guest_id' => $context->guestId,
                    'fingerprint' => $context->fingerprint,
                    'source' => $context->source,
                    'mime_type' => $mimeType,
                    'image_base64' => $base64,
                    'label_image_base64' => $labelPhoto?->base64(),
                    'keep_photo' => $keepPhoto && ! $context->user instanceof User,
                    'region' => $context->region,
                    'status' => PhotoAnalysisStatus::Queued,
                    'deadline_at' => now()->addMinutes(10),
                    'expires_at' => now()->addMinutes(PhotoAnalysisRequest::TTL_MINUTES),
                ]);

                abort_unless($request->ownedBy($context->user, $context->guestId), 404);
                abort_unless(hash_equals($request->fingerprint, $context->fingerprint), 409, 'This request belongs to a different photo.');
                abort_if($request->isExpired(), 410, 'This photo has expired.');

                if ($request->wasRecentlyCreated) {
                    $createdId = $request->id;
                    dispatch(new ProcessPhotoAnalysis($request->id, hasLabel: $labelPhoto instanceof Base64Image))->afterCommit();
                }

                return $request;
            });
        } catch (Throwable $throwable) {
            $request = $createdId === null ? null : PhotoAnalysisRequest::query()->metadata()->find($createdId);
            if ($request !== null) {
                $this->failures->handle($request, PhotoAnalysisFailure::DispatchFailed);
            }

            throw $throwable;
        }
    }
}
