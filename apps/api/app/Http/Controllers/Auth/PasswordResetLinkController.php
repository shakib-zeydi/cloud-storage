<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PasswordResetLinkController extends ApiController
{
    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(ForgotPasswordRequest $request): JsonResponse
    {
        $request->sendResetPasswordLink();
        return $this->successResponse(message: 'یک لینک بازنشانی رمزعبور به حساب کاربری شما ارسال شد.');
    }
}
