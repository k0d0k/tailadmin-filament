<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central settings for the public login page (and shared branding): the
 * application name, logo, favicon, greeting, footer and the brand panel
 * background image.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('app_name')->nullable()->after('id');
            $table->string('logo')->nullable()->after('app_name');
            $table->string('favicon')->nullable()->after('logo');
            $table->string('greeting')->nullable()->after('favicon');
            $table->string('footer')->nullable()->after('greeting');
            $table->string('background')->nullable()->after('footer');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
