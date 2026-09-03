<?php

namespace App\Models;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Enums\HandshakeStatus;
use App\Enums\JobAssignmentMode;
use App\Enums\JobPublicationStatus;
use App\Enums\JobStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Job extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'customer_id', 'customer_bundle_id', 'recurring_plan_id', 'wants_recurring', 'artisan_id', 'service_category_id', 'service_id', 'service_package_id',
        'title', 'description',
        'country_id', 'state_id', 'lga_id', 'area', 'street_address', 'user_location_id',
        'scheduled_date', 'scheduled_time', 'scheduled_at', 'rescheduled_at',
        'reschedule_requested_at', 'needs_reschedule_ack', 'follow_up_at',
        'publication_status', 'assignment_mode', 'target_artisan_id', 'attribution_showcase_video_id', 'customer_selects_artisan',
        'status', 'price_type', 'suggested_price', 'offered_price', 'agreed_price',
        'handshake_pending_price', 'handshake_status', 'handshake_updated_at',
        'duration_hours',
        'cancellation_reason', 'cancellation_reason_code', 'cancellation_note', 'cancellation_party',
        'cancelled_at', 'cancelled_by', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'scheduled_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'reschedule_requested_at' => 'datetime',
            'needs_reschedule_ack' => 'boolean',
            'follow_up_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'publication_status' => JobPublicationStatus::class,
            'assignment_mode' => JobAssignmentMode::class,
            'status' => JobStatus::class,
            'cancellation_party' => CancellationParty::class,
            'cancellation_reason_code' => CancellationReasonCode::class,
            'customer_selects_artisan' => 'boolean',
            'wants_recurring' => 'boolean',
            'suggested_price' => 'decimal:2',
            'offered_price' => 'decimal:2',
            'agreed_price' => 'decimal:2',
            'handshake_pending_price' => 'decimal:2',
            'handshake_status' => HandshakeStatus::class,
            'handshake_updated_at' => 'datetime',
            'duration_hours' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Job $job): void {
            if (empty($job->uuid)) {
                $job->uuid = (string) Str::uuid();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function recurringPlan(): BelongsTo
    {
        return $this->belongsTo(RecurringPlan::class);
    }

    /** Recurring plan created from this job (original booking). */
    public function sourceRecurringPlan(): HasOne
    {
        return $this->hasOne(RecurringPlan::class, 'original_job_id');
    }

    public function recurringOccurrence(): HasOne
    {
        return $this->hasOne(RecurringOccurrence::class, 'job_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function targetArtisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_artisan_id');
    }

    public function attributionShowcaseVideo(): BelongsTo
    {
        return $this->belongsTo(ShowcaseVideo::class, 'attribution_showcase_video_id');
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function servicePackage(): BelongsTo
    {
        return $this->belongsTo(ServicePackage::class);
    }

    public function userLocation(): BelongsTo
    {
        return $this->belongsTo(UserLocation::class, 'user_location_id');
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

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function media(): HasMany
    {
        return $this->hasMany(JobMedia::class)->orderBy('sort_order');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(JobDispatch::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(JobEvent::class)->orderBy('created_at');
    }

    public function review(): HasOne
    {
        return $this->hasOne(JobReview::class, 'job_id');
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(JobCancellation::class, 'job_id');
    }

    public function artisanEarning(): HasOne
    {
        return $this->hasOne(ArtisanEarning::class, 'job_id');
    }

    public function jobPayment(): HasOne
    {
        return $this->hasOne(JobPayment::class, 'job_id');
    }

    public function plans(): MorphMany
    {
        return $this->morphMany(Plan::class, 'remindable');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(JobDispute::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function issueReports(): HasMany
    {
        return $this->hasMany(JobIssueReport::class);
    }

    public function dispatchEvents(): HasMany
    {
        return $this->hasMany(JobDispatchEvent::class);
    }

    public function jobSosAlerts(): HasMany
    {
        return $this->hasMany(JobSosAlert::class);
    }

    /**
     * Single open SOS session for this job (ended_at null), latest by id.
     *
     * @return HasOne<JobSosAlert, Job>
     */
    public function openSosAlert(): HasOne
    {
        return $this->hasOne(JobSosAlert::class)->whereNull('job_sos_alerts.ended_at')->orderByDesc('job_sos_alerts.id');
    }

    /**
     * Routine operational queues (omit drafts unless explicitly audited).
     *
     * @param  Builder<Job>  $query
     */
    public function scopeOperational(Builder $query): void
    {
        $query->where('publication_status', JobPublicationStatus::Published);
    }

    public function isDraft(): bool
    {
        return $this->publication_status === JobPublicationStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->publication_status === JobPublicationStatus::Published;
    }
}
