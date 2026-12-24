<?php

namespace Modules\Identity\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Identity\Http\Requests\LoginRequest;
use Symfony\Component\HttpFoundation\JsonResponse;

class AuthenticatedSessionController extends ApiController
{
    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return $this->successResponse(message: 'ورود با موفقیت انجام شد.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->successResponse(message: 'خروج با موفقیت انجام شد.');
    }
}
