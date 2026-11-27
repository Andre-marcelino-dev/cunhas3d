<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Caixa de notificações dentro do app: push_messages passa a guardar também os avisos
 * de pedido de cada cliente (user_id preenchido). Novidades e produtos novos ficam com user_id vazio (para todos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('push_messages', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
    }
};
