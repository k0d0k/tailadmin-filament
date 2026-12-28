<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the richer profile columns shown on the Principal and Tenant forms:
 * logo, phone, address, contact person, job title plus the per principal
 * theme (skin), default language and free form notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            $table->string('logo')->nullable()->after('email');
            $table->string('phone')->nullable()->after('logo');
            $table->text('address')->nullable()->after('phone');
            $table->string('contact')->nullable()->after('address');
            $table->string('jobtitle')->nullable()->after('contact');
            $table->string('skin')->default(config('panel.default_skin', 'indigo'))->after('is_active');
            $table->string('lang')->default(config('panel.default_locale', 'id'))->after('skin');
            $table->text('notes')->nullable()->after('lang');
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('logo')->nullable()->after('name');
            $table->string('phone')->nullable()->after('logo');
            $table->text('address')->nullable()->after('phone');
            $table->string('contact')->nullable()->after('address');
            $table->string('jobtitle')->nullable()->after('contact');
        });
    }

    public function down(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            $table->dropColumn(['logo', 'phone', 'address', 'contact', 'jobtitle', 'skin', 'lang', 'notes']);
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['logo', 'phone', 'address', 'contact', 'jobtitle']);
        });
    }
};
