<div class="space-y-6">
    <div class="page-heading"><div><p class="eyebrow">Operations / Tours</p><div class="flex items-center gap-3"><h1>{{ $tour->tour_code }}</h1><span class="status-badge">{{ $tour->status->label() }}</span><span class="status-badge">{{ \App\Models\Tour::TYPES[$tour->tour_type] ?? $tour->tour_type }}</span></div><p>{{ $tour->name }} · {{ $tour->departure_date?->format('d M Y') }}</p></div><div class="flex flex-wrap gap-2">
        @can('create', \App\Models\Tour::class)
            <a href="{{ route('admin.tours.create', ['copy' => $tour->id]) }}" class="btn-secondary">Duplicate tour</a>
        @endcan
        <a href="{{ route('admin.tours.pack', [$tour, 'preview' => 1]) }}" class="btn-secondary" target="_blank" rel="noopener">Preview customer PDF</a>
        @if(!$tour->costing || !empty($tour->costing['confirmed']))
            <a href="{{ route('admin.tours.pack', $tour) }}" class="btn-secondary">Download tour PDF</a>
        @endif
        @if($summary !== null)
            <a href="{{ route('admin.vendor-bills.create', ['tour' => $tour]) }}" class="btn-secondary">Add common vendor bill</a>
        @endif
        @can('update', $tour)
            <a href="{{ route('admin.tours.edit', $tour) }}" class="btn-primary">Edit tour</a>
        @endcan
    </div></div>
    @if(collect($tour->planning_details)->filter(fn ($value) => filled($value))->isNotEmpty())
        <section class="panel p-5">
            <h2 class="mb-4 text-lg font-semibold">Tour pack</h2>
            <dl class="grid gap-4 md:grid-cols-2">
                @foreach(['flights' => 'flight_rows', 'hotels' => 'hotel_rows'] as $section => $rowsKey)
                    @if(!empty($tour->planning_details[$rowsKey]))
                        <div class="md:col-span-2">
                            <dt>{{ \App\Models\Tour::PLANNING_SECTIONS[$section] }}</dt>
                            <dd class="overflow-x-auto">@include('tours.travel-table', ['section' => $section, 'rows' => $tour->planning_details[$rowsKey]])</dd>
                        </div>
                    @endif
                @endforeach
                @foreach(\App\Models\Tour::PLANNING_SECTIONS as $key => $label)
                    @if(filled($tour->planning_details[$key] ?? null))
                        <div @class(['md:col-span-2' => $key === 'itinerary'])>
                            <dt class="font-semibold">{{ $label }}</dt>
                            @if($key === 'itinerary' && is_array($tour->planning_details['itinerary_days'][0] ?? null))
                                <dd class="mt-1 space-y-4">@include('tours.itinerary-days', ['accordion' => true])</dd>
                            @else
                                <dd class="mt-1 whitespace-pre-line">{{ $tour->planning_details[$key] }}</dd>
                            @endif
                        </div>
                    @endif
                @endforeach
            </dl>
        </section>
    @endif
    @if($summary !== null)
    <section class="grid gap-4 md:grid-cols-4">@foreach([['Booked / capacity',$tour->booked_seats.' / '.($tour->seat_capacity?:'—')],['Revenue','LKR '.number_format($summary['revenue'],2)],['Supplier costs','LKR '.number_format($summary['supplierCosts'],2)],['Gross profit','LKR '.number_format($summary['profit'],2)]] as [$label,$value])<article class="metric-card"><p>{{ $label }}</p><strong>{{ $value }}</strong></article>@endforeach</section>
    <section class="grid gap-4 md:grid-cols-4">@foreach([['Received',$summary['received']],['Receivable',$summary['receivable']],['Supplier paid',$summary['supplierPaid']],['Payable',$summary['payable']]] as [$label,$value])<article class="metric-card"><p>{{ $label }}</p><strong>LKR {{ number_format($value,2) }}</strong></article>@endforeach</section>
    <section class="panel"><div class="panel-header"><div><h2>Common vendor bills</h2><p>Shared costs for this group or fixed departure</p></div></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Bill</th><th>Supplier</th><th>Due</th><th>Status</th><th>Outstanding</th></tr></thead><tbody>@forelse($tour->vendorBills as $bill)<tr><td><a href="{{ route('admin.vendor-bills.show',$bill) }}" class="table-link">{{ $bill->vendor_bill_number }}</a></td><td>{{ $bill->supplier?->name ?? $bill->vendor_name }}</td><td>{{ $bill->due_date?->format('d M Y') }}</td><td><span class="status-badge">{{ ucfirst($bill->payment_status) }}</span></td><td>LKR {{ number_format($bill->outstanding_amount,2) }}</td></tr>@empty<tr><td colspan="5" class="empty-state">No common vendor bills yet.</td></tr>@endforelse</tbody></table></div></section>
    <section class="panel"><div class="panel-header"><h2>Bookings</h2></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Lead</th><th>Customer</th><th>Pax</th><th>Sales</th><th>Status</th></tr></thead><tbody>@forelse($tour->leads as $lead)<tr><td><a href="{{ route('admin.leads.show',$lead) }}" class="font-semibold text-blue-600">{{ $lead->reference_id ?: '#'.$lead->id }}</a></td><td>{{ $lead->customer_name }}</td><td>{{ $lead->booked_pax }}</td><td>{{ $lead->assignedUser?->name ?: '—' }}</td><td><span class="status-badge">{{ \App\Enums\LeadStatus::tryFrom((string)$lead->status)?->label() ?? $lead->status }}</span></td></tr>@empty<tr><td colspan="5" class="empty-state">No leads linked.</td></tr>@endforelse</tbody></table></div></section>
    @endif
</div>
