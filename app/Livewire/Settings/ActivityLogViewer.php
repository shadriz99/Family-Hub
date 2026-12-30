<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Core\Models\Activity;
use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

final class ActivityLogViewer extends Component
{
    use WithPagination;

    public string $search = '';

    public string $logNameFilter = '';

    public string $actorFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLogNameFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActorFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $timezone = $household?->timezone ?: 'Asia/Jakarta';

        if ($household === null) {
            $activities = new LengthAwarePaginator([], 0, 25);
            $members = collect();
        } else {
            $members = $household->members()->with('user')->get();

            $query = Activity::query()
                ->where(function ($query) use ($household): void {
                    $query->where(function ($sub) use ($household): void {
                        $sub->where('subject_type', (new Household())->getMorphClass())
                            ->where('subject_id', $household->getKey());
                    })->orWhere('properties->household_id', $household->getKey());
                })
                ->with('causer')
                ->latest('id');

            if ($this->logNameFilter !== '') {
                $query->where('log_name', $this->logNameFilter);
            }

            if ($this->actorFilter === 'system') {
                $query->whereNull('causer_id');
            } elseif ($this->actorFilter !== '') {
                $query->where('causer_id', $this->actorFilter);
            }

            if (trim($this->search) !== '') {
                $term = '%' . trim($this->search) . '%';
                $query->where('description', 'like', $term);
            }

            $activities = $query->paginate(25);
        }

        return view('livewire.settings.activity-log-viewer', [
            'activities' => $activities,
            'members' => $members,
            'timezone' => $timezone,
        ])->layout('components.app-layout', ['title' => __('Log Aktivitas')]);
    }
}
