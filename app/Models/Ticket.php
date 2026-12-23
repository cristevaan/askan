<?php

namespace App\Models;

use App\Enums\ClosedByType;
use App\Enums\InternalPriority;
use App\Enums\ServiceTier;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'subject'])]
#[Hidden(['internal_priority'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'internal_priority' => InternalPriority::class,
            'service_tier' => ServiceTier::class,
            'closed_by_type' => ClosedByType::class,
            'last_message_by_role' => UserRole::class,
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'admin_last_read_at' => 'datetime',
            'customer_last_read_at' => 'datetime',
            'admin_reply_notified_at' => 'datetime',
            'customer_reply_notified_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ticket_code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function internalNotes(): HasMany
    {
        return $this->hasMany(TicketInternalNote::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeActiveForQuota(Builder $query): Builder
    {
        return $query->whereIn('status', TicketStatus::activeValues());
    }

    public function isUnreadForAdmin(): bool
    {
        return $this->last_message_by_role === UserRole::Customer
            && $this->last_message_at !== null
            && ($this->admin_last_read_at === null || $this->last_message_at->gt($this->admin_last_read_at));
    }

    public function isUnreadForCustomer(): bool
    {
        return $this->last_message_by_role === UserRole::Admin
            && $this->last_message_at !== null
            && ($this->customer_last_read_at === null || $this->last_message_at->gt($this->customer_last_read_at));
    }

    public static function formatCode(int $id): string
    {
        return 'ASK-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
