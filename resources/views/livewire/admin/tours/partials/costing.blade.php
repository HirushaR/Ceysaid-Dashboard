<section class="tour-editor-card space-y-4">
    <h2 class="text-lg font-semibold">Internal costing</h2>
    <p class="text-sm text-slate-500">Enter supplier prices in the vendor’s currency and a fixed LKR markup for the adult double reference price. Set the selling price for each traveller category below. The normal price is 4% above the cash price.</p>
    @if(!empty($costing['lines']))
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300">
                    <tr><th scope="col" class="px-2 py-3">Component</th><th scope="col" class="px-2 py-3">Price per person</th><th scope="col" class="px-2 py-3">Currency</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @foreach($costing['lines'] as $index => $line)
                        <tr wire:key="cost-{{ $index }}" class="border-b border-slate-200 dark:border-slate-700">
                            <td class="w-5/12 px-2 py-3"><input aria-label="Component {{ $index + 1 }}" wire:model="costing.lines.{{ $index }}.description" class="form-input"></td>
                            <td class="w-5/12 px-2 py-3"><input aria-label="Price per person for component {{ $index + 1 }}" wire:model.live.debounce.300ms="costing.lines.{{ $index }}.rate" type="number" min="0" step="0.01" class="form-input"></td>
                            <td class="px-2 py-3">
                                <select aria-label="Currency for component {{ $index + 1 }}" wire:model.live="costing.lines.{{ $index }}.currency" class="form-input">
                                    @foreach($this->costingCurrencies() as $currency => $name)
                                        <option value="{{ $currency }}">{{ $currency }} – {{ $name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-3"><button type="button" wire:click="removeCostComponent({{ $index }})" class="btn-secondary" aria-label="Remove component {{ $index + 1 }}">×</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <button type="button" wire:click="addCostComponent" class="btn-secondary">+ Add cost component</button>
    @if(!empty($costing['lines']))
        <div class="grid gap-4 sm:grid-cols-3">
            @if($this->costingRateCurrencies())
                <fieldset class="rounded-xl border border-slate-200 p-4 dark:border-slate-700 sm:col-span-3">
                    <legend class="px-2 text-sm font-semibold">Exchange rates to LKR</legend>
                    <div class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($this->costingRateCurrencies() as $currency)
                            <div wire:key="cost-fx-{{ $currency }}" class="grid items-center gap-2 py-3 first:pt-0 last:pb-0 sm:grid-cols-[minmax(0,1fr)_minmax(0,16rem)]">
                                <label for="cost-fx-{{ $currency }}" class="text-sm font-medium">
                                    {{ $currency }} – {{ $this->costingCurrencies()[$currency] }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $currency }} to LKR rate</span>
                                </label>
                                <input id="cost-fx-{{ $currency }}" wire:model.live.debounce.300ms="costing.exchange_rates.{{ $currency }}" type="number" min="0.000001" step="any" class="form-input">
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <div><label class="form-label" for="cost-markup">Markup per person (LKR)</label><input id="cost-markup" wire:model.live.debounce.300ms="costing.markup_amount" type="number" min="0" step="0.01" class="form-input"></div>
            <div><label class="form-label" for="cost-confirmed">Supplier rate check</label><select id="cost-confirmed" wire:model.boolean="costing.confirmed" class="form-input"><option value="0">Pending reconfirmation</option><option value="1">Rates reconfirmed</option></select></div>
        </div>
        @php
            $travellers = $builderLead?->occupied_seats ?? (int) $seat_capacity;
            $totals = $this->costingTotals($travellers);
            $metrics = ['cost' => 'Reference cost per person', 'cash' => 'Reference cash price', 'sell' => 'Reference normal price'];
            if ($travellers > 0) {
                $metrics += $builderLead
                    ? ['total' => 'Reference group estimate', 'profit' => 'Reference group margin']
                    : ['total' => 'Reference sale at capacity', 'profit' => 'Reference margin at capacity'];
            }
        @endphp
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5" aria-live="polite">
            @foreach($metrics as $key => $label)
                <article class="rounded-lg bg-teal-50 p-4 dark:bg-teal-950/50"><p class="text-xs font-medium uppercase text-slate-600 dark:text-slate-300">{{ $label }}</p><strong class="text-xl">LKR {{ number_format($totals[$key], 2) }}</strong></article>
            @endforeach
        </div>
    @endif
</section>
