@php
    $days = collect($tour->planning_details['itinerary_days'] ?? [])
        ->filter(fn ($day) => is_array($day) && collect($day)->contains(fn ($value) => filled($value)));
@endphp
@if($accordion ?? false)
    <x-tours.itinerary-accordion>
        @foreach($days as $index => $day)
            @php
                $description = \App\Support\ItineraryDescription::sanitize($day['description'] ?? '');
            @endphp
            <details @toggle="updateExpanded()">
                @include('tours.itinerary-row-heading')
                <div class="space-y-3 px-3 pb-4 font-normal sm:px-4">@include('tours.itinerary-day-content')</div>
            </details>
        @endforeach
    </x-tours.itinerary-accordion>
@else
    @foreach($days as $index => $day)
        @php
            $description = \App\Support\ItineraryDescription::sanitize($day['description'] ?? '');
            $plainText = \App\Support\ItineraryDescription::plainText($description);
            $shortDay = mb_strlen($plainText) + mb_strlen($day['travel_notes'] ?? '') <= 1500
                && substr_count($plainText, "\n") + substr_count($day['travel_notes'] ?? '', "\n") <= 14;
        @endphp
        <div @class(['itinerary-day', 'itinerary-day-compact' => $shortDay])>
            <h3>
                <span class="itinerary-day-label">Day {{ sprintf('%02d', $index + 1) }}</span>
                @if(filled($day['title'] ?? null)){{ $day['title'] }}@endif
            </h3>
            <div class="itinerary-day-body">@include('tours.itinerary-day-content')</div>
        </div>
    @endforeach
@endif
