<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Sanear valores vazios/nulos antes da conversão de tipo
        foreach (['contas', 'recurrences'] as $table) {
            DB::table($table)
                ->where(function ($query) {
                    $query->whereNull('value')->orWhere('value', '');
                })
                ->update(['value' => '0']);
        }

        Schema::table('contas', function (Blueprint $table) {
            $table->decimal('value', 12, 2)->change();
            $table->index(['user_id', 'maturity']);
            $table->index('situation');
        });

        Schema::table('recurrences', function (Blueprint $table) {
            $table->decimal('value', 12, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contas', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'maturity']);
            $table->dropIndex(['situation']);
            $table->string('value')->change();
        });

        Schema::table('recurrences', function (Blueprint $table) {
            $table->string('value')->change();
        });
    }
};
