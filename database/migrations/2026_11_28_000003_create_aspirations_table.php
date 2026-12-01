<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspirations', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->text('memo');
            $table->string('location')->nullable();
            $table->string('status', 30)->default(AspirationStatus::Pending->value)->index();
            $table->string('sentiment', 20)->nullable()->index();
            $table->decimal('sentiment_confidence', 5, 4)->nullable();
            $table->string('sentiment_model', 100)->nullable();
            $table->string('sentiment_corrected', 20)->nullable();
            $table->string('priority_suggested', 20)->nullable();
            $table->string('priority', 20)->nullable()->index();
            $table->timestamp('forwarded_at')->nullable()->index();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_reason', 50)->nullable()->index();
            $table->text('rejection_note')->nullable();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable()->index();
            $table->timestamps();

            $table->index('user_id');
            $table->index('category_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspirations');
    }
};
