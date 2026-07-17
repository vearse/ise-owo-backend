<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserKyc extends Model
{
    protected $table = 'user_kyc';

    protected $fillable = [
        'user_id', 'nin', 'nin_verified', 'nin_status', 'nin_first_name', 'nin_last_name',
        'nin_date_of_birth', 'nin_gender', 'nin_photo_url', 'nin_verified_at', 'nin_failure_reason',
        'qoreid_response', 'identity_provider_response', 'nin_attempts', 'alt_id_type', 'alt_id_number', 'alt_id_photo',
        'alt_id_verified', 'face_photo', 'face_verified',         'kyc_status', 'kyc_rejection_reason',
        'kyc_approved_at', 'approved_by', 'nin_admin_verification_detail',
    ];

    protected function casts(): array
    {
        return [
            'nin_verified' => 'boolean',
            'alt_id_verified' => 'boolean',
            'face_verified' => 'boolean',
            'nin_verified_at' => 'datetime',
            'nin_date_of_birth' => 'date',
            'kyc_approved_at' => 'datetime',
            'qoreid_response' => 'array',
            'identity_provider_response' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
