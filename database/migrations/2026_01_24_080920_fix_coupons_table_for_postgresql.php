<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            // Make fields nullable that should be optional
            $table->decimal('min_amount', 10, 2)->nullable()->change();
            $table->integer('per_user_limit')->nullable()->change();
            
            // Update status enum to match our form values
            $table->dropColumn('status');
        });
        
        Schema::table('coupons', function (Blueprint $table) {
            $table->enum('status', ['active', 'inactive', 'expired'])->default('active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->decimal('min_amount', 10, 2)->default(0)->change();
            $table->integer('per_user_limit')->default(1)->change();
            
            $table->dropColumn('status');
        });
        
        Schema::table('coupons', function (Blueprint $table) {
            $table->enum('status', ['Active', 'Inactive', 'Expired'])->default('Active');
        });
    }
};