<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // MySQL: Modificar o enum para incluir 'desenvolvedor'
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['cliente', 'adm', 'gerente', 'desenvolvedor'])
                  ->default('cliente')
                  ->change();
        });
    }

    public function down(): void
    {
        // Reverter para o enum original sem 'desenvolvedor'
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['cliente', 'adm', 'gerente'])
                  ->default('cliente')
                  ->change();
        });
    }
};

