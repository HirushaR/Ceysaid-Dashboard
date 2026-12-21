<div class="mx-auto max-w-6xl space-y-6">
    <div class="page-heading">
        <div><p class="eyebrow">Lead workspace</p><h1>Edit {{ $lead->reference_id ?: '#'.$lead->id }}</h1><p>Fields are enabled according to your role and assignment.</p></div>
        <a href="{{ route('admin.leads.show', $lead) }}" class="btn-secondary">Cancel</a>
    </div>

    <form wire:submit="save" class="space-y-6">
        @if($this->canEditDetails())
            <section class="panel p-5">
                <h2 class="text-lg font-bold">Customer and inquiry</h2>
                <div class="mt-5 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <div><label class="form-label">Customer name *</label><input wire:model="customer_name" class="form-input"></div>
                    <div><label class="form-label">Source</label><select wire:model="platform" class="form-input">@foreach($platforms as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label class="form-label">Priority</label><select wire:model="priority" class="form-input">@foreach($priorities as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label class="form-label">Contact method</label><input wire:model="contact_method" class="form-input"></div>
                    <div><label class="form-label">Contact value</label><input wire:model="contact_value" class="form-input"></div>
                    <div><label class="form-label">Destination</label><input wire:model="destination" class="form-input"></div>
                    <div class="md:col-span-2 lg:col-span-3"><label class="form-label">Inquiry / requirements</label><textarea wire:model="message" rows="5" class="form-input"></textarea></div>
                </div>
            </section>
            <section class="panel p-5">
                <h2 class="text-lg font-bold">Travel details</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div><label class="form-label">Tour reference</label><input wire:model="tour" class="form-input" placeholder="Enter tour or booking reference">@error('tour')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label">Arrival</label><input wire:model="arrival_date" type="date" class="form-input"></div>
                    <div><label class="form-label">Departure</label><input wire:model="depature_date" type="date" class="form-input">@error('depature_date')<p class="form-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label">Adults</label><input wire:model.live="number_of_adults" type="number" min="1" class="form-input"></div>
                    <div><label class="form-label">Children</label><input wire:model.live="number_of_children" type="number" min="0" class="form-input"></div>
                    <div><label class="form-label">Infants</label><input wire:model.live="number_of_infants" type="number" min="0" class="form-input"></div>
                    <div class="flex items-end gap-5 pb-3"><label class="flex gap-2 text-sm"><input wire:model.live="is_group_lead" type="checkbox"> Group</label><label class="flex gap-2 text-sm"><input wire:model.live="is_cruise_lead" type="checkbox"> Cruise</label></div>
                        <div class="sm:col-span-2"><label class="form-label">Linked tour</label><select wire:model.live="tour_id" class="form-input"><option value="">Select tour</option>@foreach($tours as $tourOption)<option value="{{ $tourOption->id }}">{{ $tourOption->tour_code }} · {{ $tourOption->name }} · {{ $tourOption->departure_date->format('d M Y') }}</option>@endforeach</select>@error('tour_id')<p class="form-error">{{ $message }}</p>@enderror @if(auth()->user()->isAdmin() && !$lead->tour_id)<a class="table-link" href="{{ route('admin.leads.tour-builder', $lead) }}">Plan tour</a>@endif</div>
                </div>
            </section>
            @if($tour_id)
                <section class="panel space-y-4 p-5">
                    <div><h2 class="text-lg font-bold">Room sharing and booking price</h2><p class="text-sm text-slate-500">Add rooms for this customer. Adult prices follow the number of adults in each room; children and infants use their own price categories.</p></div>
                    @if($lead->booking_price_snapshot)
                        <p class="text-sm font-medium text-slate-600">This booking has confirmed prices. Its room allocation is shown on the lead page and needs an amendment to change.</p>
                    @else
                    @php($selectedTour = $tours->firstWhere('id', (int) $tour_id))
                    @if($selectedTour?->pricing_options)
                        <div>
                            <label class="form-label" for="selected-pricing-option">Flight and price option</label>
                            <select id="selected-pricing-option" wire:model.live="selected_pricing_option" class="form-input">
                                <option value="">Select an option</option>
                                @foreach($selectedTour->pricing_options as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                                @endforeach
                            </select>
                            @error('selected_pricing_option')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @foreach($room_plan as $index => $room)
                        <fieldset wire:key="lead-room-{{ $index }}" class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <legend class="px-2 font-semibold">Room {{ $index + 1 }}</legend>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                <div><label class="form-label" for="room-category-{{ $index }}">Room category / notes</label><input id="room-category-{{ $index }}" wire:model="room_plan.{{ $index }}.room_category" class="form-input" placeholder="Deluxe / twin"></div>
                                @foreach(['adults' => 'Adults', 'child_with_bed' => 'Children with bed', 'child_without_bed' => 'Children without bed', 'child_under_3' => 'Children below 3', 'infant' => 'Infants'] as $field => $label)
                                    <div><label class="form-label" for="room-{{ $field }}-{{ $index }}">{{ $label }}</label><input id="room-{{ $field }}-{{ $index }}" wire:model.live.debounce.300ms="room_plan.{{ $index }}.{{ $field }}" type="number" min="{{ $field === 'adults' ? 1 : 0 }}" @if($field === 'adults') max="3" @endif class="form-input">@error('room_plan.'.$index.'.'.$field)<p class="form-error">{{ $message }}</p>@enderror</div>
                                @endforeach
                            </div>
                            <button type="button" wire:click="removeRoom({{ $index }})" class="btn-secondary mt-3">Remove room</button>
                        </fieldset>
                    @endforeach
                    <button type="button" wire:click="addRoom" class="btn-secondary">+ Add room</button>
                    @error('room_plan')<p class="form-error">{{ $message }}</p>@enderror
                    @error('room_plan.*')<p class="form-error">{{ $message }}</p>@enderror
                    @if($quote = $this->roomQuote())
                        <div class="rounded-xl bg-teal-50 p-4 dark:bg-teal-950/50">
                            <p class="text-sm">{{ $quote['travellers'] }} travellers · {{ $quote['occupied_seats'] }} occupied seats</p>
                            <p class="font-bold">Cash total: LKR {{ number_format($quote['cash_total'], 2) }} · Normal total: LKR {{ number_format($quote['normal_total'], 2) }}</p>
                        </div>
                    @elseif($room_plan)
                        <p class="text-sm text-amber-700">Complete the room counts and tour prices to see the booking total.</p>
                    @endif
                    @endif
                </section>
            @endif
        @endif

        @if($this->canEditServices())
            <section class="panel p-5"><h2 class="text-lg font-bold">Service fulfilment</h2><div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">@foreach(['air_ticket_status' => 'Air ticket', 'hotel_status' => 'Hotel', 'visa_status' => 'Visa', 'land_package_status' => 'Land package'] as $field => $label)<div><label class="form-label">{{ $label }}</label><select wire:model="{{ $field }}" class="form-input">@foreach($serviceStatuses as $value => $statusLabel)<option value="{{ $value }}">{{ $statusLabel }}</option>@endforeach</select></div>@endforeach</div></section>
        @endif

        @if($this->canAssign())
            <section class="panel p-5"><h2 class="text-lg font-bold">Ownership</h2><p class="mt-1 text-sm text-slate-500">Direct reassignment creates action logs and notifications.</p><div class="mt-5 grid gap-5 md:grid-cols-2"><div><label class="form-label">Sales owner</label><select wire:model="assigned_to" class="form-input"><option value="">Unassigned</option>@foreach($salesUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></div><div><label class="form-label">Operations owner</label><select wire:model="assigned_operator" class="form-input"><option value="">Unassigned</option>@foreach($operationUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select></div></div></section>
        @endif

        <div class="flex justify-end"><button class="btn-primary">Save changes</button></div>
    </form>

    <section class="panel p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h2 class="text-lg font-bold">Attachments</h2><p class="text-sm text-slate-500">Upload images, PDFs, Word documents, or text files up to 10 MB each.</p></div><span class="status-badge">{{ $lead->attachments->count() }} files</span></div>
        <form wire:submit="uploadFiles" class="mt-5 grid gap-4 sm:grid-cols-[180px_1fr_auto]"><select wire:model="upload_type" class="form-input"><option value="document">Document</option><option value="passport">Passport</option><option value="visa">Visa</option><option value="ticket">Ticket</option><option value="hotel">Hotel</option><option value="other">Other</option></select><input wire:model="uploads" type="file" multiple class="form-input"><button class="btn-primary" wire:loading.attr="disabled">Upload</button>@error('uploads.*')<p class="form-error sm:col-span-3">{{ $message }}</p>@enderror</form>
        <div class="mt-5 grid gap-2 sm:grid-cols-2">@foreach($lead->attachments as $attachment)<a href="{{ $attachment->file_url }}" target="_blank" class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"><span class="truncate font-semibold">{{ $attachment->original_name }}</span><span class="status-badge">{{ ucfirst($attachment->type) }}</span></a>@endforeach</div>
    </section>
</div>
