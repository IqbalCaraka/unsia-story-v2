<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu salinan pesan notifikasi yang sudah terkirim ke satu chat.
 *
 * Gunanya hanya satu: supaya penekanan tombol di satu ponsel bisa memperbarui
 * salinan pesan di ponsel penerima yang lain.
 */
class TelegramPesanCallback extends Model
{
    protected $table = 'telegram_pesan_callback';

    protected $fillable = ['callback_request_id', 'chat_id', 'message_id'];

    protected function casts(): array
    {
        return ['message_id' => 'integer'];
    }

    public function callbackRequest(): BelongsTo
    {
        return $this->belongsTo(CallbackRequest::class);
    }
}
