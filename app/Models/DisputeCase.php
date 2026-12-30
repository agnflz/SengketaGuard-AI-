<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DisputeCase extends Model
{
    use HasFactory;

    protected $table = 'dispute_cases';

    protected $fillable = [
        'user_id',
        'case_code',
        'marketplace',
        'order_id',
        'dispute_category',
        'claim_reason',
        'deadline',
        'sales_amount',
        'marketplace_fee',
        'expected_payout',
        'actual_payout',
        'discrepancy_amount',
        'transaction_data',
        'csv_file_path',
        'ai_recommendation',
        'appeal_text',
        'final_pdf_path',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'submitted_at' => 'datetime',
            'sales_amount' => 'decimal:2',
            'marketplace_fee' => 'decimal:2',
            'expected_payout' => 'decimal:2',
            'actual_payout' => 'decimal:2',
            'discrepancy_amount' => 'decimal:2',
            'transaction_data' => 'array',
        ];
    }

    // Relasi ke pemilik kasus
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi ke bukti kasus
    public function evidences(): HasMany
    {
        return $this->hasMany(CaseEvidence::class, 'case_id');
    }

    // Relasi ke aktivitas AI
    public function aiActivityLogs(): HasMany
    {
        return $this->hasMany(AiActivityLog::class, 'case_id');
    }

    // Relasi ke riwayat approval
    public function approvalAudits(): HasMany
    {
        return $this->hasMany(ApprovalAudit::class, 'case_id');
    }

    // Relasi ke arsip kasus
    public function archiveRecord(): HasOne
    {
        return $this->hasOne(ArchiveRecord::class, 'case_id');
    }

    // Relasi ke Mock Shopee Inbox
    public function mockShopeeInbox(): HasMany
    {
        return $this->hasMany(MockShopeeInbox::class, 'case_id');
    }
}
