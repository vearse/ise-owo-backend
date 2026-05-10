<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_locations', function (Blueprint $table): void {
            $table->timestamp('address_manual_verified_at')->nullable()->after('address_verification_payload');
            $table->foreignId('address_manual_verified_by_admin_id')->nullable()->after('address_manual_verified_at')
                ->constrained('admins')->nullOnDelete();
            $table->text('address_manual_verification_note')->nullable()->after('address_manual_verified_by_admin_id');
        });
    }

    public function down(): void
    {
        Schema::table('user_locations', function (Blueprint $table): void {
            $table->dropForeign(['address_manual_verified_by_admin_id']);
            $table->dropColumn([
                'address_manual_verified_at',
                'address_manual_verified_by_admin_id',
                'address_manual_verification_note',
            ]);
        });
    }
};
