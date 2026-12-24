<?php

namespace Modules\Identity\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Modules\Identity\Http\Requests\UpdateUserRequest;
use Modules\Identity\Http\Resources\UserResource;
use Modules\Identity\Services\UserProfileService;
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
