<?php

namespace App\Filament\Resources\SmsMessages\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SmsMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                // Recipient and number sit under the date/customer so phones only need three columns.
                TextColumn::make('created_at')
                    ->label('Ημ/νία')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('customer.name')
                    ->label('Πελάτης')
                    ->description(fn ($record) => ($record->recipient_type === 'admin' ? 'Admin · ' : '').$record->to)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('recipient_type')
                    ->label('Παραλήπτης')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'admin' ? 'Admin' : 'Πελάτης')
                    ->color(fn (string $state) => $state === 'admin' ? 'info' : 'gray')
                    ->visibleFrom('xl'),
                TextColumn::make('body')
                    ->label('Μήνυμα')
                    ->limit(80)
                    ->tooltip(fn ($record) => $record->body)
                    ->wrap()
                    ->visibleFrom('lg'),
                // "log" means the SMS driver was in test mode, so nothing actually left.
                TextColumn::make('status')
                    ->label('Κατάσταση')
                    ->badge()
                    ->formatStateUsing(fn (string $state, $record) => match (true) {
                        $state !== 'sent' => 'Απέτυχε',
                        $record->provider === 'log' => 'Δοκιμή (δεν στάλθηκε)',
                        default => 'Στάλθηκε',
                    })
                    ->color(fn (string $state, $record) => match (true) {
                        $state !== 'sent' => 'danger',
                        $record->provider === 'log' => 'gray',
                        default => 'success',
                    })
                    ->tooltip(fn ($record) => $record->error),
                TextColumn::make('provider')
                    ->label('Πάροχος')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Κατάσταση')
                    ->options(['sent' => 'Στάλθηκε', 'failed' => 'Απέτυχε']),
                SelectFilter::make('recipient_type')
                    ->label('Παραλήπτης')
                    ->options(['customer' => 'Πελάτης', 'admin' => 'Admin']),
            ])
            ->recordActions([
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
