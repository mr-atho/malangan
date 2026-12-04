<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_hero')->default(false)->after('is_bestseller');
            $table->unsignedSmallInteger('hero_order')->default(1)->after('is_hero');
        });

        // Pertahankan isi hero yang tampil sebelum ada pilihan manual.
        $topeng = DB::table('categories')->where('slug', 'topeng-kesenian')->value('id');
        DB::table('products')->where('is_active', true)->where('is_featured', true)
            ->orderByDesc('created_at')->limit(8)->get()
            ->sortBy(fn ($p) => $p->category_id === $topeng ? 0 : 1)
            ->unique('category_id')->take(4)->values()
            ->each(fn ($p, $i) => DB::table('products')->where('id', $p->id)
                ->update(['is_hero' => true, 'hero_order' => $i + 1]));
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_hero', 'hero_order']);
        });
    }
};
