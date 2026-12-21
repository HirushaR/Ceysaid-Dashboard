<?php

namespace App\Livewire\Admin\Tours;

use App\Enums\TourStatus;
use App\Livewire\Admin\Tours\Concerns\EditsFeaturedImage;
use App\Livewire\Admin\Tours\Concerns\EditsItinerary;
use App\Livewire\Admin\Tours\Concerns\EditsPlanningDetails;
use App\Models\Lead;
use App\Models\Tour;
use App\Models\TourDestination;
use App\Services\TourCodeGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Create extends Component
{
    use EditsFeaturedImage;
    use EditsItinerary;
    use EditsPlanningDetails;

    #[Locked]
    public ?int $sourceTourId = null;

    #[Locked]
    public ?int $leadId = null;

    public string $tour_code = '';

    public string $name = '';

    public string $tour_type = 'custom';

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
        $lead = request()->filled('lead') ? Lead::findOrFail(request()->integer('lead')) : null;
        if ($lead) {
            Gate::authorize('planForLead', [Tour::class, $lead]);
            $this->leadId = $lead->id;
        } else {
            Gate::authorize('create', Tour::class);
        }

        if (request()->filled('copy')) {
            $sources = Tour::query();
            if ($lead || request()->filled('library')) {
                $sources->reusableSource(request()->query('library', 'history'));
            }
            $source = $sources->findOrFail(request()->integer('copy'));
            $this->sourceTourId = $source->id;
            $this->name = $source->name;
            $this->currency = $source->currency;
            $this->planning_details = $source->planning_details ?? [];
            $this->loadItinerary();
            unset($this->planning_details['valid_until'], $this->planning_details['featured_image'], $this->planning_details['featured_image_disk']);
            if (! empty($this->planning_details['flight_rows'])) {
                $this->planning_details['flight_rows'] = array_map(
                    fn (array $flight) => array_replace($flight, ['date' => null]),
                    $this->planning_details['flight_rows'],
                );
            }
            if ($source->costing) {
                $this->loadCosting($source->costing);
                $this->costing['confirmed'] = false;
            }
            $this->price_tiers = $source->price_tiers ?? [];
            $this->loadPricingOptions($source);
            $this->status = TourStatus::Draft->value;
        }

        if ($lead) {
            $this->tour_type = 'custom';
            $this->status = TourStatus::Draft->value;
            $this->planning_details['destination'] ??= $lead->destination;
            $this->departure_date = $lead->depature_date?->toDateString() ?? '';
        }

        $destination = $this->planning_details['destination'] ?? null;
        $this->planning_details['destination'] = collect(TourDestination::activeNames())->first(
            fn (string $name) => strcasecmp($name, trim((string) $destination)) === 0,
        );
    }

    public function save(TourCodeGenerator $codes)
    {
        $this->normalizePricingOptions();
        if ($this->leadId === null) {
            Gate::authorize('create', Tour::class);
        }

        $data = $this->applyCosting($this->validate($this->rules()));
        if (blank($data['tour_code'])) {
            $data['tour_code'] = $codes->generate(null, Carbon::parse($data['departure_date']), $data['name']);
        }
        $source = $this->sourceTourId ? Tour::findOrFail($this->sourceTourId) : null;
        unset($data['featuredImage'], $data['removeFeaturedImage']);
        $tour = new Tour($this->applyItinerary($data));
        $tour->return_date = $data['return_date'] ?: null;
        $tour->source_tour_id = $source?->id;
        $this->saveWithFeaturedImage(function (?string $cover) use ($tour) {
            if ($cover) {
                $tour->planning_details = array_merge($tour->planning_details ?? [], ['featured_image' => $cover, 'featured_image_disk' => 's3']);
            }

            DB::transaction(function () use ($tour) {
                if ($this->leadId === null) {
                    $tour->save();

                    return;
                }

                $lead = Lead::lockForUpdate()->findOrFail($this->leadId);
                Gate::authorize('planForLead', [Tour::class, $lead]);
                if ($lead->tour_id !== null) {
                    throw ValidationException::withMessages(['tour_type' => 'This lead already has a linked tour. Clear that link before creating a replacement.']);
                }
                $tour->tour_type = 'custom';
                $tour->status = TourStatus::Draft;
                $tour->save();
                $lead->update(['tour_id' => $tour->id]);
            });
        }, $source?->featuredImagePath(), $source?->featuredImageDisk() ?? 's3');
        session()->flash('success', 'Tour created.');

        return $this->redirectRoute('admin.tours.edit', $tour, navigate: true);
    }

    private function rules(): array
    {
        return [
            'tour_code' => ['nullable', 'string', 'max:50', 'unique:tours,tour_code'],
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
            ...$this->planningRules(),
        ];
    }

    public function render()
    {
        $this->normalizePricingOptions();
        $lead = $this->leadId ? Lead::findOrFail($this->leadId) : null;
        if ($lead) {
            Gate::authorize('planForLead', [Tour::class, $lead]);
        }

        return view('livewire.admin.tours.form', ['coverTour' => $this->sourceTourId ? Tour::find($this->sourceTourId) : null, 'builderLead' => $lead, 'destinationOptions' => TourDestination::activeNames(), 'heading' => $this->leadId ? 'Tour details and costing' : 'New tour', 'submitLabel' => 'Create tour', 'statuses' => TourStatus::options()])
            ->layout('components.layouts.admin', ['title' => 'New tour']);
    }
}
