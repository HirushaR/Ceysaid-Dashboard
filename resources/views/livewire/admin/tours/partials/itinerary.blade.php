<section class="tour-editor-card space-y-4" aria-labelledby="itinerary-heading">
    <h2 id="itinerary-heading">Day-by-day itinerary</h2>
    @php($dayLimit = $this->itineraryDayLimit())
    <p class="text-sm text-slate-500">{{ count($itineraryDays) }} of {{ $dayLimit }} days added. Departure and return dates set the limit.</p>
    @if(count($itineraryDays) > $dayLimit)
        <p class="form-error" role="alert">Remove the extra days or extend the trip dates before saving.</p>
    @endif

    <x-tours.itinerary-accordion>
    @foreach($itineraryDays as $index => $day)
        <details wire:key="itinerary-day-{{ $index }}" wire:ignore.self x-data x-init="$el.open = @js(blank($day['title'] ?? null) && blank($day['description'] ?? null))" @toggle="updateExpanded()">
            @include('tours.itinerary-row-heading')
            <div class="space-y-3 px-3 pb-4 sm:px-4">
            <div>
                <label class="form-label" for="itinerary-title-{{ $index }}">Day title</label>
                <input id="itinerary-title-{{ $index }}" wire:model.live.debounce.300ms="itineraryDays.{{ $index }}.title" maxlength="255" class="form-input">
            </div>
            <div wire:ignore x-data="{
                value: $wire.entangle('itineraryDays.{{ $index }}.description'),
                sync() { this.value = this.$refs.editor.innerHTML },
                format(command) {
                    this.$refs.editor.focus()
                    document.execCommand(command)
                    this.sync()
                },
                paste(event) {
                    document.execCommand('insertText', false, event.clipboardData.getData('text/plain'))
                    this.sync()
                }
            }" x-init="$refs.editor.innerHTML = value ?? ''">
                <span class="form-label" id="itinerary-description-{{ $index }}">Description</span>
                <div class="overflow-hidden rounded-lg border border-slate-300 dark:border-slate-700">
                    <div class="flex flex-wrap gap-1 border-b border-slate-200 bg-slate-50 p-2 dark:border-slate-700 dark:bg-slate-800" role="group" aria-label="Description formatting">
                        @foreach(['bold' => 'Bold', 'italic' => 'Italic', 'underline' => 'Underline', 'insertUnorderedList' => 'Bulleted list', 'insertOrderedList' => 'Numbered list'] as $command => $label)
                            <button type="button" class="btn-secondary" @mousedown.prevent @click="format('{{ $command }}')">{{ $label }}</button>
                        @endforeach
                    </div>
                    <div x-ref="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="itinerary-description-{{ $index }}"
                         @input="sync()" @paste.prevent="paste($event)" @drop.prevent
                         class="itinerary-rich-text min-h-36 bg-white p-3 outline-none focus:ring-2 focus:ring-inset focus:ring-teal-600/30 dark:bg-slate-900"></div>
                </div>
            </div>
            <div>
                <label class="form-label" for="itinerary-notes-{{ $index }}">Travel notes</label>
                <textarea id="itinerary-notes-{{ $index }}" wire:model="itineraryDays.{{ $index }}.travel_notes" class="form-input" rows="3" placeholder="Enter one note per line"></textarea>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="itinerary-overnight-{{ $index }}">Overnight</label>
                    <input id="itinerary-overnight-{{ $index }}" wire:model="itineraryDays.{{ $index }}.overnight" class="form-input" maxlength="255">
                </div>
                <div>
                    <label class="form-label" for="itinerary-meals-{{ $index }}">Meals included</label>
                    <input id="itinerary-meals-{{ $index }}" wire:model="itineraryDays.{{ $index }}.meals" class="form-input" maxlength="255">
                </div>
            </div>
            </div>
        </details>
    @endforeach
    </x-tours.itinerary-accordion>

    <div class="flex flex-wrap gap-2">
        @if(count($itineraryDays) < $dayLimit)
            <button type="button" wire:click="addItineraryDay" wire:loading.attr="disabled" class="btn-secondary">+ Add Day {{ count($itineraryDays) + 1 }} itinerary</button>
        @endif
        @if(count($itineraryDays) > 1)
            <button type="button" wire:click="removeLastItineraryDay" wire:confirm="Remove the last itinerary day?" class="btn-secondary">Remove Day {{ count($itineraryDays) }}</button>
        @endif
    </div>
</section>
