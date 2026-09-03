<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisan_guarantors', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('artisan_profile_id')->constrained('artisan_profiles')->cascadeOnDelete();
            $table->foreignId('linked_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone_e164', 20);
            $table->string('email')->nullable();
            $table->string('guarantor_type', 40);
            $table->text('relationship_note')->nullable();
            $table->timestamp('consent_confirmed_at');
            $table->string('status', 40)->default('pending_review');
            $table->text('rejection_reason')->nullable();
            $table->text('admin_review_note')->nullable();
            $table->string('confirm_token_hash', 64)->nullable()->index();
            $table->timestamp('confirm_token_expires_at')->nullable();
            $table->timestamp('guarantor_confirmed_at')->nullable();
            $table->json('guarantor_response')->nullable();
            $table->boolean('guarantor_declined')->default(false);
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('artisan_guarantors')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['artisan_profile_id', 'status']);
            $table->index(['artisan_profile_id', 'phone_e164']);
            $table->index(['status', 'created_at']);
        });

        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->string('guarantor_verification_status', 40)->default('incomplete')->after('profile_submit_nudge_count');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table): void {
            $table->dropColumn('guarantor_verification_status');
        });

        Schema::dropIfExists('artisan_guarantors');
    }
};
