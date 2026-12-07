<?php

namespace App\Policies;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Tour;
use App\Models\User;

class TourPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->viewFinancials($user) || $user->isOperation();
    }

    public function view(User $user, Tour $tour): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        if (! $user->isSales()) {
            return false;
        }

        return $tour->leads()->where(function ($visible) use ($user) {
            $visible->where('created_by', $user->id)
                ->orWhere(function ($travel) use ($user) {
                    $travel->where('is_other_lead', false);
                    if (! $user->isManager()) {
                        $travel->where(fn ($assigned) => $assigned->where('assigned_to', $user->id)
                            ->orWhere(fn ($new) => $new->whereNull('assigned_to')->where('status', LeadStatus::NEW->value)));
                    }
                });
        })->exists();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isAccount();
    }

    public function viewFinancials(User $user): bool
    {
        return $user->isAdmin() || $user->isAccount();
    }

    public function planForLead(User $user, Lead $lead): bool
    {
        return ! $lead->is_other_lead && ($user->isAdmin()
            || ($user->isOperation() && $lead->assigned_operator === $user->id));
    }

    public function update(User $user, Tour $tour): bool
    {
        return $this->create($user)
            || $this->ownsLeadDraft($user, $tour)
            || ($user->isSales() && $tour->leads()->forSalesTourEditing($user)->exists());
    }

    public function downloadPack(User $user, Tour $tour): bool
    {
        return $this->view($user, $tour);
    }

    private function ownsLeadDraft(User $user, Tour $tour): bool
    {
        return $user->isOperation() && $tour->tour_type === 'custom'
            && $tour->status === \App\Enums\TourStatus::Draft
            && $tour->leads()->where('assigned_operator', $user->id)->exists();
    }
}
