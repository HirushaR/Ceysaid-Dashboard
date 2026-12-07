<?php

namespace App\Livewire\Admin\Tours;

use App\Models\Lead;
use App\Models\Tour;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ChooseSource extends Component
{
    use WithPagination;

    public ?Lead $lead = null;

    public string $library = 'history';

    public string $search = '';

    public string $duration = '';

    public function chooseLibrary(string $library): void
    {
        abort_unless(in_array($library, ['history', 'standard'], true), 422);
        $this->library = $library;
        $this->reset('search', 'duration');
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDuration(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        if ($this->lead) {
            Gate::authorize('planForLead', [Tour::class, $this->lead]);
            $this->lead->loadMissing(['assignedUser', 'tourMaster']);
        } else {
            Gate::authorize('create', Tour::class);
        }
        $keyword = '%'.mb_substr(trim($this->search), 0, 100).'%';

        $tours = Tour::query()->reusableSource($this->library)
            ->where(fn ($query) => $query->where('name', 'like', $keyword)
                ->orWhere('tour_code', 'like', $keyword)
                ->orWhere('planning_details->destination', 'like', $keyword)
                ->orWhere('planning_details->itinerary', 'like', $keyword))
            ->latest('departure_date');

        if (ctype_digit($this->duration) && (int) $this->duration > 0) {
            $days = (int) $this->duration;
            $difference = $tours->getConnection()->getDriverName() === 'sqlite'
                ? 'julianday(coalesce(return_date, departure_date)) - julianday(departure_date)'
                : 'datediff(coalesce(return_date, departure_date), departure_date)';
            $tours->whereRaw("($difference) = ?", [$days - 1]);
        }

        return view('livewire.admin.tours.choose-source', ['tours' => $tours->paginate(12)])
            ->layout('components.layouts.admin', ['title' => 'Plan tour']);
    }
}
