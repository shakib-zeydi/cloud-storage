<?php

namespace Modules\Identity\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends ApiController
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->successResponse(message: 'ایمیل حساب شما قبلاً تایید شده است.');
        }

        $request->user()->sendEmailVerificationNotification();

        return $this->successResponse(message: 'یک لینک تایید ایمیل، به آدرس ایمیل حساب شما ارسال شد.');
    }
}
