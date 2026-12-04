<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PruneUnverifiedUsers extends Command
{
    protected $signature = 'users:prune-unverified {--days= : Umur minimal akun dalam hari} {--dry-run : Hanya hitung, tidak menghapus}';

    protected $description = 'Hapus akun pelanggan yang belum terverifikasi dan tidak punya pesanan atau ulasan';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('registration.prune_after_days'));
        if ($days < 1) {
            $this->error('Jumlah hari minimal 1.');

            return self::FAILURE;
        }

        $query = User::deletableInBulk()->whereNull('email_verified_at')->where('created_at', '<', now()->subDays($days));

        if ($this->option('dry-run')) {
            $this->info($query->count() . ' akun akan dihapus.');

            return self::SUCCESS;
        }

        $this->info(User::bulkDelete($query) . ' akun dihapus.');

        return self::SUCCESS;
    }
}
