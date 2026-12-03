<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Throwable;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function afterCreate(): void
    {
        /** @var Customer $customer */
        $customer = $this->getRecord();

        $customer->getConnection()->afterCommit(function () use ($customer): void {
            try {
                $customer->sendEmailVerificationNotification();
            } catch (Throwable $exception) {
                report($exception);

                Notification::make()
                    ->title(__('Customer created, but the verification email could not be sent'))
                    ->body(__('Check the email configuration and resend the verification email from the store.'))
                    ->danger()
                    ->persistent()
                    ->send();

                return;
            }

            Notification::make()
                ->title(__('Customer created and verification email sent'))
                ->success()
                ->send();
        });
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }
}
