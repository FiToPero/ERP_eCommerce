<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Support\CustomerPasswordBroker;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;
use Throwable;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    #[Exposed]
    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        $email = $this->data['email'] ?? null;

        if ($email !== $this->getRecord()->email) {
            $this->mountAction('confirmEmailChange', [
                'email' => $email,
                'originalEmail' => $this->getRecord()->email,
                'shouldRedirect' => $shouldRedirect,
                'shouldSendSavedNotification' => $shouldSendSavedNotification,
            ]);

            return;
        }

        parent::save($shouldRedirect, $shouldSendSavedNotification);
    }

    public function confirmEmailChangeAction(): Action
    {
        return Action::make('confirmEmailChange')
            ->requiresConfirmation()
            ->modalHeading(__('Confirm email change'))
            ->modalDescription(__('The new email will need verification. A verification link will be sent.'))
            ->modalSubmitActionLabel(__('Confirm and save'))
            ->action(function (array $arguments): void {
                $customer = $this->getRecord()->fresh();
                abort_unless($customer && CustomerResource::canEdit($customer), 403);

                if ($customer->trashed() || $customer->email !== ($arguments['originalEmail'] ?? null)
                    || ($this->data['email'] ?? null) !== ($arguments['email'] ?? null)) {
                    Notification::make()
                        ->title(__('The email change could not be confirmed'))
                        ->body(__('The data has changed. Reload the page and try again.'))
                        ->danger()
                        ->send();

                    return;
                }

                parent::save(
                    $arguments['shouldRedirect'] ?? true,
                    $arguments['shouldSendSavedNotification'] ?? true,
                );

                if ($this->getRecord()->wasChanged('email')) {
                    $this->getRecord()->refresh();
                    $this->fillForm();
                    $this->rememberData();
                }
            });
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data);
        $emailChanged = $record->isDirty('email');

        if ($emailChanged) {
            $record->email_verified_at = null;
        }

        $record = parent::handleRecordUpdate($record, $data);

        if ($emailChanged) {
            $record->getConnection()->afterCommit(fn () => $this->sendVerificationEmail($record));
        }

        return $record;
    }

    private function sendVerificationEmail(Customer $customer): void
    {
        try {
            $customer->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title(__('The email verification email could not be sent'))
                ->body(__('Customer has not verified their email. Check the email configuration and try again.'))
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('Email verification sent to :email', ['email' => $customer->email]))
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
            Action::make('sendVerificationEmail')
                ->label(__('Resend verification email'))
                ->visible(fn (): bool => ! $this->getRecord()->trashed() && ! $this->getRecord()->hasVerifiedEmail())
                ->requiresConfirmation()
                ->modalDescription(__('The saved email address will receive the link. Save changes first.'))
                ->action(function (): void {
                    $customer = $this->getRecord()->fresh();
                    abort_unless($customer && CustomerResource::canEdit($customer), 403);

                    if ($customer->trashed() || $customer->hasVerifiedEmail()) {
                        Notification::make()->title(__('The customer does not need email verification'))->warning()->send();

                        return;
                    }

                    $this->sendVerificationEmail($customer);
                }),
            Action::make('sendPasswordReset')
                ->label(__('Send password reset link'))
                ->visible(fn (): bool => ! $this->getRecord()->trashed())
                ->requiresConfirmation()
                ->modalDescription(__('The saved email and website will be used. Save changes before sending the link.'))
                ->action(function (): void {
                    $customer = $this->getRecord()->fresh();
                    abort_unless($customer && CustomerResource::canEdit($customer), 403);
                    abort_if($customer->trashed(), 403);

                    try {
                        $status = app(CustomerPasswordBroker::class)->sendResetLink([
                            'email' => $customer->email,
                            'web' => $customer->web,
                        ]);
                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->title(__('There was a problem sending the link'))
                            ->body(__("The customer's website and email configuration must be checked before sending the link."))
                            ->danger()
                            ->send();

                        return;
                    }

                    if ($status !== Password::RESET_LINK_SENT) {
                        Notification::make()->title(__('There was a problem sending the link'))->body(__($status))->danger()->send();

                        return;
                    }

                    Notification::make()->title(__('A password reset link was sent'))->success()->send();
                }),
        ];
    }
}
