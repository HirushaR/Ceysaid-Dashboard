<div class="tour-editor mx-auto max-w-7xl space-y-5" x-data="{ editorTab: 'details' }">
    @php
        $canCreateTour = auth()->user()->can('create', \App\Models\Tour::class);
        $sourceUrl = $builderLead && auth()->user()->can('planForLead', [\App\Models\Tour::class, $builderLead])
            ? route('admin.leads.tour-builder', $builderLead)
            : ($canCreateTour ? route('admin.tours.choose-source') : null);
    @endphp
    <div class="page-heading">
        <h1>{{ $heading }}</h1>
        <a href="{{ isset($tour) && (!$builderLead || !$sourceUrl) ? route('admin.tours.show', $tour) : $sourceUrl }}" class="btn-secondary">Cancel</a>
    </div>

    @if($builderLead)
        @include('livewire.admin.tours.partials.lead-context')
    @endif

    <nav class="admin-tabs" aria-label="Tour workflow">
        @if($sourceUrl)
            <a class="admin-tab" href="{{ $sourceUrl }}">Choose source</a>
        @endif
        <button type="button" class="admin-tab" :class="editorTab === 'details' ? 'admin-tab-active' : ''" :aria-current="editorTab === 'details' ? 'step' : null" @click="editorTab = 'details'">Tour details</button>
        <button type="button" class="admin-tab" :class="editorTab === 'costing' ? 'admin-tab-active' : ''" :aria-current="editorTab === 'costing' ? 'step' : null" @click="editorTab = 'costing'">Costing and prices</button>
        @if(isset($tour))
            <a class="admin-tab" href="{{ route('admin.tours.pack', [$tour, 'preview' => 1]) }}" target="_blank" rel="noopener">Preview customer PDF</a>
            @if(!$tour->supplierRatesNeedConfirmation())
                <a class="admin-tab" href="{{ route('admin.tours.pack', $tour) }}">Download tour pack</a>
            @endif
        @else
            <span class="admin-tab">Customer PDF</span>
        @endif
    </nav>

    <form wire:submit="save" class="space-y-6" novalidate>
        @if($errors->any())
            <ul class="panel space-y-1 p-4 form-error" role="alert">
                @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif

        <div x-show="editorTab === 'details'" class="space-y-6">
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <section class="tour-editor-card space-y-4">
                @if(!isset($tour))
                    <p class="text-sm text-teal-700 dark:text-teal-300">{{ $sourceTourId ? 'Copied tour · New draft' : 'New tour · No source selected' }}</p>
                @endif
                <h2>Tour details</h2>
                <div><label class="form-label" for="tour-name">Tour title</label><input id="tour-name" wire:model="name" class="form-input" required></div>
                <div class="space-y-2">
                    <label class="form-label" for="tour-featured-image">Featured image</label>
                    <p id="tour-featured-image-help" class="text-sm text-slate-500">Used on the PDF cover. Choose a wide JPEG, PNG or AVIF up to 5 MB.</p>
                    @if($coverTour?->featuredImagePath() && !$removeFeaturedImage)
                        <img src="{{ route('admin.tours.cover', $coverTour) }}" alt="Current tour cover" class="aspect-[2/1] w-full rounded-lg object-cover">
                    @endif
                    <input id="tour-featured-image" type="file" wire:model="featuredImage" accept="image/jpeg,image/png,image/avif" aria-describedby="tour-featured-image-help" class="form-input">
                    <p wire:loading wire:target="featuredImage" class="text-sm text-slate-500">Uploading cover image…</p>
                    @error('featuredImage')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                    @if($coverTour?->featuredImagePath())
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="removeFeaturedImage"> Use the default cover</label>
                    @endif
                </div>
                <div><label class="form-label" for="tour-type">Tour type</label><select id="tour-type" wire:model="tour_type" @disabled(($builderLead && !isset($tour)) || !$canCreateTour) class="form-input">@foreach(\App\Models\Tour::TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="form-label" for="tour-destination">Destination</label>
                        <select id="tour-destination" wire:model="planning_details.destination" class="form-input">
                            <option value="">Select a destination</option>
                            @if(($savedDestination = $tour->planning_details['destination'] ?? null) && !in_array($savedDestination, $destinationOptions, true))
                                <option value="{{ $savedDestination }}">{{ $savedDestination }} (saved)</option>
                            @endif
                            @foreach($destinationOptions as $destination)
                                <option value="{{ $destination }}">{{ $destination }}</option>
                            @endforeach
                        </select>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.tours.destinations') }}" target="_blank" rel="noopener" class="table-link mt-1 inline-block text-sm">Manage destinations</a>
                        @endif
                    </div>
                    @if($builderLead)
                        <div><label class="form-label" for="tour-adults">Adults on lead</label><input id="tour-adults" value="{{ $builderLead->number_of_adults }}" class="form-input" readonly></div>
                    @else
                        <div><label class="form-label" for="tour-capacity">Seat capacity</label><input id="tour-capacity" wire:model.live.debounce.300ms="seat_capacity" type="number" min="1" class="form-input"></div>
                    @endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="form-label" for="tour-departure">Departure</label><input id="tour-departure" wire:model.live="departure_date" type="date" class="form-input" required></div>
                    <div><label class="form-label" for="tour-return">Return</label><input id="tour-return" wire:model.live="return_date" type="date" class="form-input"></div>
                </div>

                @foreach(['inclusions' => 'Inclusions', 'exclusions' => 'Exclusions'] as $key => $label)
                    <div><label class="form-label" for="planning-{{ $key }}">{{ $label }}</label><textarea id="planning-{{ $key }}" wire:model="planning_details.{{ $key }}" rows="5" class="form-input"></textarea></div>
                @endforeach
                <details class="rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                    <summary class="cursor-pointer font-semibold">Transport, activities and extras</summary>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach(['transport', 'activities', 'options'] as $key)
                            <div>
                                <label class="form-label" for="planning-{{ $key }}">{{ \App\Models\Tour::PLANNING_SECTIONS[$key] }}</label>
                                <textarea id="planning-{{ $key }}" wire:model="planning_details.{{ $key }}" rows="3" class="form-input"></textarea>
                            </div>
                        @endforeach
                    </div>
                </details>
            </section>

            <aside class="space-y-5">
                <section class="tour-editor-card space-y-4">
                    <h2>Quotation settings</h2>
                    @if($builderLead)
                        <div><label class="form-label" for="tour-salesperson">Salesperson assigned to lead</label><input id="tour-salesperson" value="{{ $builderLead->assignedUser?->name ?? 'Unassigned' }}" class="form-input" readonly></div>
                    @endif
                    <div><label class="form-label" for="tour-valid-until">Quotation valid until</label><input id="tour-valid-until" wire:model="planning_details.valid_until" type="date" class="form-input"></div>
                    <div><label class="form-label" for="planning-terms">Customer terms</label><textarea id="planning-terms" wire:model="planning_details.terms" rows="5" class="form-input"></textarea></div>
                    <details wire:ignore.self class="space-y-3">
                        <summary class="cursor-pointer font-semibold">PDF terms and booking policies</summary>
                        <button type="button" wire:click="applyFitTerms" wire:loading.attr="disabled" class="btn-secondary">Use FIT terms preset</button>
                        <p class="text-sm text-slate-500">Fills blank policy fields. Review payment deadlines, fees and restrictions before sending the PDF.</p>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="planning_details.fit_terms"> Use FIT terms heading</label>
                        @foreach(config('tour-quotation.policy_sections') as $key => $label)
                            @continue($key === 'terms')
                            <div>
                                <label class="form-label" for="policy-{{ $key }}">{{ $label }}</label>
                                <textarea id="policy-{{ $key }}" wire:model="planning_details.{{ $key }}" rows="3" class="form-input"></textarea>
                            </div>
                        @endforeach
                    </details>
                </section>
            </aside>
        </div>

        @include('livewire.admin.tours.partials.travel-details')
        @include('livewire.admin.tours.partials.itinerary')
        </div>

        <div x-cloak x-show="editorTab === 'costing'" class="space-y-6">
            @include('livewire.admin.tours.partials.pricing-options')
            @if(!empty($costing['lines']))
                <details wire:ignore.self class="tour-editor-card">
                    <summary class="cursor-pointer font-semibold">Previous shared supplier costing</summary>
                    <p class="mt-3 text-sm text-slate-500">This is the older tour-wide calculation. New airline options use their own supplier costs and price tables above.</p>
                    <div class="mt-5">@include('livewire.admin.tours.partials.costing')</div>
                </details>
            @endif
        </div>

        <section class="tour-editor-card space-y-3">
            <h2>Tour record</h2>
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ isset($tour) ? 'Saved in CRM as '.$tour->tour_code : 'This tour has yet to be saved in the CRM.' }}</p>
            <details wire:ignore.self class="border-t border-slate-200 pt-3 dark:border-slate-700">
                <summary class="cursor-pointer text-sm font-semibold">Record settings</summary>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="form-label" for="tour-code">Tour code</label><input id="tour-code" wire:model="tour_code" @disabled(!$canCreateTour && isset($tour)) class="form-input" placeholder="Generated if blank"></div>
                    <div><label class="form-label" for="tour-status">Status</label><select id="tour-status" wire:model="status" @disabled(($builderLead && !isset($tour)) || !$canCreateTour) class="form-input">@foreach($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    @if($builderLead)
                        <div><label class="form-label" for="tour-capacity">Seat capacity</label><input id="tour-capacity" wire:model="seat_capacity" type="number" min="1" class="form-input"></div>
                    @endif
                    @if(empty($costing['lines']))
                        <div><label class="form-label" for="tour-currency">Currency</label><select id="tour-currency" wire:model="currency" class="form-input">@foreach(['LKR', 'USD', 'SGD', 'CNY'] as $currency)<option>{{ $currency }}</option>@endforeach</select></div>
                        <div><label class="form-label" for="tour-price">Cash price per traveller</label><input id="tour-price" wire:model="package_price" type="number" min="0" step=".01" class="form-input"></div>
                    @endif
                    <div><label class="form-label" for="tour-estimate">Estimated vendor cost</label><input id="tour-estimate" wire:model="estimated_vendor_cost" type="number" min="0" step=".01" class="form-input"></div>
                    <div class="sm:col-span-2"><label class="form-label" for="tour-notes">Internal notes</label><textarea id="tour-notes" wire:model="notes" rows="3" class="form-input"></textarea></div>
                </div>
            </details>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-60">
                Save
            </button>
            @if(isset($tour))
                <a href="{{ route('admin.tours.pack', [$tour, 'preview' => 1]) }}" class="btn-secondary" target="_blank" rel="noopener">
                    Preview customer PDF
                </a>
            @endif
        </div>
    </form>
</div>
