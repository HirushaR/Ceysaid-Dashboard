<section class="panel p-5" aria-label="Lead context">
    <dl class="grid grid-cols-2 gap-4 text-sm lg:grid-cols-5">
        <div><dt class="section-label">Lead</dt><dd class="font-semibold">{{ $builderLead->reference_id ?: '#'.$builderLead->id }} · {{ $builderLead->customer_name }}</dd></div>
        <div><dt class="section-label">Request</dt><dd class="font-semibold">{{ $builderLead->destination ?: 'Destination pending' }} · {{ $builderLead->booked_pax }} travellers</dd></div>
        <div><dt class="section-label">Departure</dt><dd class="font-semibold">{{ $builderLead->depature_date?->format('d M Y') ?? 'Pending' }}</dd></div>
        <div><dt class="section-label">Salesperson</dt><dd class="font-semibold">{{ $builderLead->assignedUser?->name ?? 'Unassigned' }}</dd></div>
        <div><dt class="section-label">Operations</dt><dd class="font-semibold">{{ $builderLead->assignedOperator?->name ?? 'Unassigned' }}</dd></div>
    </dl>
</section>
