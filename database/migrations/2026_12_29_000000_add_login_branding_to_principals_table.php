<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            // Host (e.g. sekolah-a.app.test) that resolves the login branding.
            $table->string('domain')->nullable()->unique()->after('code');
            $table->string('login_logo')->nullable()->after('is_active');
            $table->string('login_favicon')->nullable()->after('login_logo');
            $table->string('login_greeting')->nullable()->after('login_favicon');
            $table->string('login_footer')->nullable()->after('login_greeting');
        });
    }

    public function down(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            $table->dropColumn([
                'domain',
                'login_logo',
                'login_favicon',
                'login_greeting',
                'login_footer',
            ]);
        });
    }
};
