<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username')->unique()->after('id');
            $table->string('class_name')->nullable()->after('email');
            $table->string('activation_status')
                ->default(ActivationStatus::BelumAktif->value)
                ->index()
                ->after('remember_token');
            $table->timestamp('activated_at')->nullable()->after('activation_status');
            $table->foreignId('activated_by')
                ->nullable()
                ->after('activated_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('activated_by');
            $table->dropColumn([
                'username',
                'class_name',
                'activation_status',
                'activated_at',
            ]);
        });
    }
};
