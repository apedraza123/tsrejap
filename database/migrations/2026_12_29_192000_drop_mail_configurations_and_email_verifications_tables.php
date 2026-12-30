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
        Schema::dropIfExists('mail_configurations');
        Schema::dropIfExists('email_verifications');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('mail_configurations')) {
            Schema::create('mail_configurations', function (Blueprint $table) {
                $table->id();
                $table->string('description')->nullable();
                $table->string('mailer', 50)->default('smtp')->index();
                $table->string('host');
                $table->integer('port');
                $table->string('username')->nullable();
                $table->text('password')->nullable();
                $table->string('encryption', 10)->nullable();
                $table->integer('timeout')->default(30);
                $table->boolean('authentication')->default(true);
                $table->integer('max_retries')->default(3);
                $table->string('from_address');
                $table->string('from_name');
                $table->string('reply_to_address')->nullable();
                $table->string('reply_to_name')->nullable();
                $table->boolean('is_enabled')->default(true)->index();
                $table->boolean('is_default')->default(true)->index();
                $table->timestamp('last_test_at')->nullable();
                $table->string('last_test_result', 20)->nullable()->index();
                $table->text('last_test_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('email_verifications')) {
            Schema::create('email_verifications', function (Blueprint $table) {
                $table->id();
                $table->string('ci', 30)->index();
                $table->string('email')->index();
                $table->string('otp_code', 10);
                $table->timestamp('expires_at');
                $table->timestamp('verified_at')->nullable();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
                $table->index(['ci', 'email', 'verified_at']);
                $table->index('expires_at');
            });
        }
    }
};
