<?php

declare(strict_types=1);

namespace App\Livewire\Notifications;

use App\Core\Support\HouseholdContext;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

final class NotificationCenter extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'unread'], true)) {
            $this->filter = $filter;
            $this->resetPage();
        }
    }

    public function openNotification(string $id): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $notification = $user->notifications()->where('id', $id)->first();
        if ($notification === null) {
            return;
        }

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;
        if (is_string($url) && str_starts_with($url, '/')) {
            $this->redirect($url, navigate: true);
        }
    }

    public function markAsRead(string $id): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $notification = $user->notifications()->where('id', $id)->first();
        $notification?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        $user = Auth::user();
        $user?->unreadNotifications()->update(['read_at' => now()]);
    }

    public function clearRead(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $user->notifications()->whereNotNull('read_at')->delete();
        $this->resetPage();
    }

    public function deleteNotification(string $id): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $user->notifications()->where('id', $id)->delete();
    }

    public function render(): View
    {
        $user = Auth::user();
        $household = app(HouseholdContext::class)->currentOrNull();
        $timezone = $household?->timezone ?: 'Asia/Jakarta';

        if ($user !== null) {
            $query = $user->notifications()->latest();
            if ($this->filter === 'unread') {
                $query->whereNull('read_at');
            }
            $notifications = $query->paginate(20);
            $unreadCount = $user->unreadNotifications()->count();
            $readCount = $user->notifications()->whereNotNull('read_at')->count();
        } else {
            $notifications = new LengthAwarePaginator([], 0, 20);
            $unreadCount = 0;
            $readCount = 0;
        }

        return view('livewire.notifications.notification-center', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'readCount' => $readCount,
            'timezone' => $timezone,
        ])->layout('components.app-layout', ['title' => __('Pusat Notifikasi')]);
    }
}
