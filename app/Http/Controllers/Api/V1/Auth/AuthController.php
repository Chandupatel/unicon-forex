<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\UpdateProfileRequest;
use App\Models\User;
use App\Services\FileUpload\FileUploadConstants;
use App\Services\FileUpload\FileUploadService;
use App\Services\SunLync\SunLyncUserService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * V1 API authentication controller.
 *
 * Endpoints:
 *   POST  /api/v1/auth/register         — signup (JSON)
 *   POST  /api/v1/auth/login            — login (JSON)
 *   GET   /api/v1/auth/profile          — get authenticated user profile
 *   POST  /api/v1/auth/update-profile   — update profile (multipart/form-data)
 *   POST  /api/v1/auth/change-password  — change password (JSON)
 *   POST  /api/v1/auth/logout           — revoke current token
 *
 * Registration flow (transactional):
 *   1. Validate  2. Begin TX  3. Create local user
 *   4. Register in SunLync (mandatory) → rollback + 502 on failure
 *   5. Store sun_lync_user_id  6. Commit  7. Issue Bearer token
 */
class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SunLyncUserService $sunlyncUsers,
        private readonly FileUploadService  $fileUpload,
    ) {}

    // =========================================================================
    // POST /api/v1/auth/register  (also aliased as /signup)
    // =========================================================================

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        DB::beginTransaction();

        try {
            $user = User::create([
                'name'                        => "{$validated['first_name']} {$validated['last_name']}",
                'first_name'                  => $validated['first_name'],
                'last_name'                   => $validated['last_name'],
                'email'                       => $validated['email'],
                'phone_number'                => $validated['phone_number'],
                'password'                    => Hash::make($validated['password']),
                'gender'                      => $validated['gender'] ?? null,
                'date_of_birth'               => $validated['date_of_birth'] ?? null,
                'agreed_terms'                => $validated['agreed_terms'],
                'agreed_new_client_release'   => $validated['agreed_new_client_release'] ?? null,
                'agreed_promo_communications' => $validated['agreed_promo_communications'] ?? null,
                'location_permission_granted' => $validated['location_permission_granted'] ?? null,
                'latitude'                    => $validated['latitude'] ?? null,
                'longitude'                   => $validated['longitude'] ?? null,
                'face_id_enabled'             => $validated['face_id_enabled'] ?? false,
                'address_line1'               => $validated['address_line1'] ?? null,
                'address_line2'               => $validated['address_line2'] ?? null,
                'landmark'                    => $validated['landmark'] ?? null,
                'zip_code'                    => $validated['zip_code'] ?? null,
                'city'                        => $validated['city'] ?? null,
                'state'                       => $validated['state'] ?? null,
                'country'                     => $validated['country'] ?? null,
                'country_code'                => $validated['country_code'] ?? null,
                'place_id'                    => $validated['place_id'] ?? null,
                'formatted_address'           => $validated['formatted_address'] ?? null,
            ]);

            // SunLync registration is mandatory — rollback on failure
            $sunlyncResponse = $this->sunlyncUsers->register($validated);

            if ($sunlyncResponse->failed()) {
                DB::rollBack();
                Log::error('SunLync registration failed — rolling back local user', [
                    'email'  => $validated['email'],
                    'status' => $sunlyncResponse->statusCode,
                    'error'  => $sunlyncResponse->error,
                    'body'   => $sunlyncResponse->data,
                ]);

                return $this->errorResponse(
                    'Registration could not be completed. Please try again later.',
                    null,
                    502
                );
            }

            $sunLyncUserId = $this->sunlyncUsers->extractSunLyncUserId($sunlyncResponse->data);
            $user->update(['sun_lync_user_id' => $sunLyncUserId]);

            DB::commit();

            $token = $user->createToken('api-token')->plainTextToken;

            return $this->successResponse([
                'user'       => $this->userPayload($user),
                'token'      => $token,
                'token_type' => 'Bearer',
            ], 'Registration successful', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Unexpected error during registration', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return $this->errorResponse('An unexpected error occurred. Please try again.', null, 500);
        }
    }

    // =========================================================================
    // POST /api/v1/auth/login
    // =========================================================================

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->unauthorizedResponse('Invalid email or password');
        }

        $user->tokens()->delete();
        $token = $user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'user'       => $this->userPayload($user),
            'token'      => $token,
            'token_type' => 'Bearer',
        ], 'Login successful');
    }

    // =========================================================================
    // GET /api/v1/auth/profile  (auth:sanctum)
    // =========================================================================

    public function profile(Request $request): JsonResponse
    {
        return $this->successResponse($this->userPayload($request->user()));
    }

    // =========================================================================
    // POST /api/v1/auth/update-profile  (auth:sanctum, multipart/form-data)
    // =========================================================================

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user      = $request->user();
        $validated = $request->validated();
        $updates   = [];

        // Handle profile image upload
        if ($request->hasFile('profile_image')) {
            $result = $this->fileUpload->upload(
                $request->file('profile_image'),
                FileUploadConstants::MODULE_PROFILES,
                FileUploadConstants::TYPE_IMAGE
            );

            if ($result->failed()) {
                return $this->errorResponse($result->errorMessage, null, 422);
            }

            // Delete old image if one exists
            if ($user->profile_image) {
                $this->fileUpload->delete($user->profile_image);
            }

            $updates['profile_image'] = $result->path;
        }

        // Collect scalar field updates
        $scalarFields = [
            'first_name', 'last_name', 'phone_number', 'gender', 'date_of_birth',
            'location_permission_granted', 'latitude', 'longitude', 'face_id_enabled',
            'address_line1', 'address_line2', 'landmark', 'zip_code',
            'city', 'state', 'country', 'country_code', 'place_id', 'formatted_address',
        ];

        foreach ($scalarFields as $field) {
            if (array_key_exists($field, $validated)) {
                $updates[$field] = $validated[$field];
            }
        }

        // Keep the `name` field in sync for web-UI compatibility
        $firstName = $updates['first_name'] ?? $user->first_name;
        $lastName  = $updates['last_name']  ?? $user->last_name;
        $updates['name'] = trim("{$firstName} {$lastName}");

        if (!empty($updates)) {
            $user->update($updates);
        }

        // Sync changed demographics to SunLync (non-blocking)
        if ($user->sun_lync_user_id) {
            $this->syncProfileToSunLync($user->sun_lync_user_id, $validated);
        }

        $user->refresh();

        return $this->successResponse($this->userPayload($user), 'Profile updated successfully');
    }

    // =========================================================================
    // POST /api/v1/auth/change-password  (auth:sanctum)
    // =========================================================================

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!Hash::check($request->old_password, $user->password)) {
            return $this->errorResponse('The current password you entered is incorrect.', null, 422);
        }

        // Update password and revoke all tokens to force re-login on other devices
        $user->update(['password' => Hash::make($request->new_password)]);
        $user->tokens()->delete();

        // Issue a fresh token so the current device stays authenticated
        $token = $user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'token'      => $token,
            'token_type' => 'Bearer',
        ], 'Password changed successfully');
    }

    // =========================================================================
    // POST /api/v1/auth/logout  (auth:sanctum)
    // =========================================================================

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logged out successfully');
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    private function userPayload(User $user): array
    {
        return [
            'id'                          => $user->id,
            'sun_lync_user_id'            => $user->sun_lync_user_id,
            'first_name'                  => $user->first_name,
            'last_name'                   => $user->last_name,
            'email'                       => $user->email,
            'phone_number'                => $user->phone_number,
            'gender'                      => $user->gender,
            'date_of_birth'               => $user->date_of_birth?->toDateString(),
            'profile_image'               => $user->profile_image_url,
            'agreed_terms'                => $user->agreed_terms,
            'agreed_new_client_release'   => $user->agreed_new_client_release,
            'agreed_promo_communications' => $user->agreed_promo_communications,
            'location_permission_granted' => $user->location_permission_granted,
            'latitude'                    => $user->latitude,
            'longitude'                   => $user->longitude,
            'face_id_enabled'             => $user->face_id_enabled,
            'address_line1'               => $user->address_line1,
            'address_line2'               => $user->address_line2,
            'landmark'                    => $user->landmark,
            'zip_code'                    => $user->zip_code,
            'city'                        => $user->city,
            'state'                       => $user->state,
            'country'                     => $user->country,
            'country_code'                => $user->country_code,
            'place_id'                    => $user->place_id,
            'formatted_address'           => $user->formatted_address,
            'created_at'                  => $user->created_at?->toISOString(),
            'updated_at'                  => $user->updated_at?->toISOString(),
        ];
    }

    private function syncProfileToSunLync(string $clientNumber, array $data): void
    {
        try {
            $response = $this->sunlyncUsers->updateClient($clientNumber, $data);

            if ($response->failed()) {
                Log::warning('SunLync profile sync failed (non-blocking)', [
                    'client_number' => $clientNumber,
                    'status'        => $response->statusCode,
                    'error'         => $response->error,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('SunLync profile sync threw exception (non-blocking)', [
                'client_number' => $clientNumber,
                'message'       => $e->getMessage(),
            ]);
        }
    }
}
