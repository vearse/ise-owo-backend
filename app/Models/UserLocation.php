<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLocation extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'country_id',
        'state_id',
        'lga_id',
        'area',
        'street_address',
        'latitude',
        'longitude',
        'place_id',
        'map_provider',
        'location_accuracy_meters',
        'is_default',
        'address_verification_reference_id',
        'address_verification_status',
        'address_verified',
        'address_verified_at',
        'address_verification_payload',
        'address_manual_verified_at',
        'address_manual_verified_by_admin_id',
        'address_manual_verification_note',
    ];

    protected static function booted(): void
    {
        static::saving(function (UserLocation $location): void {
            if ($location->isDirty(['street_address', 'state_id', 'lga_id', 'country_id', 'area']) && $location->exists) {
                $location->address_verified = false;
                $location->address_verified_at = null;
                $location->address_verification_reference_id = null;
                $location->address_verification_status = 'not_started';
                $location->address_verification_payload = null;
                $location->address_manual_verified_at = null;
                $location->address_manual_verified_by_admin_id = null;
                $location->address_manual_verification_note = null;
            }
        });
    }

    protected $hidden = [
        'address_verification_payload',
        'latitude',
        'longitude',
        'place_id',
        'map_provider',
        'location_accuracy_meters',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'address_verified' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'location_accuracy_meters' => 'integer',
            'address_verification_payload' => 'array',
            'address_verified_at' => 'datetime',
            'address_manual_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }

    public function addressManualVerifiedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'address_manual_verified_by_admin_id');
    }
}
