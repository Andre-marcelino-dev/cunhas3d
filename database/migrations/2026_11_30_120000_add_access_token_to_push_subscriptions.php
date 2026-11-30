<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Liga cada aparelho ao login (token do app) com que ele se inscreveu.
 * Quando esse login acaba (sair da conta, senha redefinida, token vencido),
 * o aparelho deixa de receber os avisos dos pedidos daquele cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('access_token_id')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->dropColumn('access_token_id');
        });
    }
};
