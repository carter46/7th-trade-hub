<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('domain_registrations') || Schema::hasColumn('domain_registrations', 'owner_user_id')) {
            return;
        }

        Schema::table('domain_registrations', function (Blueprint $table) {
            // Null means the owner is the order's buyer; set only by an admin ownership transfer.
            $table->foreignId('owner_user_id')->nullable()->after('order_item_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('domain_registrations') || ! Schema::hasColumn('domain_registrations', 'owner_user_id')) {
            return;
        }

        Schema::table('domain_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_user_id');
        });
    }
};
