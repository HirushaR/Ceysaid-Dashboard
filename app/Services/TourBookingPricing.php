<?php

namespace App\Services;

use App\Models\Tour;
use Illuminate\Validation\ValidationException;

class TourBookingPricing
{
    public function quote(Tour $tour, array $rooms, int $adults, int $children, int $infants, ?string $optionId = null): array
    {
        if ($tour->currency !== 'LKR') {
            throw ValidationException::withMessages(['room_plan' => 'Room pricing requires LKR tour prices.']);
        }

        $option = $tour->pricingOption($optionId);
        if ($tour->pricing_options && ! $option) {
            throw ValidationException::withMessages(['selected_pricing_option' => 'Choose a valid flight and price option for this tour.']);
        }

        $counts = array_fill_keys(array_keys(Tour::PRICE_TIERS), 0);
        foreach ($rooms as $index => $room) {
            $roomAdults = (int) ($room['adults'] ?? 0);
            if ($roomAdults < 1 || $roomAdults > 3) {
                throw ValidationException::withMessages(["room_plan.$index.adults" => 'Each room must have one, two or three adults.']);
            }
            $counts[match ($roomAdults) {
                1 => 'adult_single', 2 => 'adult_double', 3 => 'adult_triple',
            }] += $roomAdults;
            foreach (['child_with_bed', 'child_without_bed', 'child_under_3', 'infant'] as $category) {
                $counts[$category] += (int) ($room[$category] ?? 0);
            }
        }

        if ($counts['adult_single'] + $counts['adult_double'] + $counts['adult_triple'] !== $adults
            || $counts['child_with_bed'] + $counts['child_without_bed'] + $counts['child_under_3'] !== $children
            || $counts['infant'] !== $infants) {
            throw ValidationException::withMessages(['room_plan' => 'Room allocations must match the adult, child and infant counts on the lead.']);
        }

        $rates = [];
        $cashTotal = 0;
        $normalTotal = 0;
        foreach ($counts as $category => $count) {
            if ($count === 0) {
                continue;
            }
            $cash = $tour->cashPriceFor($category, $optionId);
            if ($cash === null) {
                throw ValidationException::withMessages(['room_plan' => Tour::PRICE_TIERS[$category].' has no price on this tour.']);
            }
            $normal = Tour::normalPriceFromCash($cash);
            $rates[$category] = ['count' => $count, 'cash' => $cash, 'normal' => $normal];
            $cashTotal += $cash * $count;
            $normalTotal += $normal * $count;
        }

        return [
            'tour_id' => $tour->id,
            'pricing_option_id' => $optionId,
            'pricing_option_name' => $option['name'] ?? null,
            'departure_date' => $option['departure_date'] ?? $tour->departure_date?->toDateString(),
            'return_date' => $option['return_date'] ?? $tour->return_date?->toDateString(),
            'flights' => $option['flight_rows'] ?? [],
            'currency' => 'LKR',
            'rooms' => $rooms,
            'rates' => $rates,
            'travellers' => $adults + $children + $infants,
            'occupied_seats' => $adults + $children,
            'cash_total' => round($cashTotal, 2),
            'normal_total' => round($normalTotal, 2),
        ];
    }
}
