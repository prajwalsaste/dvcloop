<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            if (!Schema::hasColumn('enquiries', 'service_id')) {
                $table->foreignId('service_id')
                    ->nullable()
                    ->after('digital_card_id')
                    ->constrained('card_services')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('enquiries', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
        });

        Schema::table('card_services', function (Blueprint $table) {
            if (!Schema::hasColumn('card_services', 'price')) {
                $table->string('price', 60)->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            if (Schema::hasColumn('enquiries', 'service_id')) {
                $table->dropConstrainedForeignId('service_id');
            }
            if (Schema::hasColumn('enquiries', 'notes')) {
                $table->dropColumn('notes');
            }
        });

        Schema::table('card_services', function (Blueprint $table) {
            if (Schema::hasColumn('card_services', 'price')) {
                $table->dropColumn('price');
            }
        });
    }
};
