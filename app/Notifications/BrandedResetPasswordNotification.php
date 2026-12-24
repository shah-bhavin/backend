<?php

namespace App\Notifications;

use App\Models\AdvisorSetting;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class BrandedResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $advisor = AdvisorSetting::current();
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
        
        $logoUrl = $advisor->logo_url ?? null;
        $logoSrc = $logoUrl
            ? ((str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, 'https://')) ? $logoUrl : url($logoUrl))
            : null;

        return (new MailMessage)
            ->subject("Reset Your Password — {$advisor->firm_name}")
            ->view('emails.reset-password', [
                'url' => $url,
                'user' => $notifiable,
                'advisor' => $advisor,
                'logoSrc' => $logoSrc,
                'expireMinutes' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60),
            ]);
    }
}
