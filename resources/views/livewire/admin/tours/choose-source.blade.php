<div class="mx-auto max-w-6xl space-y-5">
    <div class="page-heading">
        <div><p class="eyebrow">Operations / Tours</p><h1>{{ $lead ? 'Plan a tour' : 'New tour' }}</h1></div>
        <a href="{{ $lead ? route('admin.leads.show', $lead) : route('admin.tours.index') }}" class="btn-secondary">Back to {{ $lead ? 'lead' : 'tours' }}</a>
    </div>
    @if($lead)
        @include('livewire.admin.tours.partials.lead-context', ['builderLead' => $lead])
    @endif
    @if($lead?->tourMaster)
        <section class="panel flex flex-wrap items-center justify-between gap-3 p-5">
            <div><h2 class="font-semibold">Linked tour</h2><p>{{ $lead->tourMaster->name }}</p></div>
            @can('update', $lead->tourMaster)
                <a href="{{ route('admin.tours.edit', $lead->tourMaster) }}" class="btn-primary">Edit tour</a>
            @endcan
        </section>
    @else
        <nav aria-label="Tour workflow" class="admin-tabs">
            <span class="admin-tab admin-tab-active" aria-current="step">Choose source</span>
            <span class="admin-tab">Edit and cost</span>
            <span class="admin-tab">Customer PDF</span>
        </nav>
        <div class="grid gap-4 md:grid-cols-3">
            <section class="panel p-5">
                <h2 class="font-semibold">Browse existing tours</h2>
                <p class="mt-1 mb-4 text-sm text-slate-500">Reuse an itinerary from any open tour.</p>
                <button type="button" wire:click="chooseLibrary('history')" aria-pressed="{{ $library === 'history' ? 'true' : 'false' }}" class="btn-secondary">Browse tours</button>
            </section>
            <section class="panel p-5">
                <h2 class="font-semibold">Standard packages</h2>
                <p class="mt-1 mb-4 text-sm text-slate-500">Tailor an open group tour or fixed departure.</p>
                <button type="button" wire:click="chooseLibrary('standard')" aria-pressed="{{ $library === 'standard' ? 'true' : 'false' }}" class="btn-secondary">Browse packages</button>
            </section>
            <section class="panel p-5">
                <h2 class="font-semibold">Create a new tour</h2>
                <p class="mt-1 mb-4 text-sm text-slate-500">Start with a blank itinerary.</p>
                <a href="{{ route('admin.tours.create', array_filter(['lead' => $lead?->id])) }}" class="btn-primary">Create new tour</a>
            </section>
        </div>
        <section class="panel space-y-4 p-5">
            <h2 class="text-lg font-semibold">{{ $library === 'standard' ? 'Standard packages' : 'Open tours' }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="tour-search" class="form-label">Search title, code, destination or itinerary</label><input id="tour-search" wire:model.live.debounce.300ms="search" class="form-input"></div>
                <div><label for="tour-duration" class="form-label">Duration in days</label><input id="tour-duration" wire:model.live.debounce.300ms="duration" type="number" min="1" class="form-input" placeholder="All durations"></div>
            </div>
            @forelse($tours as $source)
                <details class="rounded-lg border border-slate-200 p-4" wire:key="source-{{ $source->id }}">
                    <summary class="cursor-pointer font-semibold">{{ $source->name }} · {{ $source->tour_code }}</summary>
                    <div class="mt-3 space-y-3">
                        @php
                            $departure = $source->departure_date;
                            $return = $source->return_date;
                            $hasDateRange = $departure && $return && $return >= $departure;
                            $days = $hasDateRange ? (int) $departure->diffInDays($return) + 1 : null;
                        @endphp
                        <dl class="grid grid-cols-2 gap-4 rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60 lg:grid-cols-5">
                            <div>
                                <dt>Destination</dt>
                                <dd>{{ $source->planning_details['destination'] ?? 'Unspecified' }}</dd>
                            </div>
                            <div>
                                <dt>Travel dates</dt>
                                <dd>{{ $departure?->format('d M Y') ?? 'Unspecified' }}@if($hasDateRange) to {{ $return->format('d M Y') }}@endif</dd>
                            </div>
                            <div>
                                <dt>Duration</dt>
                                <dd>{{ $days ? $days.' '.Str::plural('day', $days) : 'Unspecified' }}</dd>
                            </div>
                            <div>
                                <dt>Tour type</dt>
                                <dd>{{ \App\Models\Tour::TYPES[$source->tour_type] ?? $source->tour_type }}</dd>
                                <p class="mt-1 text-xs text-slate-500">{{ $source->status->label() }}</p>
                            </div>
                            <div>
                                <dt>Saved price per traveller</dt>
                                <dd>{{ $source->package_price > 0 ? $source->currency.' '.number_format($source->package_price, 2) : 'Unspecified' }}</dd>
                            </div>
                        </dl>
                        @foreach(['flights' => 'flight_rows', 'hotels' => 'hotel_rows'] as $section => $rowsKey)
                            @if(!empty($source->planning_details[$rowsKey]))
                                <div class="overflow-x-auto">
                                    @include('tours.travel-table', ['section' => $section, 'rows' => $source->planning_details[$rowsKey]])
                                </div>
                            @endif
                        @endforeach
                        @foreach(['hotels', 'inclusions', 'exclusions'] as $key)
                            @if(filled($source->planning_details[$key] ?? null))
                                <div><h3 class="font-semibold">{{ \App\Models\Tour::PLANNING_SECTIONS[$key] }}</h3><p class="whitespace-pre-line text-sm">{{ $source->planning_details[$key] }}</p></div>
                            @endif
                        @endforeach
                        <a class="btn-primary" href="{{ route('admin.tours.create', array_filter(['lead' => $lead?->id, 'copy' => $source->id, 'library' => $library])) }}">{{ $lead ? 'Copy to this lead' : 'Copy tour' }}</a>
                    </div>
                </details>
            @empty
                <p class="text-sm text-slate-500">No tours match these filters.</p>
            @endforelse
            {{ $tours->links() }}
        </section>
    @endif
</div>
