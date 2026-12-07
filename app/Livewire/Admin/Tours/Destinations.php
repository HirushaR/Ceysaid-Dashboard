<?php

namespace App\Livewire\Admin\Tours;

use App\Models\TourDestination;
use Illuminate\Support\Str;
use Livewire\Component;

class Destinations extends Component
{
    public string $name = '';

    public function add(): void
    {
        $this->authorizeAdmin();
        $this->name = Str::squish($this->name);
        $this->validate(['name' => ['required', 'string', 'max:255']]);

        $destination = TourDestination::firstOrCreate(
            ['normalized_name' => Str::lower($this->name)],
            ['name' => $this->name],
        );
        $destination->update(['active' => true]);
        $this->reset('name');
    }

    public function setActive(int $id, bool $active): void
    {
        $this->authorizeAdmin();
        TourDestination::findOrFail($id)->update(['active' => $active]);
    }

    public function render()
    {
        $this->authorizeAdmin();

        return view('livewire.admin.tours.destinations', [
            'destinations' => TourDestination::query()->orderByDesc('active')->orderBy('name')->get(),
        ])->layout('components.layouts.admin', ['title' => 'Tour destinations']);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }
}
