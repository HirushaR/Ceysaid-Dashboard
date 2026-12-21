<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'reference_id',
        'customer_name',
        'customer_id',
        'platform',
        'meta_ad_id',
        'meta_ctwa_clid',
        'tour',
        'message',
        'created_by',
        'assigned_to',
        'assigned_operator',
        'visa_assigned_to',
        'status',
        'contact_method',
        'contact_value',
        'subject',
        'country',
        'destination',
        'number_of_adults',
        'number_of_children',
        'number_of_infants',
        'priority',
        'arrival_date',
        'depature_date',
        'number_of_days',
        'tour_details',
        'air_ticket_status',
        'hotel_status',
        'visa_status',
        'land_package_status',
        'archived_at',
        'archived_by',
        'is_group_lead',
        'tour_id',
        'room_plan',
        'booking_price_snapshot',
        'selected_pricing_option',
        'is_cruise_lead',
        'is_other_lead',
        'other_lead_status',
        'other_lead_details',
        'other_lead_start_date',
        'other_lead_end_date',
    ];

    protected $casts = [
        'tour_details' => 'array',
        'room_plan' => 'array',
        'booking_price_snapshot' => 'array',
        'arrival_date' => 'date',
        'depature_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'archived_at' => 'datetime',
        'is_group_lead' => 'boolean',
        'is_cruise_lead' => 'boolean',
        'is_other_lead' => 'boolean',
        'other_lead_status' => \App\Enums\OtherLeadStatus::class,
        'other_lead_start_date' => 'date',
        'other_lead_end_date' => 'date',
    ];

    public function tourMaster()
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    public function getBookedPaxAttribute(): int
    {
        return (int) ($this->number_of_adults ?? 0)
            + (int) ($this->number_of_children ?? 0)
            + (int) ($this->number_of_infants ?? 0);
    }

    public function getOccupiedSeatsAttribute(): int
    {
        return (int) ($this->number_of_adults ?? 0) + (int) ($this->number_of_children ?? 0);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignedOperator()
    {
        return $this->belongsTo(User::class, 'assigned_operator');
    }

    public function visaAssignee()
    {
        return $this->belongsTo(User::class, 'visa_assigned_to');
    }

    public function callCenterCalls()
    {
        return $this->hasMany(CallCenterCall::class);
    }

    public function preDepartureCall()
    {
        return $this->hasOne(CallCenterCall::class)->where('call_type', CallCenterCall::CALL_TYPE_PRE_DEPARTURE);
    }

    public function postArrivalCall()
    {
        return $this->hasOne(CallCenterCall::class)->where('call_type', CallCenterCall::CALL_TYPE_POST_ARRIVAL);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments()
    {
        return $this->hasMany(\App\Models\Attachment::class);
    }

    public function leadCosts()
    {
        return $this->hasMany(LeadCost::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function quote()
    {
        return $this->hasOne(Quote::class)->latestOfMany('revision');
    }

    public function quotes()
    {
        return $this->hasMany(Quote::class)->orderByDesc('revision');
    }

    public function customerPayments()
    {
        return $this->hasManyThrough(CustomerPayment::class, Invoice::class);
    }

    public function vendorBills()
    {
        return $this->hasManyThrough(VendorBill::class, Invoice::class);
    }

    public function actionLogs()
    {
        return $this->hasMany(LeadActionLog::class)->orderBy('created_at', 'desc');
    }

    public function notes()
    {
        return $this->hasMany(LeadNote::class)->orderBy('created_at', 'desc');
    }

    public function whatsAppConversation()
    {
        return $this->hasOne(WhatsAppConversation::class, 'lead_id');
    }

    public function adUrl(): ?string
    {
        if ($this->relationLoaded('whatsAppConversation') || $this->whatsAppConversation) {
            $url = $this->whatsAppConversation?->adUrl();
            if ($url) {
                return $url;
            }
        }

        if (filled($this->meta_ad_id)) {
            return 'https://www.facebook.com/adsmanager/manage/ads?selected_ad_ids='.$this->meta_ad_id;
        }

        return null;
    }

    /**
     * Mark all notes on this lead as read by the given user (by user id).
     */
    public function markNotesAsReadBy(int $userId): void
    {
        foreach ($this->notes as $note) {
            $note->markAsReadBy($userId);
        }
    }

    public function archivedBy()
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    // Analytics Scopes
    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public function scopeForSalesTourEditing(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $owned) use ($user) {
            $owned->where('created_by', $user->id)
                ->orWhere(function (Builder $travel) use ($user) {
                    $travel->excludingOtherLeads();
                    if (! $user->isManager()) {
                        $travel->where('assigned_to', $user->id);
                    }
                });
        });
    }

    public function scopeBySalesUser($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    public function scopeByLeadSource($query, $source)
    {
        return $query->where('platform', $source);
    }

    public function scopeByPipelineStage($query, $stage)
    {
        return $query->where('status', $stage);
    }

    public function scopeAssigned($query)
    {
        return $query->whereNotNull('assigned_to');
    }

    public function scopeConverted($query)
    {
        return $query->whereIn('status', [
            LeadStatus::CONFIRMED->value,
            LeadStatus::OPERATION_COMPLETE->value,
            LeadStatus::DOCUMENT_UPLOAD_COMPLETE->value,
        ]);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', ['mark_closed', 'operation_complete']);
    }

    public function scopeByDestination($query, $destination)
    {
        return $query->where('destination', $destination);
    }

    public function scopeWithRevenue($query)
    {
        return $query->whereHas('invoices', function ($q) {
            $q->where('status', 'paid');
        });
    }

    public function scopeNotArchived($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Main pipeline / dashboards: exclude lightweight "other leads" (sales-only records).
     */
    public function scopeExcludingOtherLeads(Builder $query): Builder
    {
        return $query->where('is_other_lead', false);
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Leads the user may select when creating invoices or quotes (sales/ops: assigned only).
     */
    public function scopeForFinanceLeadSelection(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? auth()->user();
        if (! $user || $user->canViewAllInvoices()) {
            return $query;
        }
        if ($user->isSales()) {
            return $query->where('assigned_to', $user->id);
        }
        if ($user->isOperation()) {
            return $query->where('assigned_operator', $user->id);
        }

        return $query;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
