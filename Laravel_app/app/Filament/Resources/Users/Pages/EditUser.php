<?php

// Edita usuarios y perfiles de forma atómica y administra sus enlaces de acceso.

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Employee;
use App\Models\User;
use App\Support\UserEmailVerification;
use App\Support\UserRoleAssignments;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    /** Solicita confirmación antes de guardar un cambio de correo. */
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

    /** Confirma el cambio si el usuario y los datos siguen siendo válidos. */
    public function confirmEmailChangeAction(): Action
    {
        return Action::make('confirmEmailChange')
            ->requiresConfirmation()
            ->modalHeading(__('Confirm email change'))
            ->modalDescription(__('The new email will need verification. A verification link will be sent.'))
            ->modalSubmitActionLabel(__('Confirm and save'))
            ->action(function (array $arguments): void {
                $user = $this->getRecord()->fresh();
                abort_unless($user && UserResource::canEdit($user), 403);
                abort_unless(app(UserRoleAssignments::class)->canManageUser(Filament::auth()->user(), $user), 403);

                if ($user->trashed() || $user->email !== ($arguments['originalEmail'] ?? null)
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

    /** Carga el rol actual en el formulario. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role_id'] = $this->getRecord()->roles()->value('roles.id');

        return $data;
    }

    /** Actualiza usuario y rol, y programa la verificación si cambia el correo. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $actor = Filament::auth()->user();
            $assignments = app(UserRoleAssignments::class);
            abort_unless($assignments->canManageUser($actor, $record), 403);

            $role = array_key_exists('role_id', $data)
                ? $assignments->resolve($actor, $data['role_id'], $record)
                : null;
            unset($data['role_id']);

            $employeeData = $this->data['employee'] ?? $data['employee'] ?? null;
            unset($data['employee']);

            if ($employeeData !== null) {
                if ($record->employee) {
                    $record->employee->update($employeeData);
                } else {
                    $employee = Employee::create($employeeData);
                    $data['employee_id'] = $employee->id;
                }
            }

            $record->fill($data);
            $emailChanged = $record->isDirty('email');
            if ($emailChanged) {
                $record->email_verified_at = null;
            }

            $record = parent::handleRecordUpdate($record, $data);
            if ($role) {
                $record->syncRoles($role);
            }

            if ($emailChanged) {
                DB::afterCommit(fn () => $this->sendVerificationEmail($record));
            }

            return $record;
        });
    }

    /** Envía la verificación e informa explícitamente si falla. */
    private function sendVerificationEmail(User $user): void
    {
        try {
            app(UserEmailVerification::class)->send($user);
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title(__('The email verification email could not be sent'))
                ->body(__('Email is not verified. Check the email configuration and try again.'))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('Email verification sent to :email', ['email' => $user->email]))
            ->success()
            ->send();
    }

    /** Define las acciones de eliminación, restauración y envío de enlaces. */
    protected function getHeaderActions(): array
    {
        $forceDeleteEmployeeId = null;

        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make()
                ->before(function (User $record) use (&$forceDeleteEmployeeId): void {
                    $forceDeleteEmployeeId = $record->employee?->id;
                })
                ->after(function () use (&$forceDeleteEmployeeId): void {
                    if ($forceDeleteEmployeeId) {
                        Employee::withTrashed()->find($forceDeleteEmployeeId)?->forceDelete();
                    }
                }),
            RestoreAction::make(),
            Action::make('sendVerificationEmail')
                ->label(__('Resend verification email'))
                ->visible(fn (): bool => ! $this->getRecord()->trashed() && ! $this->getRecord()->hasVerifiedEmail())
                ->requiresConfirmation()
                ->modalDescription(__('The saved email address will receive the link. Save changes first if the email has changed.'))
                ->action(function (): void {
                    $user = $this->getRecord()->fresh();
                    abort_unless($user && UserResource::canEdit($user), 403);
                    abort_unless(app(UserRoleAssignments::class)->canManageUser(Filament::auth()->user(), $user), 403);

                    if ($user->trashed() || $user->hasVerifiedEmail()) {
                        Notification::make()
                            ->title(__('The user does not need email verification'))
                            ->warning()
                            ->send();

                        return;
                    }

                    $this->sendVerificationEmail($user);
                }),
            Action::make('sendPasswordReset')
                ->label(__('Send password reset link'))
                ->requiresConfirmation()
                ->action(function (): void {
                    if (! $this->getRecord()->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
                        Notification::make()
                            ->title(__('The user does not have access to the panel'))
                            ->body(__('Assign a role with panel access before sending the link.'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $status = Password::broker(Filament::getAuthPasswordBroker())
                        ->sendResetLink(
                            ['email' => $this->getRecord()->email],
                            function (User $user, string $token): void {
                                $notification = app(ResetPassword::class, ['token' => $token]);
                                $notification->url = Filament::getResetPasswordUrl($token, $user);

                                $user->notifyNow($notification);
                            },
                        );

                    if ($status !== Password::RESET_LINK_SENT) {
                        Notification::make()
                            ->title(__('There was a problem sending the link'))
                            ->body(__($status))
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('A password reset link was sent'))
                        ->success()
                        ->send();
                }),
        ];
    }
}
