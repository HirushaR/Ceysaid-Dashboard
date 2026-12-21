<h2>Flight and package options</h2>
@foreach($tour->pricing_options as $index => $option)
    <div class="option-card">
        <div class="option-heading"><strong>Option {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }} - {{ $option['name'] }}</strong>
            @if(filled($option['notes'] ?? null))<span>{{ $option['notes'] }}</span>@endif
            @if(filled($option['departure_date'] ?? null) || filled($option['return_date'] ?? null))
                <span>{{ filled($option['departure_date'] ?? null) ? \Illuminate\Support\Carbon::parse($option['departure_date'])->format('d M Y') : 'Date to confirm' }}@if(filled($option['return_date'] ?? null)) to {{ \Illuminate\Support\Carbon::parse($option['return_date'])->format('d M Y') }}@endif</span>
            @endif
        </div>
        @if(!empty($option['flight_rows']))
            @include('tours.travel-table', ['section' => 'flights', 'rows' => $option['flight_rows'], 'pdf' => true])
        @endif
        <div class="option-price-heading">Package price per person · Rates subject to change</div>
        <table class="price">
            <thead><tr><th>Traveller category</th><th>Cash price</th><th>Normal price</th></tr></thead>
            <tbody>
                @foreach(\App\Models\Tour::PRICE_TIERS as $category => $label)
                    @if(($cash = $option['prices'][$category] ?? null) !== null && $cash !== '')
                        <tr><td>{{ $label }}</td><td>LKR {{ number_format((float) $cash, 2) }}</td><td>LKR {{ number_format(\App\Models\Tour::normalPriceFromCash((float) $cash), 2) }}</td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
@endforeach
