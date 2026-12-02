<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Confirmação do e-mail no autocadastro (RN04, revisão da v1.5).
 * Contas já existentes foram criadas pelo Administrador e são consideradas confirmadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('USUARIO', function (Blueprint $table) {
            $table->dateTime('email_verificado_em')->nullable()->after('bloqueado_ate')
                ->comment('Data da confirmação do e-mail; nula enquanto o autocadastro não for confirmado');
        });

        DB::table('USUARIO')->whereNull('email_verificado_em')->update(['email_verificado_em' => DB::raw('data_cadastro')]);
    }

    public function down(): void
    {
        Schema::table('USUARIO', function (Blueprint $table) {
            $table->dropColumn('email_verificado_em');
        });
    }
};
