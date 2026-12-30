<?php

declare(strict_types=1);

namespace App\Modules\Asset\Livewire\Documents;

use App\Core\Support\HouseholdContext;
use App\Modules\Asset\Enums\DocumentStatus;
use App\Modules\Asset\Enums\DocumentType;
use App\Modules\Asset\Models\AssetDocument;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
final class Index extends Component
{
    #[Url]
    public string $status = 'active'; // active, superseded, all

    #[Url]
    public bool $expiringOnly = false;

    #[Url]
    public string $type = '';

    public function render(): View
    {
        $household = app(HouseholdContext::class)->currentOrNull();
        $today = CarbonImmutable::parse(
            CarbonImmutable::now($household?->timezone ?: 'Asia/Jakarta')->toDateString()
        )->startOfDay();
        $in60Days = $today->addDays(60);

        $activeCount = AssetDocument::query()
            ->where('household_id', $household?->id)
            ->where('status', DocumentStatus::Active)
            ->count();

        $supersededCount = AssetDocument::query()
            ->where('household_id', $household?->id)
            ->where('status', DocumentStatus::Superseded)
            ->count();

        $query = AssetDocument::query()
            ->with('asset.location')
            ->where('household_id', $household?->id);

        if ($this->status === 'superseded') {
            $query->where('status', DocumentStatus::Superseded);
        } elseif ($this->status === 'active') {
            $query->where('status', DocumentStatus::Active);
        }

        if ($this->expiringOnly && $this->status !== 'superseded') {
            $query->where('status', DocumentStatus::Active)
                ->whereNotNull('expires_on')
                ->whereBetween('expires_on', [$today->toDateString(), $in60Days->toDateString()]);
        }

        if ($this->type !== '' && DocumentType::tryFrom($this->type) !== null) {
            $query->where('type', $this->type);
        }

        $documents = $this->status === 'superseded'
            ? $query->orderByDesc('expires_on')->get()
            : $query->orderBy('expires_on')->get();

        return view('modules.asset.documents.index', [
            'documents' => $documents,
            'totalCount' => $documents->count(),
            'activeCount' => $activeCount,
            'supersededCount' => $supersededCount,
        ])->layout('layouts.app', ['title' => 'Dokumen Aset']);
    }
}
