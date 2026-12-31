<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digital_cards', function (Blueprint $table) {
            if (!Schema::hasColumn('digital_cards', 'profile_photo_position')) {
                $table->string('profile_photo_position', 32)->default('center 20%')->after('profile_photo_path');
            }
            if (!Schema::hasColumn('digital_cards', 'cover_photo_position')) {
                $table->string('cover_photo_position', 32)->default('center center')->after('cover_photo_path');
            }
        });

        Schema::table('card_services', function (Blueprint $table) {
            if (!Schema::hasColumn('card_services', 'item_type')) {
                $table->string('item_type', 16)->default('service')->after('digital_card_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('digital_cards', function (Blueprint $table) {
            $table->dropColumn(['profile_photo_position', 'cover_photo_position']);
        });
        Schema::table('card_services', function (Blueprint $table) {
            $table->dropColumn('item_type');
        });
    }
};
