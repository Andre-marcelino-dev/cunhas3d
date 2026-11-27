<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Notificações da caixa do app.
 * user_id vazio = novidade/produto novo (para todos); preenchido = aviso de pedido de um cliente.
 */
class PushMessage extends Model
{
    protected $fillable = ['user_id', 'title', 'body', 'url', 'kind', 'sent', 'failed'];

    /** O que um cliente (ou visitante, com $userId nulo) vê na caixa de notificações */
    public function scopeVisibleTo($query, ?int $userId)
    {
        return $query->where(fn ($q) => $q->whereNull('user_id')->when($userId, fn ($q) => $q->orWhere('user_id', $userId)));
    }
}
