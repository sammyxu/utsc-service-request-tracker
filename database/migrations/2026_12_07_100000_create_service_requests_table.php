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
     * category, priority and state are plain strings with no database default,
     * ENUM or CHECK: the PHP enums own the valid values, so a lifecycle change
     * needs no migration. Every timestamp comes from the command's single now(),
     * never from a database default, so created_at and updated_at are explicit
     * non-null columns rather than timestamps(), which makes them nullable.
     */
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id(); // the number, SR-0042, is derived from it
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('title', 120);
            $table->text('description');
            $table->string('category', 32);
            $table->string('priority', 16);
            $table->string('state', 32);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('created_at');
            $table->timestamp('updated_at');

            $table->index('state');
            $table->index(['requester_id', 'updated_at']);
            $table->index(['assigned_agent_id', 'state']);
            $table->index(['updated_at', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
