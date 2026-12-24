<?php

namespace Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,

            'quota_bytes' => $this->quota_bytes,
            'quota_bytes_used' => $this->quota_bytes_used,
            'quota_gb' => $this->quota_bytes === null ? null : number_format($this->quota_bytes / 1024 ** 3, 2, '.', ''),
            'quota_used_gb' => number_format($this->quota_bytes_used / 1024 ** 3, 2, '.', ''),
            'quota_percentage' => $this->quota_bytes > 0
                ? min(100, max(0, $this->quota_bytes_used / $this->quota_bytes * 100))
                : null,

            'email_verified_at' => $this->email_verified_at ? jdate($this->email_verified_at)->format('Y-m-d H:i:s') : null,

            'deleted_at' => $this->deleted_at ? jdate($this->deleted_at)->format('Y-m-d H:i:s') : null,
            'created_at' => $this->created_at ? jdate($this->created_at)->format('Y-m-d H:i:s') : null,
            'updated_at' => $this->updated_at ? jdate($this->updated_at)->format('Y-m-d H:i:s') : null,
        ];
    }
}
