<?php

namespace App\Notifications;

use App\Models\AdvisorSetting;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class BrandedVerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $advisor = AdvisorSetting::current();
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject("Verify Your Email — {$advisor->firm_name}")
            ->view('emails.verify-email', [
                'url' => $url,
                'user' => $notifiable,
                'advisor' => $advisor,
                'logoSrc' => $this->resolveLogoSrc($advisor),
            ]);
    }

    private function resolveLogoSrc(AdvisorSetting $advisor): ?string
    {
        $logoUrl = $advisor->logo_url ?? null;
        if (! $logoUrl) {
            return null;
        }

        // Mailpit / local mail clients માં relative or local URL સપોર્ટ માટે
        if (str_starts_with($logoUrl, 'http://') || str_starts_with($logoUrl, 'https://')) {
            return $logoUrl;
        }

        return url($logoUrl);
    }
}