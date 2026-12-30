<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Lets the owner of an account that was created by staff choose the first password.
 */
class AccountCreatedNotification extends ResetPassword
{
    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

        return (new MailMessage)
            ->subject('Your BaRG account')
            ->line('An account was created for you. Please choose a password before you sign in for the first time.')
            ->action('Set your password', $url)
            ->line("This link works for $minutes minutes. After that, use \"Forgot password\" on the login page to get a new one.");
    }
}
