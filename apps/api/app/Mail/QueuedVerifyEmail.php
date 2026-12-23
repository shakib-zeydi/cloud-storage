<?php

namespace App\Mail;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('تأیید ایمیل | فضای ابری')
            ->view('emails.auth', [
                'title' => 'ایمیلت را تأیید کن',
                'intro' => 'برای تکمیل ثبت‌نام و دسترسی به فضای ابری خود، روی دکمه زیر بزن.',
                'actionText' => 'تأیید ایمیل',
                'actionUrl' => $url,
                'notice' => 'اگر حسابی در فضای ابری نساخته‌ای، نیازی به انجام کاری نیست.',
            ]);
    }
}
