<section class="tour-editor-card space-y-5" aria-labelledby="pricing-options-heading">
    <div>
        <h2 id="pricing-options-heading">Flight and price options</h2>
        <p class="mt-1 text-sm text-slate-500">Create one option for each airline or departure. Each option has its own flights and traveller prices. Hotels and the day itinerary remain shared by the tour.</p>
    </div>

    @forelse($pricing_options as $optionIndex => $option)
        <fieldset wire:key="pricing-option-{{ $option['id'] }}" class="space-y-5 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
            <legend class="px-2 font-semibold">Option {{ $optionIndex + 1 }}</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="form-label" for="option-name-{{ $optionIndex }}">Airline / option name</label><input id="option-name-{{ $optionIndex }}" wire:model="pricing_options.{{ $optionIndex }}.name" class="form-input" placeholder="Air Asia · 20 kg baggage" maxlength="120">@error('pricing_options.'.$optionIndex.'.name')<p class="form-error">{{ $message }}</p>@enderror</div>
                <div><label class="form-label" for="option-notes-{{ $optionIndex }}">Baggage and option notes</label><input id="option-notes-{{ $optionIndex }}" wire:model="pricing_options.{{ $optionIndex }}.notes" class="form-input" placeholder="20 kg checked + 7 kg cabin" maxlength="500"></div>
                <div><label class="form-label" for="option-departure-{{ $optionIndex }}">Departure date</label><input id="option-departure-{{ $optionIndex }}" wire:model="pricing_options.{{ $optionIndex }}.departure_date" type="date" class="form-input"></div>
                <div><label class="form-label" for="option-return-{{ $optionIndex }}">Return date</label><input id="option-return-{{ $optionIndex }}" wire:model="pricing_options.{{ $optionIndex }}.return_date" type="date" class="form-input"></div>
            </div>

            <div class="space-y-3">
                <h3 class="font-semibold">Flight schedule</h3>
                @foreach($option['flight_rows'] ?? [] as $flightIndex => $flight)
                    <div wire:key="option-flight-{{ $option['id'] }}-{{ $flightIndex }}" class="grid gap-2 rounded-lg bg-slate-50 p-3 dark:bg-slate-800 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_2fr_1fr_1fr_auto]">
                        @foreach(['flight_number' => ['Flight number', 'text'], 'date' => ['Date', 'date'], 'sector' => ['Sector', 'text'], 'departure' => ['Departure', 'time'], 'arrival' => ['Arrival', 'time']] as $field => [$label, $type])
                            <div><label class="form-label" for="option-{{ $optionIndex }}-flight-{{ $flightIndex }}-{{ $field }}">{{ $label }}</label><input id="option-{{ $optionIndex }}-flight-{{ $flightIndex }}-{{ $field }}" wire:model="pricing_options.{{ $optionIndex }}.flight_rows.{{ $flightIndex }}.{{ $field }}" type="{{ $type }}" class="form-input">@error('pricing_options.'.$optionIndex.'.flight_rows.'.$flightIndex.'.'.$field)<p class="form-error">{{ $message }}</p>@enderror</div>
                        @endforeach
                        <button type="button" wire:click="removeOptionFlight({{ $optionIndex }}, {{ $flightIndex }})" class="btn-secondary self-end" aria-label="Remove flight {{ $flightIndex + 1 }} from option {{ $optionIndex + 1 }}">×</button>
                    </div>
                @endforeach
                <button type="button" wire:click="addOptionFlight({{ $optionIndex }})" class="btn-secondary">+ Add flight</button>
            </div>

            <div class="space-y-2">
                <h3 class="font-semibold">Customer cash prices</h3>
                <p class="text-sm text-slate-500">Enter only the categories this option offers. The normal price is calculated at 4% above cash. All prices are in LKR.</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b border-slate-200 dark:border-slate-700"><th class="py-2">Traveller category</th><th class="py-2">Cash price (LKR)</th><th class="py-2">Normal price (LKR)</th></tr></thead>
                        <tbody>
                            @foreach(\App\Models\Tour::PRICE_TIERS as $category => $label)
                                @php($cash = $option['prices'][$category] ?? null)
                                <tr class="border-b border-slate-100 dark:border-slate-800">
                                    <td class="py-2 pr-3 font-medium">{{ $label }}</td>
                                    <td class="py-2 pr-3"><input aria-label="{{ $label }} cash price for option {{ $optionIndex + 1 }}" wire:model.live.debounce.300ms="pricing_options.{{ $optionIndex }}.prices.{{ $category }}" type="number" min="0" step="0.01" placeholder="Not offered" class="form-input">@error('pricing_options.'.$optionIndex.'.prices.'.$category)<p class="form-error">{{ $message }}</p>@enderror</td>
                                    <td class="py-2 font-semibold">{{ $cash !== null && $cash !== '' ? number_format(\App\Models\Tour::normalPriceFromCash((float) $cash), 2) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <details wire:ignore.self class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <summary class="cursor-pointer font-semibold">Internal supplier costs and margin for this option</summary>
                <div class="mt-4 space-y-4">
                    <p class="text-sm text-slate-500">Add shared costs that apply to every traveller, then category specific supplier costs where rates differ. These costs never appear in the customer PDF.</p>
                    @foreach($option['supplier_lines'] ?? [] as $lineIndex => $line)
                        <div wire:key="supplier-{{ $option['id'] }}-{{ $lineIndex }}" class="grid gap-2 rounded-lg bg-slate-50 p-3 dark:bg-slate-800 sm:grid-cols-2 lg:grid-cols-[2fr_1.5fr_1fr_1.5fr_auto]">
                            <div><label class="form-label" for="supplier-description-{{ $optionIndex }}-{{ $lineIndex }}">Supplier item</label><input id="supplier-description-{{ $optionIndex }}-{{ $lineIndex }}" wire:model="pricing_options.{{ $optionIndex }}.supplier_lines.{{ $lineIndex }}.description" class="form-input" placeholder="Airfare, hotel, transfer">@error('pricing_options.'.$optionIndex.'.supplier_lines.'.$lineIndex.'.description')<p class="form-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="supplier-category-{{ $optionIndex }}-{{ $lineIndex }}">Applies to</label><select id="supplier-category-{{ $optionIndex }}-{{ $lineIndex }}" wire:model.live="pricing_options.{{ $optionIndex }}.supplier_lines.{{ $lineIndex }}.category" class="form-input"><option value="all">Every traveller</option>@foreach(\App\Models\Tour::PRICE_TIERS as $category => $label)<option value="{{ $category }}">{{ $label }}</option>@endforeach</select></div>
                            <div><label class="form-label" for="supplier-rate-{{ $optionIndex }}-{{ $lineIndex }}">Cost / person</label><input id="supplier-rate-{{ $optionIndex }}-{{ $lineIndex }}" wire:model.live.debounce.300ms="pricing_options.{{ $optionIndex }}.supplier_lines.{{ $lineIndex }}.rate" type="number" min="0" step="0.01" class="form-input">@error('pricing_options.'.$optionIndex.'.supplier_lines.'.$lineIndex.'.rate')<p class="form-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="supplier-currency-{{ $optionIndex }}-{{ $lineIndex }}">Vendor currency</label><select id="supplier-currency-{{ $optionIndex }}-{{ $lineIndex }}" wire:model.live="pricing_options.{{ $optionIndex }}.supplier_lines.{{ $lineIndex }}.currency" class="form-input">@foreach($this->costingCurrencies() as $code => $name)<option value="{{ $code }}">{{ $code }} – {{ $name }}</option>@endforeach</select></div>
                            <button type="button" wire:click="removeOptionSupplierLine({{ $optionIndex }}, {{ $lineIndex }})" class="btn-secondary self-end" aria-label="Remove supplier item {{ $lineIndex + 1 }}">×</button>
                        </div>
                    @endforeach
                    <button type="button" wire:click="addOptionSupplierLine({{ $optionIndex }})" class="btn-secondary">+ Add supplier cost</button>
                    @if($this->optionRateCurrencies($optionIndex))
                        <fieldset class="rounded-lg border border-slate-200 p-4 dark:border-slate-700"><legend class="px-2 font-semibold">Exchange rates to LKR</legend>
                            <div class="divide-y divide-slate-200 dark:divide-slate-700">
                                @foreach($this->optionRateCurrencies($optionIndex) as $currency)
                                    <div class="grid items-center gap-2 py-2 sm:grid-cols-2"><label class="text-sm" for="option-fx-{{ $optionIndex }}-{{ $currency }}">{{ $currency }} – {{ $this->costingCurrencies()[$currency] }}</label><div><input id="option-fx-{{ $optionIndex }}-{{ $currency }}" wire:model.live.debounce.300ms="pricing_options.{{ $optionIndex }}.exchange_rates.{{ $currency }}" type="number" min="0.000001" step="any" class="form-input" placeholder="1 {{ $currency }} in LKR">@error('pricing_options.'.$optionIndex.'.exchange_rates.'.$currency)<p class="form-error">{{ $message }}</p>@enderror</div></div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                    @php($ratesComplete = collect($this->optionRateCurrencies($optionIndex))->every(fn ($code) => (float) ($option['exchange_rates'][$code] ?? 0) > 0))
                    @if(!empty($option['supplier_lines']) && !$ratesComplete)
                        <p class="text-sm text-amber-700">Enter the exchange rates above to calculate supplier cost and margin.</p>
                    @endif
                    @if(!empty($option['supplier_lines']) && $ratesComplete)
                        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="py-2">Category</th><th>Cash sale</th><th>Supplier cost</th><th>Cash margin</th></tr></thead><tbody>
                            @foreach(\App\Models\Tour::PRICE_TIERS as $category => $label)
                                @if(($cash = $option['prices'][$category] ?? null) !== null && $cash !== '')
                                    @php($cost = $this->optionCostPerCategory($optionIndex, $category))
                                    <tr class="border-t border-slate-200 dark:border-slate-700"><td class="py-2">{{ $label }}</td><td>LKR {{ number_format((float) $cash, 2) }}</td><td>LKR {{ number_format($cost, 2) }}</td><td>LKR {{ number_format((float) $cash - $cost, 2) }}</td></tr>
                                @endif
                            @endforeach
                        </tbody></table></div>
                    @endif
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.boolean="pricing_options.{{ $optionIndex }}.supplier_confirmed"> Supplier rates reconfirmed</label>
                </div>
            </details>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="copyPricingOption({{ $optionIndex }})" class="btn-secondary">Copy option and prices</button>
                <button type="button" wire:click="removePricingOption({{ $optionIndex }})" wire:confirm="Remove this flight and price option?" class="btn-secondary">Remove option</button>
            </div>
        </fieldset>
    @empty
        <div class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 dark:border-slate-700">No flight and price options yet. Add one for each offer you want to show in the customer PDF.</div>
    @endforelse

    <button type="button" wire:click="addPricingOption" class="btn-primary">+ Add price option</button>
</section>
