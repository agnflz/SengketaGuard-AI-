<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MockShopeeInbox extends Model
{
    use HasFactory;

    protected $table = 'mock_shopee_inbox';

    protected $fillable = [
        'case_id',
        'external_ticket_id',
        'order_id',
        'subject',
        'message',
        'payload',
        'status',
        'sent_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    // Relasi ke kasus sengketa
    public function disputeCase(): BelongsTo
    {
        return $this->belongsTo(DisputeCase::class, 'case_id');
    }
}
