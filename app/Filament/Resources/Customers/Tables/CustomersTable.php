<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Resources\Customers\CustomerActions;
use App\Models\Customer;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('next_change_at')
            // Same table on every screen; less important columns hide as the screen narrows
            // (sm 640px, md 768px, lg 1024px, xl 1280px).
            ->columns([
                TextColumn::make('name')
                    ->label('Πελάτης')
                    ->description(fn (Customer $record) => collect([$record->address, $record->filter_model])->filter()->join(' · '))
                    ->searchable(['name', 'address', 'filter_model'])
                    ->sortable()
                    ->weight(FontWeight::Medium)
                    ->wrap(),
                TextColumn::make('phone')
                    ->label('Κινητό')
                    ->url(fn (Customer $record) => 'tel:'.$record->phone)
                    ->searchable()
                    ->visibleFrom('sm'),
                TextColumn::make('last_filter_change_at')
                    ->label('Τελ. αλλαγή')
                    ->date('d/m/Y')
                    ->sortable()
                    ->visibleFrom('xl'),
                TextColumn::make('next_change_at')
                    ->label('Επόμενη αλλαγή')
                    ->date('d/m/Y')
                    ->sortable()
                    ->badge()
                    ->color(fn (Customer $record) => match (true) {
                        $record->next_change_at === null => 'gray',
                        $record->next_change_at->isPast() => 'danger',
                        $record->reminder_due_at->lte(today()) => 'warning',
                        default => 'success',
                    }),
                IconColumn::make('reminder_sent_at')
                    ->label('SMS')
                    ->tooltip(fn (Customer $record) => $record->reminder_sent_at
                        ? 'Στάλθηκε '.$record->reminder_sent_at->format('d/m/Y H:i')
                        : 'Θα σταλεί '.$record->reminder_due_at?->format('d/m/Y'))
                    ->state(fn (Customer $record) => $record->reminder_sent_at !== null)
                    ->boolean()
                    ->falseIcon('heroicon-o-clock')
                    ->falseColor('gray')
                    ->visibleFrom('md'),
            ])
            ->filters([
                Filter::make('due_soon')
                    ->label('Αλλαγή στις επόμενες 30 μέρες')
                    ->query(fn (Builder $query) => $query->whereBetween('next_change_at', [today(), today()->addDays(30)])),
                Filter::make('overdue')
                    ->label('Εκπρόθεσμοι')
                    ->query(fn (Builder $query) => $query->whereDate('next_change_at', '<', today())),
                TernaryFilter::make('sms_enabled')
                    ->label('SMS ενεργό'),
            ])
            ->recordActions([
                ActionGroup::make([
                    CustomerActions::markFiltersChanged(),
                    CustomerActions::sendReminderNow(),
                    EditAction::make(),
                ]),
            ]);
    }
}
