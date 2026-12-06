<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Tautan tersimpan (banner, isi Beranda) pindah dari /produk?category=x ke /kategori/x. Alamat lama tetap dialihkan 301. */
    public function up(): void
    {
        $this->rewrite('#/produk\?category=([a-z0-9-]+)(?=$|["\s])#', '/kategori/$1');
    }

    public function down(): void
    {
        $this->rewrite('#/kategori/([a-z0-9-]+)(?=$|["\s])#', '/produk?category=$1');
    }

    private function rewrite(string $pattern, string $replacement): void
    {
        foreach (DB::table('banners')->whereNotNull('link')->get(['id', 'link']) as $row) {
            $new = preg_replace($pattern, $replacement, $row->link);
            if ($new !== $row->link) {
                DB::table('banners')->where('id', $row->id)->update(['link' => $new]);
            }
        }
        foreach (DB::table('settings')->where('key', 'like', 'home\_%')->get(['key', 'value']) as $row) {
            $new = preg_replace($pattern, $replacement, (string) $row->value);
            if ($new !== $row->value) {
                DB::table('settings')->where('key', $row->key)->update(['value' => $new]);
            }
        }
    }
};
