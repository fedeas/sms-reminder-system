<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Λογαριασμός admin')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('name')
                            ->label('Όνομα')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email σύνδεσης')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),
                        // Hashed by the User model's "hashed" cast; left empty on edit = keep the current password.
                        TextInput::make('password')
                            ->label('Κωδικός')
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->confirmed()
                            ->helperText(fn (string $operation) => $operation === 'edit' ? 'Άφησέ το κενό για να μείνει ο ίδιος κωδικός.' : 'Τουλάχιστον 8 χαρακτήρες.'),
                        TextInput::make('password_confirmation')
                            ->label('Επιβεβαίωση κωδικού')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(false),
                    ]),
            ]);
    }
}
