<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Services\UserProfileService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class UserController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->successResponse(new UserResource($user));
    }

    public function update(UpdateUserRequest $request, UserProfileService $service): JsonResponse
    {
        $service->update($request->user(), $request->safe()->only(['name', 'email', 'password']));
        return $this->successResponse(message: 'اطلاعات کاربری شما با موفقیت ذخیره شد.');
    }
}
