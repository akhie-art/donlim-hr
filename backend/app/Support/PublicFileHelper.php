<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

class PublicFileHelper
{
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public static function normalizePath(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return null;
        }

        return $normalized;
    }

    public static function exists(?string $path): bool
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return false;
        }

        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($normalized)) {
                return false;
            }

            if (config('filesystems.disks.public.driver') === 'local' && is_dir($disk->path($normalized))) {
                return false;
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function url(?string $path): ?string
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return null;
        }

        try {
            return Storage::disk('public')->url($normalized);
        } catch (Throwable) {
            return null;
        }
    }

    public static function isImage(?string $path): bool
    {
        $normalized = self::normalizePath($path);
        if ($normalized === null) {
            return false;
        }

        $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));

        return in_array($ext, self::IMAGE_EXTENSIONS, true);
    }

    /**
     * @return array<string, mixed>
     */
    public static function previewPayload(string $label, ?string $path, ?string $key = null): array
    {
        $normalized = self::normalizePath($path);

        $payload = [
            'label' => $label,
            'path' => $normalized,
            'url' => self::url($normalized),
            'is_image' => self::isImage($normalized),
            'exists' => self::exists($normalized),
        ];

        if ($key !== null) {
            $payload['key'] = $key;
        }

        return $payload;
    }

    public static function badgeHtml(string $label, ?string $path): string
    {
        $payload = self::previewPayload($label, $path);
        $exists = (bool) ($payload['exists'] ?? false);
        $classes = $exists ? 'doc-badge-btn' : 'doc-badge-btn doc-badge-missing';
        $title = $exists
            ? e(__('Pratinjau :label', ['label' => $label]))
            : e(__('File :label tidak ditemukan di server. Perlu unggah ulang atau aktifkan storage persisten.', ['label' => $label]));
        $payloadJson = e(json_encode($payload));
        $safeLabel = e($label);
        $suffix = $exists ? '' : ' <span aria-hidden="true">!</span>';

        return '<button type="button" class="' . $classes . '" title="' . $title . '" onclick="event.preventDefault();event.stopPropagation();window.openDocPreviewModal?.(' . $payloadJson . ')">'
            . '<span>' . $safeLabel . $suffix . '</span></button>';
    }
}
