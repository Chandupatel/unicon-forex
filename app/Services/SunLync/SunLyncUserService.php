<?php

namespace App\Services\SunLync;

/**
 * SunLync Users/Clients module.
 *
 * Registration uses /slapi/clients/insert (not /slapi/users/register).
 *
 * Why clients/insert?
 *   /slapi/users/register and /slapi/users/login both touch the
 *   `inhouse_web_users` table which does not exist in the current SunLync
 *   environment. /slapi/clients/insert creates the client demographic record
 *   and returns a `clientNumber`, which is all we need to link our local user
 *   to SunLync for future salon operations. Authentication is owned by our
 *   platform, not SunLync.
 *
 * Field mapping (our field → SunLync field):
 *   first_name              → firstName
 *   last_name               → lastName
 *   email                   → email
 *   phone_number            → cellPhone
 *   gender                  → gender
 *   date_of_birth           → dob
 *   address_line1           → address1
 *   address_line2           → address2
 *   zip_code                → zip
 *   city                    → city
 *   state                   → state
 *   agreed_promo_*          → emailCommPref / cellTextCommPref / doNotSolicit
 */
class SunLyncUserService
{
    public function __construct(private readonly SunLyncClient $client) {}

    /**
     * Create a client record in SunLync (/slapi/clients/insert).
     *
     * Returns a SunLyncResponse whose data['clientNumber'] is the SunLync ID.
     */
    public function register(array $data): SunLyncResponse
    {
        $promoAccepted = !empty($data['agreed_promo_communications']);

        $payload = [
            'firstName'         => $data['first_name'],
            'lastName'          => $data['last_name'],
            'middleInit'        => '',
            'email'             => $data['email'],
            'cellPhone'         => $data['phone_number'],
            'homePhone'         => '',
            'workPhone'         => '',
            'gender'            => $data['gender'] ?? '',
            'dob'               => $data['date_of_birth'] ?? '',
            'address1'          => $data['address_line1'] ?? '',
            'address2'          => $data['address_line2'] ?? '',
            'city'              => $data['city'] ?? '',
            'state'             => $data['state'] ?? '',
            'zip'               => $data['zip_code'] ?? '',
            'storecode'         => config('sunlync.default_storecode'),
            'empNo'             => config('sunlync.default_empno'),
            'doNotSolicit'      => $promoAccepted ? 0 : 1,
            'emailCommPref'     => $promoAccepted ? 1 : 0,
            'cellTextCommPref'  => $promoAccepted ? 1 : 0,
            'cellVoiceCommPref' => 0,
            'homePhoneCommPref' => 0,
            'mailCommPref'      => 0,
        ];

        return $this->client->post('/clients/insert', $payload);
    }

    /**
     * Update client demographics in SunLync (/slapi/clients/updatedemographics).
     *
     * Called non-blocking after a local profile update. Failure is logged but
     * does not affect the local update result.
     *
     * @param  string  $clientNumber  The sun_lync_user_id stored on the user
     * @param  array   $data          Validated fields from UpdateProfileRequest
     */
    public function updateClient(string $clientNumber, array $data): SunLyncResponse
    {
        $payload = array_filter([
            'clientNumber' => $clientNumber,
            'firstName'    => $data['first_name'] ?? null,
            'lastName'     => $data['last_name'] ?? null,
            'middleInit'   => '',
            'cellPhone'    => $data['phone_number'] ?? null,
            'homePhone'    => '',
            'workPhone'    => '',
            'dob'          => $data['date_of_birth'] ?? null,
            'address1'     => $data['address_line1'] ?? null,
            'address2'     => $data['address_line2'] ?? null,
            'city'         => $data['city'] ?? null,
            'state'        => $data['state'] ?? null,
            'zip'          => $data['zip_code'] ?? null,
        ], fn ($v) => $v !== null);

        return $this->client->post('/clients/updatedemographics', $payload);
    }

    /**
     * Reset a SunLync user's password (/slapi/users/resetpassword).
     *
     * Note: this endpoint also touches inhouse_web_users and may fail on
     * environments where that table does not exist.
     */
    public function resetPassword(string $email, string $password): SunLyncResponse
    {
        return $this->client->post('/users/resetpassword', [
            'email'    => $email,
            'password' => $password,
        ]);
    }

    /**
     * Extract the SunLync client identifier from a registration response.
     *
     * Checks the most common field names in order of preference, including
     * one level of nesting inside a 'data' wrapper.
     */
    public function extractSunLyncUserId(array $responseData): ?string
    {
        $candidates = [
            'clientNumber', 'clientnumber', 'client_number',
            'userId',       'user_id',      'id',
        ];

        foreach ($candidates as $key) {
            if (!empty($responseData[$key])) {
                return (string) $responseData[$key];
            }
        }

        if (isset($responseData['data']) && is_array($responseData['data'])) {
            return $this->extractSunLyncUserId($responseData['data']);
        }

        return null;
    }
}
