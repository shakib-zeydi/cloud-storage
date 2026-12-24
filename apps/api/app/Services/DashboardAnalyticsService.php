<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Collection;
use Modules\Identity\Models\User;

class DashboardAnalyticsService
{
    /**
     * @return array{categories: array<string, array{count: int, size: int}>, trash_size: int, recent_files: Collection}
     */
    public function analyticsFor(User $user): array
    {
        $files = $user->files();
        $categories = array_fill_keys(['images', 'documents', 'videos', 'audio', 'other'], ['count' => 0, 'size' => 0]);

        $groups = (clone $files)->selectRaw('mime_type, COUNT(*) as file_count, COALESCE(SUM(size), 0) as total_size')
            ->groupBy('mime_type')
            ->get();

        foreach ($groups as $group) {
            $mime = strtolower($group->mime_type ?? '');

            $category = match (true) {
                str_starts_with($mime, 'image/') => 'images',
                str_starts_with($mime, 'video/') => 'videos',
                str_starts_with($mime, 'audio/') => 'audio',
                str_starts_with($mime, 'text/'),
                $mime === 'application/pdf',
                $mime === 'application/msword',
                $mime === 'application/rtf',
                str_starts_with($mime, 'application/vnd.openxmlformats-officedocument.'),
                str_starts_with($mime, 'application/vnd.oasis.opendocument.'),
                str_starts_with($mime, 'application/vnd.ms-') => 'documents',
                default => 'other',
            };

            $categories[$category]['count'] += (int) $group->file_count;
            $categories[$category]['size'] += (int) $group->total_size;
        }

        $recentFiles = (clone $files)->select(['id', 'name', 'mime_type', 'extension', 'size', 'created_at'])
            ->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get();

        return [
            'categories' => $categories,
            'trash_size' => (int) $user->files()->onlyTrashed()->sum('size'),
            'recent_files' => $recentFiles,
        ];
    }
}
