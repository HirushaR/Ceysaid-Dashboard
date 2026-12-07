<?php

namespace App\Livewire\Admin\Tours;

use App\Models\Tour;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Show extends Component
{
    public Tour $tour;

    public function render()
    {
        Gate::authorize('view', $this->tour);
        $summary = Gate::allows('viewFinancials', Tour::class) ? $this->financialSummary() : null;

        return view('livewire.admin.tours.show', compact('summary'))
            ->layout('components.layouts.admin', ['title' => $this->tour->tour_code]);
    }

    private function financialSummary(): array
    {
        $this->tour->load([
            'leads.assignedUser',
            'invoices.customerPayments',
            'invoices.vendorBills.vendorBillPayments',
            'vendorBills.supplier',
            'vendorBills.vendorBillPayments',
        ]);

        $revenue = (float) $this->tour->invoices->sum('total_amount');
        $received = (float) $this->tour->invoices->sum(fn ($invoice) => (float) $invoice->payment_amount);
        $invoiceBills = $this->tour->invoices->flatMap->vendorBills;
        $allBills = $invoiceBills->concat($this->tour->vendorBills)->unique('id');
        $supplierCosts = (float) $allBills->sum('bill_amount');
        $supplierPaid = (float) $allBills->sum(fn ($bill) => $bill->total_paid_amount);

        return compact('revenue', 'received', 'supplierCosts', 'supplierPaid') + [
            'receivable' => $revenue - $received,
            'payable' => $supplierCosts - $supplierPaid,
            'profit' => $revenue - $supplierCosts,
        ];
    }
}
