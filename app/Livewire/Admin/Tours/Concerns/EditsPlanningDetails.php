<?php

namespace App\Livewire\Admin\Tours\Concerns;

use App\Models\Tour;
use App\Models\TourDestination;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

trait EditsPlanningDetails
{
    public array $planning_details = [];

    public array $costing = [];

    public array $price_tiers = [];

    public array $pricing_options = [];

    protected function normalizePricingOptions(): void
    {
        ksort($this->pricing_options, SORT_NUMERIC);
        $this->pricing_options = array_values($this->pricing_options);
        foreach ($this->pricing_options as &$option) {
            foreach (['flight_rows', 'supplier_lines'] as $section) {
                if (isset($option[$section])) {
                    ksort($option[$section], SORT_NUMERIC);
                    $option[$section] = array_values($option[$section]);
                }
            }
        }
        unset($option);
    }

    public function addPricingOption(): void
    {
        if (count($this->pricing_options) >= 10) {
            return;
        }
        $this->pricing_options[] = [
            'id' => (string) Str::uuid(),
            'name' => 'Option '.(count($this->pricing_options) + 1),
            'notes' => '',
            'departure_date' => null,
            'return_date' => null,
            'flight_rows' => [],
            'prices' => count($this->pricing_options) === 0 ? $this->price_tiers : [],
            'supplier_lines' => [],
            'exchange_rates' => [],
            'supplier_confirmed' => false,
        ];
    }

    public function removePricingOption(int $index): void
    {
        unset($this->pricing_options[$index]);
        $this->pricing_options = array_values($this->pricing_options);
    }

    public function copyPricingOption(int $index): void
    {
        if (! isset($this->pricing_options[$index]) || count($this->pricing_options) >= 10) {
            return;
        }
        $copy = $this->pricing_options[$index];
        $copy['id'] = (string) Str::uuid();
        $copy['name'] .= ' copy';
        $copy['departure_date'] = null;
        $copy['return_date'] = null;
        $copy['flight_rows'] = [];
        $copy['supplier_confirmed'] = false;
        $this->pricing_options[] = $copy;
    }

    public function addOptionFlight(int $index): void
    {
        if (! isset($this->pricing_options[$index]) || count($this->pricing_options[$index]['flight_rows'] ?? []) >= 10) {
            return;
        }
        $this->pricing_options[$index]['flight_rows'][] = [
            'flight_number' => '', 'date' => null, 'sector' => '', 'departure' => null, 'arrival' => null,
        ];
    }

    public function addOptionSupplierLine(int $index): void
    {
        if (! isset($this->pricing_options[$index]) || count($this->pricing_options[$index]['supplier_lines'] ?? []) >= 50) {
            return;
        }
        $this->pricing_options[$index]['supplier_lines'][] = ['description' => '', 'category' => 'all', 'rate' => null, 'currency' => 'USD'];
        $this->pricing_options[$index]['supplier_confirmed'] = false;
    }

    public function removeOptionSupplierLine(int $optionIndex, int $lineIndex): void
    {
        unset($this->pricing_options[$optionIndex]['supplier_lines'][$lineIndex]);
        $this->pricing_options[$optionIndex]['supplier_lines'] = array_values($this->pricing_options[$optionIndex]['supplier_lines'] ?? []);
        $this->pricing_options[$optionIndex]['supplier_confirmed'] = false;
    }

    public function optionRateCurrencies(int $index): array
    {
        $used = array_column($this->pricing_options[$index]['supplier_lines'] ?? [], 'currency');

        return array_values(array_intersect(array_diff(array_keys($this->costingCurrencies()), ['LKR']), $used));
    }

    public function optionCostPerCategory(int $index, string $category): float
    {
        $option = $this->pricing_options[$index] ?? [];

        return round(collect($option['supplier_lines'] ?? [])->sum(function ($line) use ($option, $category) {
            if (! in_array($line['category'] ?? 'all', ['all', $category], true)) {
                return 0;
            }
            $currency = $line['currency'] ?? 'USD';
            $fx = $currency === 'LKR' ? 1 : (float) ($option['exchange_rates'][$currency] ?? 0);

            return (float) ($line['rate'] ?? 0) * $fx;
        }), 2);
    }

    public function updatedPricingOptions(mixed $value, string $key): void
    {
        if (preg_match('/^(\d+)\.(?:supplier_lines|exchange_rates)\b/', $key, $matches)) {
            $this->pricing_options[(int) $matches[1]]['supplier_confirmed'] = false;
        }
    }

    public function removeOptionFlight(int $optionIndex, int $flightIndex): void
    {
        unset($this->pricing_options[$optionIndex]['flight_rows'][$flightIndex]);
        $this->pricing_options[$optionIndex]['flight_rows'] = array_values($this->pricing_options[$optionIndex]['flight_rows'] ?? []);
    }

    protected function loadPricingOptions(Tour $tour): void
    {
        $this->pricing_options = $tour->pricing_options ?? [];
        $this->pricing_options = array_map(fn (array $option) => $option + [
            'supplier_lines' => [], 'exchange_rates' => [], 'supplier_confirmed' => false,
        ], $this->pricing_options);
        if ($this->pricing_options === [] && $tour->price_tiers) {
            $this->pricing_options = [[
                'id' => (string) Str::uuid(), 'name' => 'Option 1', 'notes' => '',
                'departure_date' => null, 'return_date' => null,
                'flight_rows' => [], 'prices' => $tour->price_tiers,
                'supplier_lines' => [], 'exchange_rates' => [], 'supplier_confirmed' => false,
            ]];
        }
    }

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
        if (! empty($data['pricing_options'])) {
            ksort($data['pricing_options'], SORT_NUMERIC);
            $data['pricing_options'] = array_values($data['pricing_options']);
            $firstPrices = array_filter($data['pricing_options'][0]['prices'] ?? [], fn ($price) => $price !== null && $price !== '');
            $data['price_tiers'] = $firstPrices;
            foreach ($data['pricing_options'] as $index => &$option) {
                foreach (['flight_rows', 'supplier_lines'] as $section) {
                    if (isset($option[$section])) {
                        ksort($option[$section], SORT_NUMERIC);
                        $option[$section] = array_values($option[$section]);
                    }
                }
                $option['prices'] = array_filter($option['prices'] ?? [], fn ($price) => $price !== null && $price !== '');
                $option['exchange_rates'] = array_intersect_key(
                    $option['exchange_rates'] ?? [], array_flip($this->optionRateCurrencies($index)),
                );
            }
            unset($option);
        }
        if (empty($data['costing']['lines'])) {
            $data['costing'] = null;

            $data['price_tiers'] = array_filter($data['price_tiers'] ?? [], fn ($price) => $price !== null && $price !== '');
            if ($data['price_tiers'] && $data['currency'] !== 'LKR') {
                throw ValidationException::withMessages(['currency' => 'Traveller category prices require the tour currency to be LKR.']);
            }
            if (isset($data['price_tiers']['adult_double'])) {
                $data['package_price'] = $data['price_tiers']['adult_double'];
            }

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
        $data['price_tiers'] = array_filter($data['price_tiers'] ?? [], fn ($price) => $price !== null && $price !== '');
        $data['package_price'] = isset($data['price_tiers']['adult_double'])
            ? Tour::normalPriceFromCash((float) $data['price_tiers']['adult_double'])
            : $totals['sell'];
        if ($data['package_price'] > 999999999999.99) {
            throw ValidationException::withMessages(['price_tiers.adult_double' => 'The normal price exceeds the maximum that can be saved.']);
        }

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
            'costing.lines.*.rate' => ['required', 'numeric', 'min:0'],
            'costing.lines.*.currency' => ['required', Rule::in(array_keys($this->costingCurrencies()))],
            'costing.exchange_rates' => ['array:'.implode(',', array_diff(array_keys($this->costingCurrencies()), ['LKR']))],
            ...array_fill_keys(array_map(fn ($currency) => 'costing.exchange_rates.'.$currency, $this->costingRateCurrencies()), ['required', 'numeric', 'between:0.000001,10000']),
            'costing.markup_amount' => ['required_with:costing.lines', 'numeric', 'decimal:0,2', 'between:0,500000000000'],
            'costing.confirmed' => ['boolean'],
            'price_tiers' => ['array:'.implode(',', array_keys(Tour::PRICE_TIERS))],
            ...array_fill_keys(array_map(fn ($key) => 'price_tiers.'.$key, array_keys(Tour::PRICE_TIERS)), ['nullable', 'numeric', 'decimal:0,2', 'between:0,961538461538.45']),
            'pricing_options' => ['array', 'list', 'max:10'],
            'pricing_options.*' => ['array:id,name,notes,departure_date,return_date,flight_rows,prices,supplier_lines,exchange_rates,supplier_confirmed'],
            'pricing_options.*.id' => ['required', 'uuid', 'distinct'],
            'pricing_options.*.name' => ['required', 'string', 'max:120'],
            'pricing_options.*.notes' => ['nullable', 'string', 'max:500'],
            'pricing_options.*.departure_date' => ['nullable', 'date_format:Y-m-d'],
            'pricing_options.*.return_date' => ['nullable', 'date_format:Y-m-d'],
            'pricing_options.*.prices' => ['array:'.implode(',', array_keys(Tour::PRICE_TIERS))],
            ...array_fill_keys(array_map(fn ($key) => 'pricing_options.*.prices.'.$key, array_keys(Tour::PRICE_TIERS)), ['nullable', 'numeric', 'decimal:0,2', 'between:0,961538461538.45']),
            'pricing_options.*.flight_rows' => ['array', 'list', 'max:10'],
            'pricing_options.*.flight_rows.*' => ['array:flight_number,date,sector,departure,arrival'],
            'pricing_options.*.flight_rows.*.flight_number' => ['required', 'string', 'max:30'],
            'pricing_options.*.flight_rows.*.date' => ['nullable', 'date_format:Y-m-d'],
            'pricing_options.*.flight_rows.*.sector' => ['nullable', 'string', 'max:255'],
            'pricing_options.*.flight_rows.*.departure' => ['nullable', 'date_format:H:i'],
            'pricing_options.*.flight_rows.*.arrival' => ['nullable', 'date_format:H:i'],
            'pricing_options.*.supplier_lines' => ['array', 'list', 'max:50'],
            'pricing_options.*.supplier_lines.*' => ['array:description,category,rate,currency'],
            'pricing_options.*.supplier_lines.*.description' => ['required', 'string', 'max:255'],
            'pricing_options.*.supplier_lines.*.category' => ['required', Rule::in(['all', ...array_keys(Tour::PRICE_TIERS)])],
            'pricing_options.*.supplier_lines.*.rate' => ['required', 'numeric', 'min:0'],
            'pricing_options.*.supplier_lines.*.currency' => ['required', Rule::in(array_keys($this->costingCurrencies()))],
            'pricing_options.*.exchange_rates' => ['array:'.implode(',', array_diff(array_keys($this->costingCurrencies()), ['LKR']))],
            ...collect(array_keys($this->pricing_options))->mapWithKeys(fn ($index) => array_fill_keys(
                array_map(fn ($currency) => 'pricing_options.'.$index.'.exchange_rates.'.$currency, $this->optionRateCurrencies($index)),
                ['required', 'numeric', 'between:0.000001,10000'],
            ))->all(),
            'pricing_options.*.supplier_confirmed' => ['boolean'],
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
