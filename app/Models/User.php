<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        // SunLync sync — populated after successful SunLync registration
        'sun_lync_user_id',

        // Core identity (name kept for web-UI backward compatibility)
        'name',
        'first_name',
        'last_name',
        'email',
        'phone_number',
        'password',

        // Media
        'profile_image',  // relative path on upload_public disk

        // Profile
        'gender',
        'date_of_birth',

        // Consent
        'agreed_terms',
        'agreed_new_client_release',
        'agreed_promo_communications',

        // Location / device
        'location_permission_granted',
        'latitude',
        'longitude',
        'face_id_enabled',

        // Address
        'address_line1',
        'address_line2',
        'landmark',
        'zip_code',
        'city',
        'state',
        'country',
        'country_code',
        'place_id',
        'formatted_address',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at'           => 'datetime',
        'password'                    => 'hashed',
        'date_of_birth'               => 'date',
        'agreed_terms'                => 'boolean',
        'agreed_new_client_release'   => 'boolean',
        'agreed_promo_communications' => 'boolean',
        'location_permission_granted' => 'boolean',
        'face_id_enabled'             => 'boolean',
        'latitude'                    => 'decimal:7',
        'longitude'                   => 'decimal:7',
    ];

    /**
     * Full public URL of the profile image, or null when none is set.
     * Stored path is resolved via the upload_public disk so that switching
     * disks (e.g. to S3) requires only a config change.
     */
    public function getProfileImageUrlAttribute(): ?string
    {
        if (!$this->profile_image) {
            return null;
        }

        return Storage::disk(config('upload.disk', 'upload_public'))->url($this->profile_image);
    }

    /**
     * Full name for display (web UI backward compatibility).
     */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}") ?: ($this->name ?? '');
    }
}
