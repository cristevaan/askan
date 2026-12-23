<?php

namespace App\Services;

use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AttachmentService
{
    public const DISK = 'local';

    public const DIRECTORY = 'attachments';

    public const MAX_FILES = 3;

    public const MAX_SIZE_KB = 5120;

    public const MAX_SIZE_BYTES = 5 * 1024 * 1024;

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'zip'];

    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
        'text/plain',
        'application/zip',
        'application/x-zip-compressed',
    ];

    public const IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    private const EXTENSION_MIME_MAP = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => [
                'file',
                'max:'.self::MAX_SIZE_KB,
                'mimes:'.implode(',', self::ALLOWED_EXTENSIONS),
                'mimetypes:'.implode(',', self::ALLOWED_MIMES),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attachments.array' => 'Format lampiran tidak valid.',
            'attachments.max' => 'Maksimal 3 file lampiran per Message.',
            'attachments.*.file' => 'Setiap lampiran harus berupa file yang valid.',
            'attachments.*.max' => 'Ukuran setiap file lampiran maksimal 5 MB.',
            'attachments.*.mimes' => 'Format file tidak diizinkan. Gunakan JPG, PNG, WebP, PDF, TXT, atau ZIP.',
            'attachments.*.mimetypes' => 'Jenis konten (MIME) file tidak sesuai atau tidak diizinkan. Gunakan JPG, PNG, WebP, PDF, TXT, atau ZIP.',
        ];
    }

    /**
     * Validates uploaded files explicitly so direct service callers and spoofed MIME mismatches are rejected cleanly.
     *
     * @param  array<int, UploadedFile|mixed>  $files
     */
    public function validateFiles(array $files): void
    {
        if (count($files) > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal 3 file lampiran per Message.',
            ]);
        }

        foreach (array_values($files) as $index => $file) {
            $key = "attachments.{$index}";

            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                throw ValidationException::withMessages([
                    $key => 'Setiap lampiran harus berupa file yang valid.',
                ]);
            }

            if ($file->getSize() > self::MAX_SIZE_BYTES) {
                throw ValidationException::withMessages([
                    $key => 'Ukuran setiap file lampiran maksimal 5 MB.',
                ]);
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $mime = $this->detectMimeType($file);

            if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                throw ValidationException::withMessages([
                    $key => 'Format file tidak diizinkan. Gunakan JPG, PNG, WebP, PDF, TXT, atau ZIP.',
                ]);
            }

            $expectedMimes = self::EXTENSION_MIME_MAP[$extension] ?? [];
            if (! in_array($mime, self::ALLOWED_MIMES, true) || ! in_array($mime, $expectedMimes, true)) {
                throw ValidationException::withMessages([
                    $key => 'Jenis konten (MIME) file tidak sesuai dengan ekstensi file. Gunakan JPG, PNG, WebP, PDF, TXT, atau ZIP.',
                ]);
            }
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return Collection<int, TicketAttachment>
     */
    public function storeForMessage(TicketMessage $message, array $files, bool $alreadyValidated = false): Collection
    {
        if ($files === []) {
            return collect();
        }

        if (! $alreadyValidated) {
            $this->validateFiles($files);
        }

        $disk = Storage::disk(self::DISK);
        $storedPaths = [];
        $created = collect();

        if (DB::transactionLevel() > 0) {
            DB::afterRollBack(function () use (&$storedPaths): void {
                $this->deletePaths($storedPaths);
            });
        }

        try {
            foreach ($files as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $mime = $this->detectMimeType($file);
                $filename = Str::uuid()->toString().'.'.$extension;
                $path = $disk->putFileAs(self::DIRECTORY, $file, $filename);

                if ($path === false) {
                    throw new \RuntimeException('Gagal menyimpan file lampiran ke penyimpanan privat.');
                }

                $storedPaths[] = $path;

                $created->push($message->attachments()->create([
                    'original_name' => $this->sanitizeFilename($file->getClientOriginalName(), $extension),
                    'storage_path' => $path,
                    'mime_type' => $mime,
                    'size_bytes' => (int) $file->getSize(),
                ]));
            }
        } catch (Throwable $e) {
            $this->deletePaths($storedPaths);
            throw $e;
        }

        return $created;
    }

    public function detectMimeType(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
            $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($realPath);
            if (is_string($detected) && $detected !== '') {
                return strtolower($detected);
            }
        }

        return strtolower((string) $file->getMimeType());
    }

    public function sanitizeFilename(string $filename, string $fallbackExtension = 'bin'): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $cleaned = preg_replace('/[\r\n\x00-\x1F\x7F"\/\\\\]+/', '_', $base) ?? '';
        $cleaned = trim($cleaned, " ._\t");

        if ($cleaned === '') {
            return 'lampiran.'.$fallbackExtension;
        }

        return mb_substr($cleaned, 0, 255);
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deletePaths(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        Storage::disk(self::DISK)->delete($paths);
    }
}
