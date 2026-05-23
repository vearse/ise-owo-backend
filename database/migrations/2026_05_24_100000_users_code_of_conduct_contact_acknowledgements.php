<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('code_of_conduct_customer_contact_accept_count')->default(0)->after('code_of_conduct_artisan_accepted_at');
            $table->unsignedTinyInteger('code_of_conduct_artisan_contact_accept_count')->default(0)->after('code_of_conduct_customer_contact_accept_count');
            $table->timestamp('code_of_conduct_customer_contact_accepted_at')->nullable()->after('code_of_conduct_artisan_contact_accept_count');
            $table->timestamp('code_of_conduct_artisan_contact_accepted_at')->nullable()->after('code_of_conduct_customer_contact_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'code_of_conduct_customer_contact_accept_count',
                'code_of_conduct_artisan_contact_accept_count',
                'code_of_conduct_customer_contact_accepted_at',
                'code_of_conduct_artisan_contact_accepted_at',
            ]);
        });
    }
};
