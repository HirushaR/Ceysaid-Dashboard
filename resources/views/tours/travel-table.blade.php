@php
    $columns = $section === 'flights'
        ? ['flight_number' => 'Flight number', 'date' => 'Date', 'sector' => 'Sector', 'departure' => 'Departure', 'arrival' => 'Arrival']
        : ['name' => 'Hotel name', 'room_category' => 'Room category', 'notes' => 'Notes'];
@endphp
<table class="{{ ($pdf ?? false) ? 'travel-table' : 'data-table' }}">
    <thead><tr>
        @foreach($columns as $label)
            <th scope="col">{{ $label }}</th>
        @endforeach
    </tr></thead>
    <tbody>
        @foreach($rows as $row)
            <tr>
                @foreach($columns as $key => $label)
                    <td>
                        @if($key === 'date' && filled($row[$key] ?? null))
                            {{ \Illuminate\Support\Carbon::parse($row[$key])->format('d M Y') }}
                        @else
                            {!! nl2br(e($row[$key] ?? '')) !!}
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
