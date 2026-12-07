@if(filled($description))
    <div class="itinerary-rich-text">{!! $description !!}</div>
@endif

@if(filled($day['travel_notes'] ?? null))
    <div class="itinerary-notes">
        <strong>Travel notes</strong>
        <ul>
            @foreach(preg_split('/\R/u', $day['travel_notes'], -1, PREG_SPLIT_NO_EMPTY) as $note)
                @if(filled($note))
                    <li>{{ trim($note) }}</li>
                @endif
            @endforeach
        </ul>
    </div>
@endif

@if(filled($day['overnight'] ?? null) || filled($day['meals'] ?? null))
    <div class="itinerary-summary">
        @if(filled($day['overnight'] ?? null))
            <span><strong>Overnight:</strong> {{ $day['overnight'] }}</span>
        @endif
        @if(filled($day['meals'] ?? null))
            <span><strong>Meals included:</strong> {{ $day['meals'] }}</span>
        @endif
    </div>
@endif
