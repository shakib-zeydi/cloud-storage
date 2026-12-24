<?php

namespace Modules\Identity\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Http\Requests\ForgotPasswordRequest;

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
