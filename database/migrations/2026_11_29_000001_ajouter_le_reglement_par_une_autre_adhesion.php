<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('adhesions', function (Blueprint $table) {
            $table->foreignId('reglee_par_adhesion_id')
                ->nullable()
                ->after('mode_reglement')
                ->constrained('adhesions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('adhesions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reglee_par_adhesion_id');
        });
    }
};
