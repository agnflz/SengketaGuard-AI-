<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiActivityLog extends Model
{
    use HasFactory;

    protected $table = 'ai_activity_logs';

    protected $fillable = [
        'case_id',
        'activity_type',
        'activity_status',
        'tool_name',
        'description',
        'input_data',
        'output_data',
        'duration_ms',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'input_data' => 'array',
            'output_data' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    // Relasi ke kasus sengketa
    public function disputeCase(): BelongsTo
    {
        return $this->belongsTo(DisputeCase::class, 'case_id');
    }
}
