<section class="tour-editor-card space-y-4" aria-labelledby="tour-hotels-heading">
    <h2 id="tour-hotels-heading">Hotels</h2>

    @foreach($planning_details['hotel_rows'] ?? [] as $index => $hotel)
        <fieldset wire:key="tour-hotel-{{ $index }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
            <legend class="px-2 font-semibold">Hotel {{ $index + 1 }}</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="form-label" for="hotel-name-{{ $index }}">Hotel name</label><input id="hotel-name-{{ $index }}" wire:model="planning_details.hotel_rows.{{ $index }}.name" maxlength="255" class="form-input"></div>
                <div><label class="form-label" for="hotel-room-{{ $index }}">Room category</label><input id="hotel-room-{{ $index }}" wire:model="planning_details.hotel_rows.{{ $index }}.room_category" maxlength="255" class="form-input"></div>
            </div>
            <div><label class="form-label" for="hotel-notes-{{ $index }}">Notes for the customer PDF</label><textarea id="hotel-notes-{{ $index }}" wire:model="planning_details.hotel_rows.{{ $index }}.notes" maxlength="2000" rows="2" class="form-input"></textarea></div>
            <button type="button" wire:click="removeTravelRow('hotel_rows', {{ $index }})" wire:confirm="Remove this hotel?" class="btn-secondary">Remove hotel {{ $index + 1 }}</button>
        </fieldset>
    @endforeach

    <button type="button" wire:click="addHotel" wire:loading.attr="disabled" class="btn-secondary">+ Add hotel</button>
</section>

<section class="tour-editor-card space-y-4" aria-labelledby="tour-flights-heading">
    <h2 id="tour-flights-heading">Air tickets</h2>

    @foreach($planning_details['flight_rows'] ?? [] as $index => $flight)
        <fieldset wire:key="tour-flight-{{ $index }}" class="space-y-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
            <legend class="px-2 font-semibold">Flight {{ $index + 1 }}</legend>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                @foreach(['flight_number' => ['Flight number', 'text'], 'date' => ['Date', 'date'], 'sector' => ['Sector', 'text'], 'departure' => ['Departure', 'time'], 'arrival' => ['Arrival', 'time']] as $key => [$label, $type])
                    <div>
                        <label class="form-label" for="flight-{{ $key }}-{{ $index }}">{{ $label }}</label>
                        <input id="flight-{{ $key }}-{{ $index }}" wire:model="planning_details.flight_rows.{{ $index }}.{{ $key }}" type="{{ $type }}" class="form-input" @if($key === 'sector') placeholder="Colombo to Bangkok" @endif>
                    </div>
                @endforeach
            </div>
            <button type="button" wire:click="removeTravelRow('flight_rows', {{ $index }})" wire:confirm="Remove this flight?" class="btn-secondary">Remove flight {{ $index + 1 }}</button>
        </fieldset>
    @endforeach

    @if(filled($planning_details['flights'] ?? null))
        <div><label class="form-label" for="flight-legacy-notes">Existing flight notes</label><textarea id="flight-legacy-notes" wire:model="planning_details.flights" rows="2" class="form-input"></textarea></div>
    @endif

    <button type="button" wire:click="addFlight" wire:loading.attr="disabled" class="btn-secondary">+ Add flight</button>
</section>
