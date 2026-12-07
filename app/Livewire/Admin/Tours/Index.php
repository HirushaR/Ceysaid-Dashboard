<?php

namespace App\Livewire\Admin\Tours;

use App\Enums\TourStatus;
use App\Models\Tour;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function render()
    {
        Gate::authorize('viewAny', Tour::class);

        $tours = Tour::query()->with('leads')
            ->when($this->search, fn ($query) => $query->where(fn ($match) => $match
                ->where('tour_code', 'like', '%'.$this->search.'%')
                ->orWhere('name', 'like', '%'.$this->search.'%')))
            ->when($this->status, fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('departure_date')
            ->paginate(25);

        return view('livewire.admin.tours.index', ['tours' => $tours, 'statuses' => TourStatus::options()])
            ->layout('components.layouts.admin', ['title' => 'Tours']);
    }
}
