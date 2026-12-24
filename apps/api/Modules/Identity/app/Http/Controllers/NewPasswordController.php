<?php

namespace Modules\Identity\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Modules\Identity\Http\Requests\ResetPasswordRequest;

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
