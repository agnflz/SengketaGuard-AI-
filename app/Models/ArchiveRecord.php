<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchiveRecord extends Model
{
    use HasFactory;

    protected $table = 'archive_records';

    protected $fillable = [
        'case_id',
        'archive_code',
        'marketplace_ticket_id',
        'final_pdf_path',
        'archive_status',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Arsip merupakan milik satu kasus sengketa.
     */
    public function disputeCase(): BelongsTo
    {
        return $this->belongsTo(DisputeCase::class, 'case_id');
    }
}
