<?php

namespace App\Models;

use App\Enums\RecurringBillingFrequency;
use App\Enums\RecurringFrequency;
use App\Enums\RecurringPlanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RecurringPlan extends Model
{
    protected $fillable = [
        'uuid',
        'customer_id',
        'original_job_id',
        'replaced_from_plan_id',
        'service_id',
        'service_category_id',
        'preferred_artisan_id',
        'country_id',
        'state_id',
        'lga_id',
        'area',
        'street_address',
        'user_location_id',
        'agreed_price',
        'frequency',
        'days_of_week',
        'biweekly_week1_days',
        'biweekly_week2_days',
        'day_of_month',
        'days_of_month',
        'preferred_time',
        'remind_before_days',
        'auto_confirm',
        'allow_artisan_replacement',
        'auto_payment',
        'billing_frequency',
        'next_billing_date',
        'billing_amount',
        'status',
        'stopped_reason',
        'stop_requested_at',
        'stop_request_note',
        'total_occurrences',
        'anchor_date',
        'next_occurrence_date',
    ];

    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2',
            'billing_amount' => 'decimal:2',
            'days_of_week' => 'array',
            'biweekly_week1_days' => 'array',
            'biweekly_week2_days' => 'array',
            'days_of_month' => 'array',
            'anchor_date' => 'date',
            'next_occurrence_date' => 'date',
            'next_billing_date' => 'date',
            'frequency' => RecurringFrequency::class,
            'status' => RecurringPlanStatus::class,
            'billing_frequency' => RecurringBillingFrequency::class,
            'auto_confirm' => 'boolean',
            'allow_artisan_replacement' => 'boolean',
            'auto_payment' => 'boolean',
            'stop_requested_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RecurringPlan $plan): void {
            if (empty($plan->uuid)) {
                $plan->uuid = (string) Str::uuid();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function originalJob(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'original_job_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function preferredArtisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preferred_artisan_id');
    }

    public function userLocation(): BelongsTo
    {
        return $this->belongsTo(UserLocation::class);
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

    public function occurrences(): HasMany
    {
        return $this->hasMany(RecurringOccurrence::class)->orderBy('scheduled_for');
    }

    public function billingPeriods(): HasMany
    {
        return $this->hasMany(RecurringBillingPeriod::class)->orderByDesc('period_start');
    }

    public function replacedFromPlan(): BelongsTo
    {
        return $this->belongsTo(RecurringPlan::class, 'replaced_from_plan_id');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(RecurringPlanDispatch::class);
    }

    public function unavailabilityLogs(): HasMany
    {
        return $this->hasMany(RecurringArtisanUnavailabilityLog::class);
    }

    public function spawnedJobs(): HasMany
    {
        return $this->hasMany(Job::class, 'recurring_plan_id');
    }

    public function isActive(): bool
    {
        return $this->status === RecurringPlanStatus::Active;
    }

    public function isPendingArtisan(): bool
    {
        return $this->status === RecurringPlanStatus::PendingArtisan;
    }
}
