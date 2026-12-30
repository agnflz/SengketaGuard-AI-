<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseEvidence extends Model
{
    use HasFactory;

    protected $table = 'case_evidences';

    protected $fillable = [
        'case_id',
        'evidence_type',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    // Relasi ke kasus sengketa
    public function disputeCase(): BelongsTo
    {
        return $this->belongsTo(DisputeCase::class, 'case_id');
    }
}
