<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Mensagem enviada pelo "Fale conosco" (site ou app), opcionalmente sobre um produto */
class ContactMessage extends Model
{
    protected $fillable = ['user_id', 'product_id', 'name', 'email', 'phone', 'subject', 'message', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ContactReply::class)->oldest();
    }

    /** Número no formato do wa.me (55 + DDD + número), usando o telefone da conta se a mensagem veio sem */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) ($this->phone ?: $this->user?->phone));
        if (strlen($digits) < 10) {
            return null;
        }

        return strlen($digits) <= 11 ? '55'.$digits : $digits;
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }
}
