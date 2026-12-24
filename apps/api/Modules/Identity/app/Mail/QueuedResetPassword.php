<?php

namespace Modules\Identity\Mail;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('بازنشانی رمز عبور | فایل کلاد')
            ->view('identity::emails.auth', [
                'title' => 'بازنشانی رمز عبور',
                'intro' => 'درخواستی برای بازنشانی رمز عبور حساب شما دریافت کرده‌ایم. برای انتخاب رمز جدید، روی دکمه زیر بزن.',
                'actionText' => 'بازنشانی رمز عبور',
                'actionUrl' => $url,
                'expiry' => 'این لینک تا '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' دقیقه معتبر است.',
                'notice' => 'اگر این درخواست را ثبت نکرده‌ای، نیازی به انجام کاری نیست.',
            ]);
    }
}
