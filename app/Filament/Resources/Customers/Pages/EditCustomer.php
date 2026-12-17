<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerActions;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CustomerActions::markFiltersChanged()
                ->after(fn () => $this->refreshFormData(['last_filter_change_at'])),
            CustomerActions::sendReminderNow(),
            DeleteAction::make(),
        ];
    }
}
