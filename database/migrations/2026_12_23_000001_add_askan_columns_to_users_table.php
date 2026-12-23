<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('password')->index();
            $table->boolean('is_suspended')->default(false)->after('role')->index();
            $table->timestamp('suspended_at')->nullable()->after('is_suspended');
            $table->unsignedInteger('active_ticket_quota')->default(1)->after('suspended_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_suspended']);
            $table->dropColumn(['role', 'is_suspended', 'suspended_at', 'active_ticket_quota']);
        });
    }
};
