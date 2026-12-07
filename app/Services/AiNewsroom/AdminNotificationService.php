<?php

namespace App\Services\AiNewsroom;

use App\Models\User;
use Filament\Notifications\Notification;

class AdminNotificationService
{
    public function notifyAdmins(string $title, string $body, string $level = 'info'): void
    {
        $admins = User::whereIn('role', ['super_admin', 'chief_editor'])->get();
        if ($admins->isEmpty()) {
            return;
        }

        $notification = Notification::make()
            ->title($title)
            ->body($body);

        match ($level) {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            'danger' => $notification->danger(),
            default => $notification->info(),
        };

        $notification->sendToDatabase($admins);
    }
}
