<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_kyc', function (Blueprint $table): void {
            $table->json('identity_provider_response')->nullable()->after('qoreid_response');
        });

        Schema::table('user_locations', function (Blueprint $table): void {
            $table->string('address_verification_reference_id')->nullable()->after('is_default');
            $table->string('address_verification_status', 32)->default('not_started')->after('address_verification_reference_id');
            $table->boolean('address_verified')->default(false)->after('address_verification_status');
            $table->timestamp('address_verified_at')->nullable()->after('address_verified');
            $table->json('address_verification_payload')->nullable()->after('address_verified_at');

            $table->index(['user_id', 'address_verified']);
            $table->index('address_verification_reference_id');
        });

        Schema::table('lgas', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('user_locations', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'address_verified']);
            $table->dropIndex(['address_verification_reference_id']);
            $table->dropColumn([
                'address_verification_reference_id',
                'address_verification_status',
                'address_verified',
                'address_verified_at',
                'address_verification_payload',
            ]);
        });

        Schema::table('user_kyc', function (Blueprint $table): void {
            $table->dropColumn('identity_provider_response');
        });

        Schema::table('lgas', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
