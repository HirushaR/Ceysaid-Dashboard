<?php

namespace App\Models;

use App\Enums\TourStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    /** @use HasFactory<\Database\Factories\TourFactory> */
    use HasFactory;

    public const PLANNING_SECTIONS = [
        'itinerary' => 'Day-by-day itinerary',
        'flights' => 'Flights and tickets',
        'hotels' => 'Accommodation',
        'transport' => 'Transport and transfers',
        'activities' => 'Activities and other services',
        'options' => 'Optional extras',
        'inclusions' => 'Inclusions',
        'exclusions' => 'Exclusions',
        'terms' => 'Payment and cancellation terms',
    ];

    private const NORMAL_PRICE_MULTIPLIER = 1.04;

    public const PRICE_TIERS = [
        'adult_single' => 'Adult single',
        'adult_double' => 'Adult double',
        'adult_triple' => 'Adult triple',
        'child_with_bed' => 'Child with bed',
        'child_without_bed' => 'Child without bed',
        'child_under_3' => 'Child below 3',
        'infant' => 'Infant',
    ];

    public function pricingOption(?string $optionId): ?array
    {
        if (! $optionId) {
            return null;
        }

        foreach ($this->pricing_options ?? [] as $option) {
            if (($option['id'] ?? null) === $optionId) {
                return $option;
            }
        }

        return null;
    }

    public function cashPriceFor(string $category, ?string $optionId = null): ?float
    {
        $option = $this->pricingOption($optionId);
        $price = $optionId ? ($option['prices'][$category] ?? null) : ($this->price_tiers[$category] ?? null);
        if ($price !== null && $price !== '') {
            return (float) $price;
        }

        return ! $optionId && $category === 'adult_double' && (float) $this->package_price > 0
            ? $this->cashPrice()
            : null;
    }

    public static function normalPriceFromCash(float $cashPrice): float
    {
        return round($cashPrice * self::NORMAL_PRICE_MULTIPLIER, 2);
    }

    public function cashPrice(): float
    {
        // Fixed-markup worksheets store the normal price. Earlier and manual prices store cash.
        $price = (float) $this->package_price;

        return isset($this->costing['markup_amount'])
            ? round($price / self::NORMAL_PRICE_MULTIPLIER, 2)
            : $price;
    }

    public function normalPrice(): float
    {
        return self::normalPriceFromCash($this->cashPrice());
    }

    public function supplierRatesNeedConfirmation(): bool
    {
        if ($this->pricing_options) {
            foreach ($this->pricing_options as $option) {
                if (! empty($option['supplier_lines']) && empty($option['supplier_confirmed'])) {
                    return true;
                }
            }

            return false;
        }

        return (bool) $this->costing && empty($this->costing['confirmed']);
    }

    public const TYPES = [
        'group_tour' => 'Group tour',
        'fixed_departure' => 'Fixed departure',
        'custom' => 'Custom tour',
    ];

    protected $attributes = ['tour_type' => 'custom'];

    protected $fillable = [
        'tour_code',
        'name',
        'tour_type',
        'departure_date',
        'return_date',
        'package_price',
        'currency',
        'seat_capacity',
        'status',
        'estimated_vendor_cost',
        'notes',
        'planning_details',
        'costing',
        'price_tiers',
        'pricing_options',
    ];

    protected $casts = [
        'planning_details' => 'array',
        'costing' => 'array',
        'price_tiers' => 'array',
        'pricing_options' => 'array',
        'departure_date' => 'date',
        'return_date' => 'date',
        'package_price' => 'decimal:2',
        'estimated_vendor_cost' => 'decimal:2',
        'status' => TourStatus::class,
        'seat_capacity' => 'integer',
    ];

    public function featuredImagePath(): ?string
    {
        $path = $this->planning_details['featured_image'] ?? null;

        return is_string($path) && preg_match('/^tour-covers\/[a-zA-Z0-9-]+\.(?:jpe?g|png)$/D', $path)
            ? $path
            : null;
    }

    public function featuredImageDisk(): string
    {
        return ($this->planning_details['featured_image_disk'] ?? null) === 's3' ? 's3' : 'local';
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function vendorBills(): HasMany
    {
        return $this->hasMany(VendorBill::class);
    }

    public function getBookedSeatsAttribute(): int
    {
        if ($this->relationLoaded('leads')) {
            return (int) $this->leads->sum(fn (Lead $lead) => $lead->occupied_seats);
        }

        return (int) $this->leads()
            ->sum(\Illuminate\Support\Facades\DB::raw(
                'COALESCE(number_of_adults, 0) + COALESCE(number_of_children, 0)'
            ));
    }

    public function getAvailableSeatsAttribute(): ?int
    {
        if ($this->seat_capacity === null) {
            return null;
        }

        return max(0, $this->seat_capacity - $this->booked_seats);
    }

    public function getDepartureMonthAttribute(): string
    {
        return $this->departure_date?->format('M Y') ?? '';
    }

    public function getExpectedSalesAttribute(): float
    {
        $leads = $this->relationLoaded('leads') ? $this->leads : $this->leads()->get();

        return round($leads->sum(fn (Lead $lead) => $lead->booking_price_snapshot['normal_total']
            ?? ((float) $this->package_price * $lead->occupied_seats)), 2);
    }

    public function scopeReusableSource(Builder $query, string $library): Builder
    {
        if ($library === 'standard') {
            $query->whereIn('tour_type', ['group_tour', 'fixed_departure']);
        }

        return $query->open();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', TourStatus::Open);
    }

    public function scopeDeparted(Builder $query): Builder
    {
        return $query->where('status', TourStatus::Departed);
    }
}
