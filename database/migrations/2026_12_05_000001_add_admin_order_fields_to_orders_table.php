<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pesanan yang dibuat admin: diskon tercatat terpisah, email pembeli tanpa akun, dan admin pembuatnya. */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount', 12, 2)->default(0)->after('shipping_cost');
            $table->string('discount_note')->nullable()->after('discount');
            $table->string('customer_email')->nullable()->after('user_id');
            $table->foreignId('created_by')->nullable()->after('customer_email')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['discount', 'discount_note', 'customer_email']);
        });
    }
};
