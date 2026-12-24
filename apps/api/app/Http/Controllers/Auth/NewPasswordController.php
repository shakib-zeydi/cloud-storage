<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\ApiController;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;

class NewPasswordController extends ApiController
{
    /**
     * Handle an incoming new password request.
     */
    public function store(ResetPasswordRequest $request): JsonResponse
    {
        $request->resetUserPassword();
        return $this->successResponse(message: 'رمزعبور شما با موفقیت ذخیره شد.');
    }
}
