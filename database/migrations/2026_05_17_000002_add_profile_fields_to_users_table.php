<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // SunLync identifier — populated after successful SunLync registration.
            // All future SunLync sync operations must use this value.
            $table->string('sun_lync_user_id', 50)->nullable()->unique()->after('id');

            // Core profile
            $table->string('first_name', 100)->nullable()->after('sun_lync_user_id');
            $table->string('last_name', 100)->nullable()->after('first_name');
            $table->string('phone_number', 30)->nullable()->after('email');
            $table->string('gender', 20)->nullable()->after('phone_number');
            $table->date('date_of_birth')->nullable()->after('gender');

            // Consent flags
            $table->boolean('agreed_terms')->default(false)->after('date_of_birth');
            $table->boolean('agreed_new_client_release')->nullable()->after('agreed_terms');
            $table->boolean('agreed_promo_communications')->nullable()->after('agreed_new_client_release');

            // Location / device
            $table->boolean('location_permission_granted')->nullable()->after('agreed_promo_communications');
            $table->decimal('latitude', 10, 7)->nullable()->after('location_permission_granted');
            $table->decimal('longitude', 11, 7)->nullable()->after('latitude');
            $table->boolean('face_id_enabled')->default(false)->after('longitude');

            // Address
            $table->string('address_line1', 255)->nullable()->after('face_id_enabled');
            $table->string('address_line2', 255)->nullable()->after('address_line1');
            $table->string('landmark', 255)->nullable()->after('address_line2');
            $table->string('zip_code', 20)->nullable()->after('landmark');
            $table->string('city', 100)->nullable()->after('zip_code');
            $table->string('state', 100)->nullable()->after('city');
            $table->string('country', 100)->nullable()->after('state');
            $table->string('country_code', 10)->nullable()->after('country');
            $table->string('place_id', 255)->nullable()->after('country_code');
            $table->text('formatted_address')->nullable()->after('place_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'sun_lync_user_id', 'first_name', 'last_name', 'phone_number',
                'gender', 'date_of_birth',
                'agreed_terms', 'agreed_new_client_release', 'agreed_promo_communications',
                'location_permission_granted', 'latitude', 'longitude', 'face_id_enabled',
                'address_line1', 'address_line2', 'landmark', 'zip_code',
                'city', 'state', 'country', 'country_code', 'place_id', 'formatted_address',
            ]);
        });
    }
};
