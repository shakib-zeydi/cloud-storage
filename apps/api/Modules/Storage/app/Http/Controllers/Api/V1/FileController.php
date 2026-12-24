<?php

namespace Modules\Storage\Http\Controllers\Api\V1;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Storage\Http\Requests\File\StoreFileRequest;
use Modules\Storage\Http\Requests\File\UpdateFileRequest;
use Modules\Storage\Http\Resources\FileResource;
use Modules\Storage\Services\FileService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FileController extends ApiController
{
    public function __construct(protected readonly FileService $service)
    {
        //
    }

    /**
     * @throws Throwable
     */
    public function store(StoreFileRequest $request): JsonResponse
    {
        $upload = $request->file('file');
        Validator::make(['name' => $upload->getClientOriginalName()], ['name' => StoreFileRequest::nameRules()])->validate();
        $file = $this->service->upload($request->user(), $upload, $request->validated('folder'));

        return $this->successResponse(new FileResource($file), 'فایل با موفقیت بارگذاری شد.', 201);
    }

    public function show(Request $request, int $file): JsonResponse
    {
        $ownedFile = $request->user()->files()->with('folder')->findOrFail($file);

        return $this->successResponse(new FileResource($ownedFile));
    }

    public function download(Request $request, int $file): StreamedResponse
    {
        return $this->service->download($request->user(), $file);
    }

    /**
     * @throws Throwable
     */
    public function update(UpdateFileRequest $request, int $file): JsonResponse
    {
        $updated = $this->service->update($request->user(), $file, $request->validated());

        return $this->successResponse(new FileResource($updated), 'فایل با موفقیت ویرایش شد.');
    }

    /**
     * @throws Throwable
     */
    public function destroy(Request $request, int $file): JsonResponse
    {
        $this->service->trash($request->user(), $file);

        return $this->successResponse(message: 'فایل به سطل زباله منتقل شد.');
    }

    public function trash(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $pagination = $this->searchAndPaginate(
            query: $request->user()->files()->onlyTrashed()->with('folder')->orderByDesc('deleted_at')->orderByDesc('id')->getQuery(),
            perPage: $validated['per_page'] ?? 15,
            resource: FileResource::class,
        );

        return response()->json(['success' => true, 'message' => '', ...$pagination]);
    }

    /**
     * @throws Throwable
     */
    public function restore(Request $request, int $file): JsonResponse
    {
        $restored = $this->service->restore($request->user(), $file);

        return $this->successResponse(new FileResource($restored), 'فایل بازیابی شد.');
    }

    /**
     * @throws Throwable
     */
    public function forceDestroy(Request $request, int $file): JsonResponse
    {
        $this->service->deletePermanently($request->user(), $file);

        return $this->successResponse(message: 'فایل برای همیشه حذف شد.');
    }
}
