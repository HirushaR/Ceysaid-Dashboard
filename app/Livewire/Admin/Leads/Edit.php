<?php

namespace App\Livewire\Admin\Leads;

use App\Enums\Platform;
use App\Enums\Priority;
use App\Enums\ServiceStatus;
use App\Models\Attachment;
use App\Models\Lead;
use App\Models\Tour;
use App\Models\User;
use App\Services\TourBookingPricing;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    public Lead $lead;

    public string $customer_name = '';

    public string $platform = 'other';

    public string $contact_method = 'phone';

    public string $contact_value = '';

    public string $destination = '';

    public string $tour = '';

    public string $message = '';

    public string $priority = 'medium';

    public ?string $arrival_date = null;

    public ?string $depature_date = null;

    public int $number_of_adults = 1;

    public int $number_of_children = 0;

    public int $number_of_infants = 0;

    public bool $is_group_lead = false;

    public bool $is_cruise_lead = false;

    public ?int $tour_id = null;

    public array $room_plan = [];

    public ?string $selected_pricing_option = null;

    public ?int $assigned_to = null;

    public ?int $assigned_operator = null;

    public string $air_ticket_status = 'pending';

    public string $hotel_status = 'pending';

    public string $visa_status = 'pending';

    public string $land_package_status = 'pending';

    public array $uploads = [];

    public string $upload_type = 'document';

    public function mount(): void
    {
        abort_if($this->lead->is_other_lead, 404);
        abort_unless($this->canEditDetails() || $this->canEditServices(), 403);
        $this->fill([
            'customer_name' => (string) ($this->lead->customer_name ?? ''),
            'platform' => $this->lead->platform ?: Platform::OTHER->value,
            'contact_method' => $this->lead->contact_method ?: 'phone',
            'contact_value' => (string) ($this->lead->contact_value ?? ''),
            'destination' => (string) ($this->lead->destination ?? ''),
            'tour' => (string) ($this->lead->tour ?? ''),
            'message' => (string) ($this->lead->message ?? ''),
            'priority' => $this->lead->priority ?: Priority::MEDIUM->value,
            'number_of_adults' => max(1, (int) ($this->lead->number_of_adults ?? 1)),
            'number_of_children' => max(0, (int) ($this->lead->number_of_children ?? 0)),
            'number_of_infants' => max(0, (int) ($this->lead->number_of_infants ?? 0)),
            'is_group_lead' => (bool) $this->lead->is_group_lead,
            'is_cruise_lead' => (bool) $this->lead->is_cruise_lead,
            'tour_id' => $this->lead->tour_id,
            'room_plan' => $this->lead->room_plan ?? [],
            'selected_pricing_option' => $this->lead->selected_pricing_option,
            'assigned_to' => $this->lead->assigned_to,
            'assigned_operator' => $this->lead->assigned_operator,
            'air_ticket_status' => $this->lead->air_ticket_status ?: ServiceStatus::PENDING->value,
            'hotel_status' => $this->lead->hotel_status ?: ServiceStatus::PENDING->value,
            'visa_status' => $this->lead->visa_status ?: ServiceStatus::PENDING->value,
            'land_package_status' => $this->lead->land_package_status ?: ServiceStatus::PENDING->value,
        ]);
        $this->arrival_date = $this->lead->arrival_date?->format('Y-m-d');
        $this->depature_date = $this->lead->depature_date?->format('Y-m-d');
    }

    public function canEditDetails(): bool
    {
        $user = auth()->user();

        return $user->isAdmin() || ($user->isSales() && ($this->lead->assigned_to === $user->id || $this->lead->created_by === $user->id) && $user->canEditResource('leads'));
    }

    public function canEditServices(): bool
    {
        $user = auth()->user();

        return $user->isAdmin() || ($user->isOperation() && $this->lead->assigned_operator === $user->id);
    }

    public function canAssign(): bool
    {
        return auth()->user()->isAdmin();
    }

    public function addRoom(): void
    {
        abort_unless($this->canEditDetails(), 403);
        if (count($this->room_plan) < 20) {
            $this->room_plan[] = ['room_category' => '', 'adults' => 1, 'child_with_bed' => 0, 'child_without_bed' => 0, 'child_under_3' => 0, 'infant' => 0];
        }
    }

    public function removeRoom(int $index): void
    {
        abort_unless($this->canEditDetails(), 403);
        unset($this->room_plan[$index]);
        $this->room_plan = array_values($this->room_plan);
    }

    public function roomQuote(): ?array
    {
        if (! $this->tour_id || $this->room_plan === []) {
            return null;
        }
        try {
            $tour = Tour::find($this->tour_id);

            return $tour ? app(TourBookingPricing::class)->quote($tour, $this->room_plan, (int) $this->number_of_adults, (int) $this->number_of_children, (int) $this->number_of_infants, $this->selected_pricing_option) : null;
        } catch (ValidationException) {
            return null;
        }
    }

    public function save()
    {
        $data = [];
        if ($this->canEditDetails()) {
            $data += $this->validate(['customer_name' => ['required', 'string', 'max:255'], 'platform' => ['required', 'in:'.implode(',', array_column(Platform::cases(), 'value'))], 'contact_method' => ['nullable', 'string', 'max:32'], 'contact_value' => ['nullable', 'string', 'max:255'], 'destination' => ['nullable', 'string', 'max:255'], 'tour' => ['nullable', 'string', 'max:255'], 'message' => ['nullable', 'string', 'max:10000'], 'priority' => ['required', 'in:'.implode(',', array_column(Priority::cases(), 'value'))], 'arrival_date' => ['nullable', 'date'], 'depature_date' => ['nullable', 'date', 'after_or_equal:arrival_date'], 'number_of_adults' => ['required', 'integer', 'min:1'], 'number_of_children' => ['required', 'integer', 'min:0'], 'number_of_infants' => ['required', 'integer', 'min:0'], 'is_group_lead' => ['boolean'], 'is_cruise_lead' => ['boolean'], 'tour_id' => ['nullable', 'exists:tours,id']]);
            $data += $this->validate([
                'room_plan' => ['array', 'list', 'max:20'],
                'room_plan.*' => ['array:room_category,adults,child_with_bed,child_without_bed,child_under_3,infant'],
                'room_plan.*.room_category' => ['nullable', 'string', 'max:100'],
                'room_plan.*.adults' => ['required', 'integer', 'between:1,3'],
                'room_plan.*.child_with_bed' => ['required', 'integer', 'min:0'],
                'room_plan.*.child_without_bed' => ['required', 'integer', 'min:0'],
                'room_plan.*.child_under_3' => ['sometimes', 'integer', 'min:0'],
                'room_plan.*.infant' => ['required', 'integer', 'min:0'],
                'selected_pricing_option' => ['nullable', 'string', 'max:36'],
            ]);
        }
        if ($this->canEditServices()) {
            $data += $this->validate(['air_ticket_status' => ['required', 'in:'.implode(',', array_column(ServiceStatus::cases(), 'value'))], 'hotel_status' => ['required', 'in:'.implode(',', array_column(ServiceStatus::cases(), 'value'))], 'visa_status' => ['required', 'in:'.implode(',', array_column(ServiceStatus::cases(), 'value'))], 'land_package_status' => ['required', 'in:'.implode(',', array_column(ServiceStatus::cases(), 'value'))]]);
        }
        if ($this->canAssign()) {
            $data += $this->validate(['assigned_to' => ['nullable', 'exists:users,id'], 'assigned_operator' => ['nullable', 'exists:users,id']]);
        }
        if (! empty($data['is_cruise_lead'])) {
            $data['is_group_lead'] = false;
        } elseif (! empty($data['is_group_lead'])) {
            $data['is_cruise_lead'] = false;
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $lead = Lead::lockForUpdate()->findOrFail($this->lead->id);
            if (! empty($data['tour_id'])) {
                $tour = Tour::lockForUpdate()->findOrFail($data['tour_id']);
                if ($tour->tour_type === 'custom' && $tour->leads()->whereKeyNot($lead->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'tour_id' => 'This custom tour already belongs to another lead.',
                    ]);
                }
                if ($data['room_plan'] !== []) {
                    app(TourBookingPricing::class)->quote($tour, $data['room_plan'], $data['number_of_adults'], $data['number_of_children'], $data['number_of_infants'], $data['selected_pricing_option']);
                }
            } elseif (($data['room_plan'] ?? []) !== []) {
                throw ValidationException::withMessages(['room_plan' => 'Select a tour before adding rooms.']);
            }
            if ($this->canEditDetails() && $lead->booking_price_snapshot
                && ($lead->tour_id != ($data['tour_id'] ?? null)
                    || $lead->number_of_adults != ($data['number_of_adults'] ?? null)
                    || $lead->number_of_children != ($data['number_of_children'] ?? null)
                    || $lead->number_of_infants != ($data['number_of_infants'] ?? null)
                    || $lead->selected_pricing_option != ($data['selected_pricing_option'] ?? null)
                    || $lead->room_plan != ($data['room_plan'] ?? null))) {
                throw ValidationException::withMessages(['room_plan' => 'This booking has confirmed prices. A separate amendment is needed to change its travellers or rooms.']);
            }
            $lead->update($data);
        });
        session()->flash('success', 'Lead updated.');

        return $this->redirectRoute('admin.leads.show', $this->lead, navigate: true);
    }

    public function uploadFiles(): void
    {
        abort_unless($this->canEditDetails() || $this->canEditServices(), 403);
        $this->validate(['uploads' => ['required', 'array', 'min:1', 'max:10'], 'uploads.*' => ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx,txt', 'max:10240'], 'upload_type' => ['required', 'in:document,passport,visa,ticket,hotel,other']]);
        foreach ($this->uploads as $file) {
            $name = now()->format('Y-m-d_H-i-s').'_'.Str::random(6).'_'.$file->getClientOriginalName();
            $path = $file->storeAs('', $name, 'lead-attachments');
            Attachment::create(['lead_id' => $this->lead->id, 'file_path' => $path, 'original_name' => $file->getClientOriginalName(), 'type' => $this->upload_type, 'uploaded_by' => auth()->id()]);
        }
        $this->reset('uploads');
        $this->lead->load('attachments');
        session()->flash('success', 'Files uploaded.');
    }

    public function render()
    {
        return view('livewire.admin.leads.edit', ['platforms' => Platform::options(), 'priorities' => Priority::options(), 'serviceStatuses' => ServiceStatus::options(), 'tours' => Tour::query()->where(fn ($query) => $query->where('tour_type', '!=', 'custom')->orWhereDoesntHave('leads')->orWhere('id', $this->lead->tour_id))->orderByDesc('departure_date')->get(), 'salesUsers' => User::query()->where('role', 'sales')->orderBy('name')->get(), 'operationUsers' => User::query()->where('role', 'operation')->orderBy('name')->get()])->layout('components.layouts.admin', ['title' => 'Edit lead']);
    }
}
