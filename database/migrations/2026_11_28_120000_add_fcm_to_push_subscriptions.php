<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notificações do app Android instalado (APK) pelo Firebase.
 * O mesmo cadastro de aparelhos guarda os dois tipos:
 *  - tipo "web": navegador/app pelo link (Web Push), com endpoint + chaves
 *  - tipo "fcm": app Android instalado, o token do Firebase fica em "endpoint" e não tem chaves
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->string('tipo', 10)->default('web')->after('user_id');
            $table->string('public_key', 255)->nullable()->change();
            $table->string('auth_token', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
