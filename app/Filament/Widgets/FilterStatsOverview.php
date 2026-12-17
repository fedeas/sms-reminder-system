<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\SmsMessage;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FilterStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Πελάτες', Customer::count()),
            Stat::make('Αλλαγή τις επόμενες 30 μέρες', Customer::whereBetween('next_change_at', [today(), today()->addDays(30)])->count())
                ->color('warning'),
            Stat::make('Εκπρόθεσμοι', Customer::whereDate('next_change_at', '<', today())->count())
                ->color('danger'),
            Stat::make('SMS αυτό τον μήνα', SmsMessage::where('status', 'sent')->where('created_at', '>=', now()->startOfMonth())->count())
                ->description(($failed = SmsMessage::where('status', 'failed')->where('created_at', '>=', now()->startOfMonth())->count()).' αποτυχημένα')
                ->color($failed ? 'danger' : 'success'),
        ];
    }
}
