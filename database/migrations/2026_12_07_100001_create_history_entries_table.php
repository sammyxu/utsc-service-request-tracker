<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * History is append-only: created_at only, no updated_at. from_state and
     * to_state hold state codes as strings, so entries with a retired code still
     * render. Every foreign key restricts deletion, so a request with history,
     * and any user it names, can never be deleted.
     */
    public function up(): void
    {
        Schema::create('history_entries', function (Blueprint $table) {
            $table->id(); // also the tie-break when two entries share a created_at
            $table->foreignId('service_request_id')->constrained('service_requests')->restrictOnDelete();
            $table->string('event', 32);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('actor_role', 16);
            $table->string('from_state', 32)->nullable();
            $table->string('to_state', 32)->nullable();
            $table->foreignId('from_agent_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('to_agent_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at');

            $table->index(['service_request_id', 'created_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('history_entries');
    }
};
