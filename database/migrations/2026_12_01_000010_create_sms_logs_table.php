<?php

use App\Enums\SmsStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('mobile', 15);
            $table->string('template_name', 60);
            $table->jsonb('params')->nullable();
            $table->string('status', 20)->default(SmsStatus::Pending->value);
            $table->string('provider_message_id', 100)->nullable();
            $table->text('error_details')->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['status', 'retry_count'], 'idx_sms_logs_status_retry');
            $table->index('created_at', 'idx_sms_logs_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
