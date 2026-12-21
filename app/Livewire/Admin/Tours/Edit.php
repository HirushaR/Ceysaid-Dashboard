<?php

namespace App\Livewire\Admin\Tours;

use App\Enums\TourStatus;
use App\Livewire\Admin\Tours\Concerns\EditsFeaturedImage;
use App\Livewire\Admin\Tours\Concerns\EditsItinerary;
use App\Livewire\Admin\Tours\Concerns\EditsPlanningDetails;
use App\Models\Tour;
use App\Models\TourDestination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Edit extends Component
{
    use EditsFeaturedImage;
    use EditsItinerary;
    use EditsPlanningDetails;

    public Tour $tour;

    public string $tour_code = '';

    public string $name = '';

    public string $tour_type = 'group_tour';

    public string $departure_date = '';

    public string $return_date = '';

    public $package_price = 0;

    public string $currency = 'LKR';

    public $seat_capacity = null;

    public string $status = 'open';

    public $estimated_vendor_cost = null;

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('update', $this->tour);
        foreach (['tour_code', 'name', 'tour_type', 'currency', 'seat_capacity', 'estimated_vendor_cost'] as $field) {
            $this->{$field} = $this->tour->{$field};
        }
        $this->package_price = $this->tour->cashPrice();
        $this->loadCosting($this->tour->costing);
        $this->price_tiers = $this->tour->price_tiers ?? [];
        $this->loadPricingOptions($this->tour);
        $this->planning_details = $this->tour->planning_details ?? [];
        unset($this->planning_details['featured_image'], $this->planning_details['featured_image_disk']);
        $this->loadItinerary();
        $this->notes = $this->tour->notes ?? '';
        $this->status = $this->tour->status->value;
        $this->departure_date = $this->tour->departure_date?->toDateString() ?? '';
        $this->return_date = $this->tour->return_date?->toDateString() ?? '';
    }

    public function save()
    {
        $this->normalizePricingOptions();
        Gate::authorize('update', $this->tour);
        $data = $this->applyCosting($this->validate([
            'tour_code' => ['required', 'string', 'max:50', Rule::unique('tours')->ignore($this->tour)],
            'name' => ['required', 'string', 'max:255'],
            'tour_type' => ['required', 'in:'.implode(',', array_keys(Tour::TYPES))],
            'departure_date' => ['required', 'date_format:Y-m-d'],
            'return_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:departure_date'],
            'package_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'in:LKR,USD,SGD,CNY'],
            'seat_capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:'.implode(',', array_keys(TourStatus::options()))],
            'estimated_vendor_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...$this->featuredImageRules(),
            ...$this->itineraryRules(),
            ...$this->planningRules($this->tour->planning_details['destination'] ?? null),
        ]));
        foreach (['return_date', 'seat_capacity', 'estimated_vendor_cost'] as $field) {
            if (blank($data[$field] ?? null)) {
                $data[$field] = null;
            }
        }
        $operations = auth()->user()->isOperation();
        if (Gate::denies('create', Tour::class)) {
            unset($data['tour_code'], $data['tour_type'], $data['status']);
        }
        unset($data['featuredImage'], $data['removeFeaturedImage']);
        $data = $this->applyItinerary($data);
        $removedCover = null;
        $this->saveWithFeaturedImage(function (?string $newCover) use ($data, &$removedCover) {
            $removedCover = DB::transaction(function () use ($data, $newCover) {
                $tour = Tour::lockForUpdate()->findOrFail($this->tour->id);
                Gate::authorize('update', $tour);
                $oldCover = $tour->featuredImagePath();
                $oldDisk = $tour->featuredImageDisk();
                $cover = $newCover ?? ($this->removeFeaturedImage ? null : $oldCover);

                if ($cover) {
                    $data['planning_details']['featured_image'] = $cover;
                    $data['planning_details']['featured_image_disk'] = $newCover ? 's3' : $oldDisk;
                }
                $tour->update($data);

                return $oldCover && $cover !== $oldCover ? [$oldCover, $oldDisk] : null;
            });
        });

        if ($removedCover) {
            [$path, $disk] = $removedCover;
            Storage::disk($disk)->delete($path);
        }
        session()->flash('success', 'Tour updated.');

        return $this->redirectRoute($operations ? 'admin.tours.edit' : 'admin.tours.show', $this->tour, navigate: true);
    }

    public function render()
    {
        $this->normalizePricingOptions();
        Gate::authorize('update', $this->tour);

        $user = auth()->user();
        $builderLead = $this->tour->tour_type === 'custom'
            ? $this->tour->leads()
                ->when($user->isSales(), fn ($query) => $query->forSalesTourEditing($user))
                ->when($user->isOperation(), fn ($query) => $query->where('assigned_operator', $user->id))
                ->first()
            : null;

        return view('livewire.admin.tours.form', ['coverTour' => $this->tour, 'builderLead' => $builderLead, 'destinationOptions' => TourDestination::activeNames(), 'heading' => 'Edit tour', 'submitLabel' => 'Save changes', 'statuses' => TourStatus::options()])
            ->layout('components.layouts.admin', ['title' => 'Edit '.$this->tour->tour_code]);
    }
}
