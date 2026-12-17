<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Customers\CustomerActions;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingFilterChanges extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Επερχόμενες & εκπρόθεσμες αλλαγές (30 ημέρες)';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Customer::query()->whereDate('next_change_at', '<=', today()->addDays(30)))
            ->defaultSort('next_change_at')
            ->recordUrl(fn (Customer $record) => CustomerResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('Πελάτης')
                    ->description(fn (Customer $record) => $record->address)
                    ->wrap(),
                TextColumn::make('phone')
                    ->label('Κινητό')
                    ->visibleFrom('sm'),
                TextColumn::make('next_change_at')
                    ->label('Αλλαγή')
                    ->date('d/m/Y')
                    ->badge()
                    ->color(fn (Customer $record) => $record->next_change_at->isPast() ? 'danger' : 'warning'),
                TextColumn::make('reminder_sent_at')
                    ->label('SMS στάλθηκε')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Όχι ακόμα')
                    ->visibleFrom('xl'),
            ])
            ->recordActions([
                CustomerActions::markFiltersChanged()
                    ->iconButton()
                    ->tooltip('Αλλάχτηκαν φίλτρα'),
            ])
            ->emptyStateHeading('Καμία αλλαγή φίλτρων τις επόμενες 30 μέρες');
    }
}
