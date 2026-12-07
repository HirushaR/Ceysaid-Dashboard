<section class="tour-editor-card space-y-4">
    <h2 class="text-lg font-semibold">Internal costing</h2>
    <p class="text-sm text-slate-500">Enter USD supplier rates and a fixed LKR markup per person. The normal selling price is 4% above the cash price.</p>
    @if(!empty($costing['lines']))
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-600 dark:border-slate-700 dark:text-slate-300">
                    <tr><th scope="col" class="px-2 py-3">Component</th><th scope="col" class="px-2 py-3">USD / person</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @foreach($costing['lines'] as $index => $line)
                        <tr wire:key="cost-{{ $index }}" class="border-b border-slate-200 dark:border-slate-700">
                            <td class="w-5/12 px-2 py-3"><input aria-label="Component {{ $index + 1 }}" wire:model="costing.lines.{{ $index }}.description" class="form-input"></td>
                            <td class="w-5/12 px-2 py-3"><input aria-label="USD per person for component {{ $index + 1 }}" wire:model.live.debounce.300ms="costing.lines.{{ $index }}.rate" type="number" min="0" step="0.01" class="form-input"></td>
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
            <div><label class="form-label" for="cost-fx">USD to LKR rate</label><input id="cost-fx" wire:model.live.debounce.300ms="costing.fx" type="number" min="0.01" step="0.01" class="form-input"></div>
            <div><label class="form-label" for="cost-markup">Markup per person (LKR)</label><input id="cost-markup" wire:model.live.debounce.300ms="costing.markup_amount" type="number" min="0" step="0.01" class="form-input"></div>
            <div><label class="form-label" for="cost-confirmed">Supplier rate check</label><select id="cost-confirmed" wire:model.boolean="costing.confirmed" class="form-input"><option value="0">Pending reconfirmation</option><option value="1">Rates reconfirmed</option></select></div>
        </div>
        @php
            $travellers = $builderLead?->booked_pax ?? (int) $seat_capacity;
            $totals = $this->costingTotals($travellers);
            $metrics = ['cost' => 'Cost per person', 'cash' => 'Cash price per person', 'sell' => 'Normal selling price per person'];
            if ($travellers > 0) {
                $metrics += $builderLead
                    ? ['total' => 'Group selling price', 'profit' => 'Group gross profit']
                    : ['total' => 'Selling price at capacity', 'profit' => 'Gross profit at capacity'];
            }
        @endphp
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5" aria-live="polite">
            @foreach($metrics as $key => $label)
                <article class="rounded-lg bg-teal-50 p-4 dark:bg-teal-950/50"><p class="text-xs font-medium uppercase text-slate-600 dark:text-slate-300">{{ $label }}</p><strong class="text-xl">LKR {{ number_format($totals[$key], 2) }}</strong></article>
            @endforeach
        </div>
    @endif
</section>
