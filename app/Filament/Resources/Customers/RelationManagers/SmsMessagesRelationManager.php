<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\SmsMessages\Tables\SmsMessagesTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class SmsMessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'smsMessages';

    protected static ?string $title = 'Ιστορικό SMS';

    public function table(Table $table): Table
    {
        return SmsMessagesTable::configure($table)
            ->recordTitleAttribute('to');
    }
}
