<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the unit visibility scope used by the Role & Access screen. It records
 * whether a role may see every unit (`all`), only its own unit (`own`) or only
 * its own records (`self`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('unit_scope')->default('all')->after('scope');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn('unit_scope');
        });
    }
};
