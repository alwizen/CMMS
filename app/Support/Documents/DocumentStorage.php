<?php

namespace App\Support\Documents;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pusat akses penyimpanan dokumen (Cloudflare R2).
 *
 * Dokumen diunggah langsung dari browser ke R2 lewat presigned PUT sehingga
 * file besar tidak melewati batas upload PHP. Kelas ini juga menjadi satu
 * titik untuk validasi object, pembuatan URL presigned, dan penghapusan file.
 */
class DocumentStorage
{
    public static function disk(): string
    {
        return (string) config('documents.disk', 'r2');
    }

    public static function maxBytes(): int
    {
        return max(1, (int) config('documents.max_kb', 102400)) * 1024;
    }

    /**
     * @return array<int, string>
     */
    public static function extensions(): array
    {
        return array_values(array_map(
            fn (string $extension): string => strtolower($extension),
            (array) config('documents.extensions', []),
        ));
    }

    public static function extension(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    public static function isAllowedExtension(string $path): bool
    {
        return in_array(static::extension($path), static::extensions(), true);
    }

    /**
     * Buat object key unik untuk file baru.
     */
    public static function keyFor(string $filename): string
    {
        $prefix = trim((string) config('documents.prefix', 'documents'), '/');
        $extension = static::extension($filename);

        $key = $prefix.'/'.Str::ulid();

        return $extension !== '' ? $key.'.'.$extension : $key;
    }

    /**
     * Cari disk tempat file benar-benar ada: R2 lebih dulu, lalu legacy lokal.
     */
    public static function resolveDisk(string $path): ?string
    {
        foreach (array_unique([static::disk(), 'local', 'public']) as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    return $disk;
                }
            } catch (Throwable) {
                // Disk tidak tersedia/tidak dikonfigurasi; lanjut ke disk berikutnya.
            }
        }

        return null;
    }

    public static function exists(string $path): bool
    {
        return static::resolveDisk($path) !== null;
    }

    public static function size(string $path): ?int
    {
        $disk = static::resolveDisk($path);

        if ($disk === null) {
            return null;
        }

        try {
            return (int) Storage::disk($disk)->size($path);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * URL presigned PUT untuk mengunggah langsung dari browser ke R2.
     *
     * @return array{url: string, headers: array<string, string>}
     */
    public static function presignPut(string $key): array
    {
        $ttl = max(1, (int) config('documents.presign_ttl_minutes', 30));

        $result = Storage::disk(static::disk())->temporaryUploadUrl(
            $key,
            now()->addMinutes($ttl),
        );

        return [
            'url' => (string) $result['url'],
            'headers' => (array) ($result['headers'] ?? []),
        ];
    }

    /**
     * URL presigned GET untuk menyajikan file privat.
     */
    public static function temporaryUrl(string $path): ?string
    {
        $ttl = max(1, (int) config('documents.url_ttl_minutes', 5));

        try {
            return Storage::disk(static::disk())->temporaryUrl($path, now()->addMinutes($ttl));
        } catch (Throwable) {
            return null;
        }
    }

    public static function delete(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $disk = static::resolveDisk($path);

        if ($disk === null) {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (Throwable) {
            // Abaikan kegagalan hapus agar proses utama tetap berjalan.
        }
    }

    /**
     * Validasi object yang akan disimpan. Null berarti valid, selain itu pesan error.
     */
    public static function validationError(?string $path): ?string
    {
        if (blank($path)) {
            return 'File dokumen wajib diunggah.';
        }

        if (! static::isAllowedExtension($path)) {
            return 'Tipe file tidak diizinkan.';
        }

        if (! static::exists($path)) {
            return 'File belum selesai diunggah. Silakan ulangi unggah.';
        }

        $size = static::size($path);

        if ($size === null) {
            return 'Ukuran file tidak dapat dibaca. Silakan ulangi unggah.';
        }

        if ($size > static::maxBytes()) {
            $maxMb = (int) round(static::maxBytes() / 1024 / 1024);

            return "Ukuran file melebihi batas {$maxMb} MB.";
        }

        return null;
    }
}
