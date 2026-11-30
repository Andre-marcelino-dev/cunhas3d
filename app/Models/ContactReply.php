<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Resposta da loja a uma mensagem do "Fale conosco" */
class ContactReply extends Model
{
    protected $fillable = ['contact_message_id', 'body', 'channel'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class, 'contact_message_id');
    }
}
