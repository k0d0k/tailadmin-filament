<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The login page branding now lives in the central `settings` table, so the
 * per principal login columns are no longer needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            $table->dropColumn(['login_logo', 'login_favicon', 'login_greeting', 'login_footer']);
        });
    }

    public function down(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            $table->string('login_logo')->nullable()->after('is_active');
            $table->string('login_favicon')->nullable()->after('login_logo');
            $table->string('login_greeting')->nullable()->after('login_favicon');
            $table->string('login_footer')->nullable()->after('login_greeting');
        });
    }
};
