<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per user appearance preferences set on the layout settings page: colour skin,
 * colour mode, font family, base font size, sidebar style and content width.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('skin')->nullable()->after('email');
            $table->string('mode')->nullable()->after('skin');
            $table->string('font')->nullable()->after('mode');
            $table->string('font_size')->nullable()->after('font');
            $table->string('sidebar')->nullable()->after('font_size');
            $table->string('content_width')->nullable()->after('sidebar');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['skin', 'mode', 'font', 'font_size', 'sidebar', 'content_width']);
        });
    }
};
