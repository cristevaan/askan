<?php

namespace App\Models;

use App\Services\AttachmentService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ticket_message_id', 'original_name', 'storage_path', 'mime_type', 'size_bytes'])]
class TicketAttachment extends Model
{
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function ticketMessage(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class);
    }

    public function isImage(): bool
    {
        return in_array($this->mime_type, AttachmentService::IMAGE_MIMES, true);
    }

    public function formattedSize(): string
    {
        if ($this->size_bytes < 1024) {
            return $this->size_bytes.' B';
        }

        if ($this->size_bytes < 1024 * 1024) {
            return number_format($this->size_bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($this->size_bytes / (1024 * 1024), 2, ',', '.').' MB';
    }
}
