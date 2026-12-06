<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Foto yang diunggah lebih dulu (sebelum form disimpan) parkir di tmp-uploads/{admin}/,
 * lalu dipindah ke folder tujuan saat form disimpan. Yang tidak jadi dipakai dibersihkan uploads:prune.
 */
class StagedUpload
{
    public const DIR = 'tmp-uploads';

    public static function store(UploadedFile $file, User $user): string
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');

        return $file->storeAs(self::DIR . '/' . $user->id, Str::random(40) . '.' . $ext, 'public');
    }

    /** Hanya foto milik admin ini yang masih ada; urutan dipertahankan. */
    public static function valid(array $paths, User $user): array
    {
        $pattern = '#^' . self::DIR . '/' . $user->id . '/[A-Za-z0-9]{40}\.(jpe?g|png|webp|gif)$#';

        return collect($paths)
            ->filter(fn ($p) => is_string($p) && preg_match($pattern, $p) && Storage::disk('public')->exists($p))
            ->unique()->values()->all();
    }

    /** Pindahkan ke $dir dan kembalikan path barunya. Path asing ditolak agar tidak ada foto yang diam-diam hilang. */
    public static function claim(array $paths, User $user, string $dir = 'products', string $field = 'uploads'): array
    {
        $paths = array_values(array_filter($paths, 'filled'));
        $valid = self::valid($paths, $user);
        if (count($valid) !== count(array_unique($paths))) {
            throw ValidationException::withMessages([$field => 'Sebagian foto sudah kedaluwarsa atau tidak ditemukan. Unggah ulang foto tersebut.']);
        }

        return array_map(function ($path) use ($dir) {
            $target = $dir . '/' . basename($path);
            Storage::disk('public')->move($path, $target);

            return $target;
        }, $valid);
    }

    /** Hapus foto parkir yang lebih tua dari $hours jam. */
    public static function prune(int $hours = 24): int
    {
        $disk = Storage::disk('public');
        $limit = now()->subHours($hours)->getTimestamp();
        $deleted = 0;
        foreach ($disk->allFiles(self::DIR) as $path) {
            if ($disk->lastModified($path) < $limit) {
                $disk->delete($path);
                $deleted++;
            }
        }

        return $deleted;
    }
}
