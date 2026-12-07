<div class="mx-auto max-w-3xl space-y-5">
    <div class="page-heading">
        <h1>Tour destinations</h1>
        <a href="{{ route('admin.tours.index') }}" class="btn-secondary">Back to tours</a>
    </div>

    <form wire:submit="add" class="panel p-5">
        <label class="form-label" for="destination-name">Destination name</label>
        <div class="flex flex-wrap gap-3">
            <input id="destination-name" wire:model="name" maxlength="255" class="form-input min-w-48 flex-1" required>
            <button class="btn-primary" type="submit" wire:loading.attr="disabled">Add destination</button>
        </div>
        @error('name')<p class="form-error mt-2" role="alert">{{ $message }}</p>@enderror
    </form>

    <section class="panel">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Destination</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse($destinations as $destination)
                        <tr wire:key="destination-{{ $destination->id }}">
                            <td>{{ $destination->name }}</td>
                            <td>{{ $destination->active ? 'Active' : 'Removed' }}</td>
                            <td class="text-right">
                                <button type="button" wire:click="setActive({{ $destination->id }}, {{ $destination->active ? 'false' : 'true' }})" class="btn-secondary">
                                    {{ $destination->active ? 'Remove' : 'Restore' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">No destinations have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
