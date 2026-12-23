<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalAudit extends Model
{
    use HasFactory;

    protected $table = 'approval_audits';

    protected $fillable = [
        'case_id',
        'acted_by',
        'action',
        'notes',
        'previous_status',
        'new_status',
    ];

    // Relasi ke kasus sengketa
    public function disputeCase(): BelongsTo
    {
        return $this->belongsTo(DisputeCase::class, 'case_id');
    }

    // User yang melakukan tindakan
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
