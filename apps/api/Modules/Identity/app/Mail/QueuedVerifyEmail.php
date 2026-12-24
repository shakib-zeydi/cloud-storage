<?php

namespace Modules\Identity\Mail;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('تأیید ایمیل | فایل کلاد')
            ->view('identity::emails.auth', [
                'title' => 'ایمیلت را تأیید کن',
                'intro' => 'برای تکمیل ثبت‌نام و دسترسی به فضای ابری خود، روی دکمه زیر بزن.',
                'actionText' => 'تأیید ایمیل',
                'actionUrl' => $url,
                'notice' => 'اگر حسابی در فایل کلاد نساخته‌ای، نیازی به انجام کاری نیست.',
            ]);
    }
}
