<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Employee;
use App\Models\User;
use App\Support\UserEmailVerification;
use App\Support\UserRoleAssignments;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    /** Crea el usuario y asigna un rol permitido al actor. */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $role = app(UserRoleAssignments::class)->resolve(Filament::auth()->user(), $data['role_id'] ?? null);
            unset($data['role_id']);

            $employeeData = $this->data['employee'] ?? $data['employee'] ?? null;
            unset($data['employee']);

            if ($employeeData !== null) {
                $employee = Employee::create($employeeData);
                $data['employee_id'] = $employee->id;
            }

            $user = new User;
            $user->forceFill($data);
            $user->save();
            $user->syncRoles($role);

            return $user;
        });
    }

    /** Programa la verificación solo cuando la creación se confirma. */
    protected function afterCreate(): void
    {
        $user = $this->record;

        if ($user->hasVerifiedEmail()) {
            return;
        }

        DB::afterCommit(function () use ($user): void {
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
        });
    }
}
