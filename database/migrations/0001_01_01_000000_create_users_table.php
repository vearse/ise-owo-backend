<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2)->index();
            $table->string('phone_code', 8);
            $table->string('currency_code', 3);
            $table->string('currency_symbol', 8);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 8)->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['country_id', 'is_active']);
        });

        Schema::create('lgas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['state_id', 'is_active']);
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique()->nullable();
            $table->string('phone', 20)->unique();
            $table->string('email')->unique()->nullable();
            $table->string('password')->nullable();
            $table->enum('user_type', ['admin', 'sub_admin', 'user', 'artisan'])->default('user');
            $table->string('avatar')->nullable();

            $table->string('otp', 6)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('otp_last_sent_at')->nullable();

            $table->string('reset_otp', 6)->nullable();
            $table->timestamp('reset_otp_expires_at')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('is_phone_verified')->default(false);
            $table->boolean('whatsapp_optin')->default(true);
            $table->string('device_token')->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('phone');
            $table->index('user_type');
        });

        Schema::create('user_kyc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('nin', 11)->nullable();
            $table->boolean('nin_verified')->default(false);
            $table->enum('nin_status', ['not_submitted', 'pending', 'verified', 'failed'])->default('not_submitted');
            $table->string('nin_first_name')->nullable();
            $table->string('nin_last_name')->nullable();
            $table->date('nin_date_of_birth')->nullable();
            $table->string('nin_photo_url')->nullable();
            $table->timestamp('nin_verified_at')->nullable();
            $table->text('nin_failure_reason')->nullable();
            $table->json('qoreid_response')->nullable();
            $table->unsignedTinyInteger('nin_attempts')->default(0);

            $table->enum('alt_id_type', ['bvn', 'drivers_licence', 'voters_card', 'passport'])->nullable();
            $table->string('alt_id_number', 50)->nullable();
            $table->string('alt_id_photo')->nullable();
            $table->boolean('alt_id_verified')->default(false);

            $table->string('face_photo')->nullable();
            $table->boolean('face_verified')->default(false);

            $table->enum('kyc_status', ['not_started', 'pending', 'approved', 'rejected', 'suspended'])->default('not_started');
            $table->text('kyc_rejection_reason')->nullable();
            $table->timestamp('kyc_approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['nin_status', 'kyc_status']);
            $table->index('nin_verified');
        });

        Schema::create('user_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->default('Home');
            $table->foreignId('country_id')->constrained();
            $table->foreignId('state_id')->constrained();
            $table->foreignId('lga_id')->constrained();
            $table->string('area')->nullable();
            $table->text('street_address');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('user_locations');
        Schema::dropIfExists('user_kyc');
        Schema::dropIfExists('users');
        Schema::dropIfExists('lgas');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};
