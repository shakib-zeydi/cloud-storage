<?php

namespace Modules\Identity\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Http\Requests\RegisterRequest;
use Modules\Identity\Models\User;

class RegisteredUserController extends ApiController
{
    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        event(new Registered($user));

        Auth::login($user);

        return $this->successResponse(message: 'ثبت‌نام با موفقیت انجام شد.', code: 201);
    }
}
