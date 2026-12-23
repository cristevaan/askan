<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use App\Services\AttachmentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function show(TicketAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment);

        $disk = Storage::disk(AttachmentService::DISK);
        abort_unless($disk->exists($attachment->storage_path), 404);

        $extension = strtolower(pathinfo($attachment->storage_path, PATHINFO_EXTENSION)) ?: 'bin';
        $safeName = $this->attachmentService->sanitizeFilename($attachment->original_name, $extension);
        $disposition = $attachment->isImage() ? 'inline' : 'attachment';

        return $disk->response(
            path: $attachment->storage_path,
            name: $safeName,
            headers: [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
            disposition: $disposition,
        );
    }
}
