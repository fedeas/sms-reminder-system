<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Όνομα')
                    ->description(fn (User $record) => $record->is(auth()->user()) ? 'Εσύ' : null)
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Δημιουργία')
                    ->date('d/m/Y')
                    ->visibleFrom('md'),
            ])
            ->recordActions([
                EditAction::make(),
                // Nobody can delete their own account, so there is always at least one admin left.
                DeleteAction::make()
                    ->hidden(fn (User $record) => $record->is(auth()->user())),
            ]);
    }
}
