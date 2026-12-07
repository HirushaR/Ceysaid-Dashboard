<div x-data="{
    expanded: false,
    updateExpanded() {
        const rows = [...this.$refs.days.querySelectorAll(':scope > details')]
        this.expanded = rows.length > 0 && rows.every(row => row.open)
    },
    toggleDays() {
        const next = !this.expanded
        this.$refs.days.querySelectorAll(':scope > details').forEach(row => { row.open = next })
        this.updateExpanded()
    }
}">
    <div class="flex justify-end">
        <button type="button" class="px-3 py-1 text-sm font-medium hover:underline" @click="toggleDays()" x-text="expanded ? 'Collapse all' : 'Expand all'">Expand all</button>
    </div>
    <div x-ref="days" x-init="updateExpanded()" class="divide-y divide-slate-200 dark:divide-slate-700">
        {{ $slot }}
    </div>
</div>
