<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable login page texts: the form heading/subheading and an optional sub
 * greeting shown under the brand panel greeting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->string('heading')->nullable()->after('app_name');
            $table->string('subheading')->nullable()->after('heading');
            $table->string('sub_greeting')->nullable()->after('greeting');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn(['heading', 'subheading', 'sub_greeting']);
        });
    }
};
