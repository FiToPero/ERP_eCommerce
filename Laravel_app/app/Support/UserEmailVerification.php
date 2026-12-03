<?php

namespace App\Support;

use App\Models\User;
use Filament\Auth\Notifications\VerifyEmail;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class UserEmailVerification
{
    public function send(User $user): void
    {
        $notification = app(VerifyEmail::class);
        $notification->url = URL::temporarySignedRoute(
            'admin-user.verify-email',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        );

        $user->notifyNow($notification);
    }

    public function sendWithNotification(User $user): void
    {
        try {
            $this->send($user);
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
}
