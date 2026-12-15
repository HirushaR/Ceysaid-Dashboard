<?php

namespace App\Livewire\Admin\Tours\Concerns;

use App\Models\Tour;
use App\Models\TourDestination;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait EditsPlanningDetails
{
    public array $planning_details = [];

    public array $costing = [];

    public function costingCurrencies(): array
    {
        return [
            'USD' => 'US Dollar',
            'LKR' => 'Sri Lankan Rupee',
            'THB' => 'Thai Baht',
            'CNY' => 'Chinese Yuan',
            'JPY' => 'Japanese Yen',
            'SGD' => 'Singapore Dollar',
            'MYR' => 'Malaysian Ringgit',
            'IDR' => 'Indonesian Rupiah',
            'VND' => 'Vietnamese Dong',
            'INR' => 'Indian Rupee',
            'AED' => 'UAE Dirham',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'AUD' => 'Australian Dollar',
            'NZD' => 'New Zealand Dollar',
            'CAD' => 'Canadian Dollar',
            'KRW' => 'South Korean Won',
            'HKD' => 'Hong Kong Dollar',
            'TRY' => 'Turkish Lira',
        ];
    }

    public function costingRateCurrencies(): array
    {
        $used = array_column($this->costing['lines'] ?? [], 'currency');

        return array_values(array_intersect(array_diff(array_keys($this->costingCurrencies()), ['LKR']), $used));
    }

    public function addCostComponent(): void
    {
        if ($this->costing === []) {
            $this->costing = ['lines' => [], 'exchange_rates' => [], 'markup_amount' => 0, 'confirmed' => false];
        }
        if (count($this->costing['lines']) < 50) {
            $this->costing['confirmed'] = false;
            $this->costing['lines'][] = ['description' => '', 'rate' => null, 'currency' => 'USD'];
        }
    }

    public function removeCostComponent(int $index): void
    {
        unset($this->costing['lines'][$index]);
        $this->costing['confirmed'] = false;
        $this->costing['lines'] = array_values($this->costing['lines'] ?? []);
        if ($this->costing['lines'] === []) {
            $this->costing = [];
        }
    }

    public function updatedCosting(mixed $value, string $key): void
    {
        if ($key !== 'confirmed') {
            $this->costing['confirmed'] = false;
        }
    }

    public function costingTotals(int $travellers): array
    {
        $cost = $this->supplierCostPerPerson($this->costing);
        $cash = round($cost + (float) ($this->costing['markup_amount'] ?? 0), 2);
        $sell = Tour::normalPriceFromCash($cash);

        return [
            'cost' => $cost,
            'cash' => $cash,
            'sell' => $sell,
            'total' => round($sell * $travellers, 2),
            'profit' => round(($sell - $cost) * $travellers, 2),
        ];
    }

    protected function loadCosting(?array $costing): void
    {
        $this->costing = $costing ?? [];
        if ($this->costing !== []) {
            $this->costing['lines'] = array_map(fn (array $line) => $line + ['currency' => 'USD'], $this->costing['lines'] ?? []);
            $this->costing['exchange_rates'] ??= array_filter(['USD' => $this->costing['fx'] ?? null]);
            unset($this->costing['fx']);
        }
        if (array_key_exists('markup', $this->costing)) {
            $this->costing['markup_amount'] ??= round($this->supplierCostPerPerson($this->costing) * (float) $this->costing['markup'] / 100, 2);
            unset($this->costing['markup']);
        }
    }

    private function supplierCostPerPerson(array $costing): float
    {
        return round(collect($costing['lines'] ?? [])->sum(function ($line) use ($costing) {
            $currency = $line['currency'] ?? 'USD';
            $exchangeRate = $currency === 'LKR' ? 1 : (float) ($costing['exchange_rates'][$currency] ?? 0);

            return (float) ($line['rate'] ?? 0) * $exchangeRate;
        }), 2);
    }

    protected function applyCosting(array $data): array
    {
        if (empty($data['costing']['lines'])) {
            $data['costing'] = null;

            return $data;
        }

        $data['costing']['exchange_rates'] = array_intersect_key(
            $data['costing']['exchange_rates'] ?? [], array_flip($this->costingRateCurrencies()),
        );
        $totals = $this->costingTotals(1);
        if ($totals['sell'] > 999999999999.99) {
            throw ValidationException::withMessages(['costing.lines' => 'The calculated selling price exceeds the maximum that can be saved.']);
        }

        $data['currency'] = 'LKR';
        $data['package_price'] = $totals['sell'];

        return $data;
    }

    public function addHotel(): void
    {
        $this->planning_details['hotel_rows'] ??= [];
        if (count($this->planning_details['hotel_rows']) < 50) {
            $this->planning_details['hotel_rows'][] = ['name' => '', 'room_category' => '', 'notes' => ''];
        }
    }

    public function addFlight(): void
    {
        $this->planning_details['flight_rows'] ??= [];
        if (count($this->planning_details['flight_rows']) < 50) {
            $this->planning_details['flight_rows'][] = [
                'flight_number' => '', 'date' => '', 'sector' => '', 'departure' => '', 'arrival' => '',
            ];
        }
    }

    public function removeTravelRow(string $section, int $index): void
    {
        abort_unless(in_array($section, ['hotel_rows', 'flight_rows'], true), 422);
        unset($this->planning_details[$section][$index]);
        $this->planning_details[$section] = array_values($this->planning_details[$section] ?? []);
    }

    public function applyFitTerms(): void
    {
        foreach (config('tour-quotation.fit_preset') as $key => $value) {
            if (blank($this->planning_details[$key] ?? null)) {
                $this->planning_details[$key] = $value;
            }
        }
        $this->planning_details['fit_terms'] = true;
    }

    protected function planningRules(?string $savedDestination = null): array
    {
        $textSections = array_unique([...array_keys(Tour::PLANNING_SECTIONS), ...array_keys(config('tour-quotation.policy_sections'))]);

        return [
            'planning_details' => ['array:'.implode(',', [...$textSections, 'destination', 'valid_until', 'hotel_rows', 'flight_rows', 'fit_terms'])],
            'costing' => ['array:lines,exchange_rates,markup_amount,confirmed'],
            'costing.lines' => ['array', 'max:50'],
            'costing.lines.*' => ['array:description,rate,currency'],
            'costing.lines.*.description' => ['required', 'string', 'max:255'],
            'costing.lines.*.rate' => Rule::forEach(function ($value, string $attribute) {
                $index = explode('.', $attribute)[2];
                $currency = $this->costing['lines'][$index]['currency'] ?? 'USD';

                return ['required', 'numeric', $currency === 'LKR' ? 'between:0,999999999999.99' : 'between:0,100000'];
            }),
            'costing.lines.*.currency' => ['required', Rule::in(array_keys($this->costingCurrencies()))],
            'costing.exchange_rates' => ['array:'.implode(',', array_diff(array_keys($this->costingCurrencies()), ['LKR']))],
            ...array_fill_keys(array_map(fn ($currency) => 'costing.exchange_rates.'.$currency, $this->costingRateCurrencies()), ['required', 'numeric', 'between:0.000001,10000']),
            'costing.markup_amount' => ['required_with:costing.lines', 'numeric', 'decimal:0,2', 'between:0,500000000000'],
            'costing.confirmed' => ['boolean'],
            'planning_details.destination' => ['nullable', 'string', Rule::in([...TourDestination::activeNames(), $savedDestination])],
            'planning_details.valid_until' => ['nullable', 'date_format:Y-m-d'],
            ...array_fill_keys(array_map(fn ($key) => 'planning_details.'.$key, $textSections), ['nullable', 'string', 'max:10000']),
            'planning_details.fit_terms' => ['sometimes', 'boolean'],
            'planning_details.hotel_rows' => ['sometimes', 'array', 'list', 'max:50'],
            'planning_details.hotel_rows.*' => ['array:name,room_category,notes'],
            'planning_details.hotel_rows.*.name' => ['required', 'string', 'max:255'],
            'planning_details.hotel_rows.*.room_category' => ['nullable', 'string', 'max:255'],
            'planning_details.hotel_rows.*.notes' => ['nullable', 'string', 'max:2000'],
            'planning_details.flight_rows' => ['sometimes', 'array', 'list', 'max:50'],
            'planning_details.flight_rows.*' => ['array:flight_number,date,sector,departure,arrival'],
            'planning_details.flight_rows.*.flight_number' => ['required', 'string', 'max:30'],
            'planning_details.flight_rows.*.date' => ['nullable', 'date_format:Y-m-d'],
            'planning_details.flight_rows.*.sector' => ['nullable', 'string', 'max:255'],
            'planning_details.flight_rows.*.departure' => ['nullable', 'date_format:H:i'],
            'planning_details.flight_rows.*.arrival' => ['nullable', 'date_format:H:i'],
        ];
    }
}
