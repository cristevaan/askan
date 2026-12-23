<?php

use App\Enums\InternalPriority;
use App\Enums\ServiceTier;
use App\Enums\TicketStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 32)->nullable()->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('subject', 255);
            $table->string('status', 32)->default(TicketStatus::Open->value)->index();
            $table->string('internal_priority', 16)->default(InternalPriority::Normal->value)->index();
            $table->string('service_tier', 32)->default(ServiceTier::Standard->value);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('closed_by_type', 16)->nullable();
            $table->timestamp('admin_last_read_at')->nullable();
            $table->timestamp('customer_last_read_at')->nullable();
            $table->timestamp('admin_reply_notified_at')->nullable();
            $table->timestamp('customer_reply_notified_at')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->string('last_message_by_role', 16)->nullable();
            $table->softDeletes()->index();
            $table->timestamps();

            $table->index('user_id');
            $table->index('category_id');
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
