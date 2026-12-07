<?php

namespace App\Livewire\Admin\Tours\Concerns;

use App\Models\Tour;
use App\Models\TourDestination;
use Illuminate\Validation\Rule;

trait EditsPlanningDetails
{
    public array $planning_details = [];

    public array $costing = [];

    public function addCostComponent(): void
    {
        if ($this->costing === []) {
            $this->costing = ['lines' => [], 'fx' => null, 'markup_amount' => 0, 'confirmed' => false];
        }
        if (count($this->costing['lines']) < 50) {
            $this->costing['confirmed'] = false;
            $this->costing['lines'][] = ['description' => '', 'rate' => null];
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
        if (array_key_exists('markup', $this->costing)) {
            $this->costing['markup_amount'] ??= round($this->supplierCostPerPerson($this->costing) * (float) $this->costing['markup'] / 100, 2);
            unset($this->costing['markup']);
        }
    }

    private function supplierCostPerPerson(array $costing): float
    {
        $usd = collect($costing['lines'] ?? [])->sum(fn ($line) => (float) ($line['rate'] ?? 0));

        return round($usd * (float) ($costing['fx'] ?? 0), 2);
    }

    protected function applyCosting(array $data): array
    {
        if (empty($data['costing']['lines'])) {
            $data['costing'] = null;

            return $data;
        }

        $totals = $this->costingTotals(1);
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
            'costing' => ['array:lines,fx,markup_amount,confirmed'],
            'costing.lines' => ['required_with:costing.fx', 'array', 'max:50'],
            'costing.lines.*' => ['array:description,rate'],
            'costing.lines.*.description' => ['required', 'string', 'max:255'],
            'costing.lines.*.rate' => ['required', 'numeric', 'between:0,100000'],
            'costing.fx' => ['required_with:costing.lines', 'numeric', 'between:0.01,10000'],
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
