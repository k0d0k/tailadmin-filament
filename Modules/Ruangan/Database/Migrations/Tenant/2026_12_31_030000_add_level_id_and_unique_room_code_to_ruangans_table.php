<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ruangans', function (Blueprint $table): void {
            $table->string('level_id')->nullable()->after('kelas_id');
            $table->unique('room_code');
        });
    }

    public function down(): void
    {
        Schema::table('ruangans', function (Blueprint $table): void {
            $table->dropUnique(['room_code']);
            $table->dropColumn('level_id');
        });
    }
};
