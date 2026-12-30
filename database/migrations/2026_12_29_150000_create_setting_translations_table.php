<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Move the login page texts (application name, heading, subheading, greeting,
 * sub greeting and footer) from the single row `settings` table into a per
 * locale `setting_translations` table so all three languages (id/en/ar) can be
 * managed from the login settings page.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    protected array $columns = ['app_name', 'heading', 'subheading', 'greeting', 'sub_greeting', 'footer'];

    public function up(): void
    {
        Schema::create('setting_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('setting_id')->constrained()->cascadeOnDelete();
            $table->string('locale');
            foreach ($this->columns as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
            $table->unique(['setting_id', 'locale']);
        });

        if (! Schema::hasTable('settings')) {
            return;
        }

        // Preserve any existing single language values as the default locale.
        $locale = config('panel.default_locale', 'id');

        foreach (DB::table('settings')->get() as $row) {
            DB::table('setting_translations')->insert([
                'setting_id' => $row->id,
                'locale' => $locale,
                ...array_combine($this->columns, array_map(fn ($column) => $row->{$column}, $this->columns)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn($this->columns);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            foreach ($this->columns as $column) {
                $table->string($column)->nullable();
            }
        });

        Schema::dropIfExists('setting_translations');
    }
};
