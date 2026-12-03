<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\User;
use App\Support\UserEmailVerification;
use App\Support\UserRoleAssignments;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    private ?Role $selectedRole = null;

    private bool $emailChanged = false;

    #[Exposed]
    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        $user = $this->getRecord()->user()->first();
        if ($user && ($this->data['user']['email'] ?? null) !== $user->email) {
            $this->mountAction('confirmEmailChange', [
                'email' => $this->data['user']['email'] ?? null,
                'originalEmail' => $user->email,
                'userId' => $user->getKey(),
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
                $employee = $this->getRecord()->fresh();
                abort_unless($employee && EmployeeResource::canEdit($employee), 403);
                $user = $employee->user()->first();
                abort_unless($user && app(UserRoleAssignments::class)->canManageUser(Filament::auth()->user(), $user), 403);

                if ($employee->trashed() || $user->trashed() || $user->getKey() !== ($arguments['userId'] ?? null)
                    || $user->email !== ($arguments['originalEmail'] ?? null)
                    || ($this->data['user']['email'] ?? null) !== ($arguments['email'] ?? null)) {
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

                $this->getRecord()->refresh();
                $this->fillForm();
                $this->rememberData();
            });
    }

    protected function beforeSave(): void
    {
        $user = $this->getRecord()->user()->first();
        if (! $user) {
            throw ValidationException::withMessages(['data.user.email' => __(__('Employee has no associated user.'))]);
        }

        $assignments = app(UserRoleAssignments::class);
        $actor = Filament::auth()->user();
        abort_unless($assignments->canManageUser($actor, $user), 403);

        $this->selectedRole = $assignments->allowedRoles($actor) !== []
            ? $assignments->resolve($actor, $this->data['user']['role_id'] ?? null, $user, 'data.user.role_id')
            : null;
        $this->emailChanged = ($this->data['user']['email'] ?? null) !== $user->email;

        if ($this->emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
        }
    }

    protected function afterSave(): void
    {
        $user = $this->getRecord()->user()->firstOrFail();
        if ($this->selectedRole) {
            $user->syncRoles($this->selectedRole);
        }

        if ($this->emailChanged) {
            DB::afterCommit(fn () => app(UserEmailVerification::class)->sendWithNotification($user));
        }
    }

    private function authorizedUser(): User
    {
        $employee = $this->getRecord()->fresh();
        abort_unless($employee && ! $employee->trashed() && EmployeeResource::canEdit($employee), 403);
        $user = $employee->user()->firstOrFail();
        abort_unless(app(UserRoleAssignments::class)->canManageUser(Filament::auth()->user(), $user), 403);

        return $user;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            Action::make('sendVerificationEmail')
                ->label(__('Resend verification email'))
                ->visible(fn (): bool => ! $this->getRecord()->trashed() && ($this->getRecord()->user?->hasVerifiedEmail() === false))
                ->requiresConfirmation()
                ->modalDescription(__('The saved email address will receive the link. Save changes first if the email has changed.'))
                ->action(function (): void {
                    $user = $this->authorizedUser();
                    if ($user->hasVerifiedEmail()) {
                        Notification::make()->title(__('The user does not need email verification'))->warning()->send();

                        return;
                    }

                    app(UserEmailVerification::class)->sendWithNotification($user);
                }),
            Action::make('sendPasswordReset')
                ->label(__('Send password reset link'))
                ->visible(fn (): bool => ! $this->getRecord()->trashed() && $this->getRecord()->user !== null)
                ->requiresConfirmation()
                ->action(function (): void {
                    $user = $this->authorizedUser();
                    if (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
                        Notification::make()
                            ->title(__('The user does not have access to the panel'))
                            ->body(__('Assign a role with panel access before sending the link.'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $status = Password::broker(Filament::getAuthPasswordBroker())
                        ->sendResetLink(['email' => $user->email], function (User $user, string $token): void {
                            $notification = app(ResetPassword::class, ['token' => $token]);
                            $notification->url = Filament::getResetPasswordUrl($token, $user);
                            $user->notifyNow($notification);
                        });

                    if ($status !== Password::RESET_LINK_SENT) {
                        Notification::make()->title(__('There was a problem sending the link'))->body(__($status))->danger()->send();

                        return;
                    }

                    Notification::make()->title(__('A password reset link was sent'))->success()->send();
                }),
        ];
    }
}
