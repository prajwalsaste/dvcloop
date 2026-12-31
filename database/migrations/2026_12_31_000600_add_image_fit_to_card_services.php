<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('card_services', function (Blueprint $table) {
            if (!Schema::hasColumn('card_services', 'image_fit')) {
                $table->string('image_fit', 12)->default('cover')->after('image_path'); // cover | contain
            }
            if (!Schema::hasColumn('card_services', 'image_position')) {
                $table->string('image_position', 24)->default('center center')->after('image_fit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('card_services', function (Blueprint $table) {
            $table->dropColumn(['image_fit', 'image_position']);
        });
    }
};
