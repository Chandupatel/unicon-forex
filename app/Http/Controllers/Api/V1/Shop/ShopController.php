<?php

namespace App\Http\Controllers\Api\V1\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shop\PaymentGatewayRequest;
use App\Http\Requests\Api\V1\Shop\StorecodeRequest;
use App\Services\SunLync\SunLyncShopService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * V1 Shop controller — SunLync V2 API.
 *
 * All endpoints require a valid Sanctum Bearer token (auth:sanctum).
 *
 * Global (no storecode):
 *   GET /api/v1/shop/get-stores             — all store locations
 *   GET /api/v1/shop/get-skin-types         — skin type list
 *   GET /api/v1/shop/get-profile-questions  — health profile questionnaire
 *   GET /api/v1/shop/get-packages           — available session packages
 *
 * Store-scoped (storecode required):
 *   GET /api/v1/shop/get-employees          — staff list for a store
 *   GET /api/v1/shop/get-products           — product catalogue for a store
 *   GET /api/v1/shop/get-payment-types      — payment options for a store
 *   GET /api/v1/shop/get-payment-gateway    — SlimCD credentials (storecode + type)
 */
class ShopController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly SunLyncShopService $shopService) {}

    // =========================================================================
    // GET /api/v1/shop/get-stores
    // =========================================================================

    public function getStores(Request $request): JsonResponse
    {
        $response = $this->shopService->getStoreList();

        if ($response->failed()) {
            Log::error('SunLync getStoreList failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $stores = $this->extractList($response->data, ['stores', 'Stores', 'storeList', 'data']);

        return $this->successResponse([
            'stores' => $stores,
            'total'  => count($stores),
        ], 'Stores fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-skin-types
    // =========================================================================

    public function getSkinTypes(Request $request): JsonResponse
    {
        $response = $this->shopService->getSkinTypes();

        if ($response->failed()) {
            Log::error('SunLync getSkinTypes failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $skinTypes = $this->extractList(
            $response->data,
            ['skinTypes', 'SkinTypes', 'skinTypeList', 'skin_types', 'data']
        );

        return $this->successResponse([
            'skinTypes' => $skinTypes,
            'total'     => count($skinTypes),
        ], 'Skin types fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-profile-questions
    // =========================================================================

    public function getProfileQuestions(Request $request): JsonResponse
    {
        $response = $this->shopService->getProfileQuestions();

        if ($response->failed()) {
            Log::error('SunLync getProfileQuestions failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $questions = $this->extractList(
            $response->data,
            ['questions', 'Questions', 'profileQuestions', 'ProfileQuestions', 'data']
        );

        return $this->successResponse([
            'questions' => $questions,
            'total'     => count($questions),
        ], 'Profile questions fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-packages
    // =========================================================================

    public function getPackages(Request $request): JsonResponse
    {
        $response = $this->shopService->getPackageList();

        if ($response->failed()) {
            Log::error('SunLync getPackageList failed', [
                'user_id' => $request->user()->id,
                'status'  => $response->statusCode,
                'error'   => $response->error,
            ]);

            return $this->errorResponse('SunLync service unavailable.', null, 502);
        }

        $packages = $this->extractList(
            $response->data,
            ['packages', 'Packages', 'packageList', 'PackageList', 'data']
        );

        return $this->successResponse([
            'packages' => $packages,
            'total'    => count($packages),
        ], 'Packages fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-employees   (?storecode=)
    // =========================================================================

    public function getEmployees(StorecodeRequest $request): JsonResponse
    {
        $storecode = $request->validated()['storecode'];

        $response = $this->shopService->getEmployees($storecode);

        if ($response->failed()) {
            return $this->handleStoreScopedError($response, $request->user()->id, $storecode, 'getEmployees');
        }

        $employees = $this->extractList(
            $response->data,
            ['employees', 'Employees', 'employeeList', 'data']
        );

        return $this->successResponse([
            'employees' => $employees,
            'total'     => count($employees),
        ], 'Employees fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-products   (?storecode=)
    // =========================================================================

    public function getProducts(StorecodeRequest $request): JsonResponse
    {
        $storecode = $request->validated()['storecode'];

        $response = $this->shopService->getProducts($storecode);

        if ($response->failed()) {
            return $this->handleStoreScopedError($response, $request->user()->id, $storecode, 'getProducts');
        }

        $products = $this->extractList(
            $response->data,
            ['products', 'Products', 'productList', 'data']
        );

        return $this->successResponse([
            'products' => $products,
            'total'    => count($products),
        ], 'Products fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-payment-types   (?storecode=)
    // =========================================================================

    public function getPaymentTypes(StorecodeRequest $request): JsonResponse
    {
        $storecode = $request->validated()['storecode'];

        $response = $this->shopService->getPaymentTypes($storecode);

        if ($response->failed()) {
            return $this->handleStoreScopedError($response, $request->user()->id, $storecode, 'getPaymentTypes');
        }

        $paymentTypes = $this->extractList(
            $response->data,
            ['paymentTypes', 'PaymentTypes', 'paymentTypeList', 'types', 'data']
        );

        return $this->successResponse([
            'paymentTypes' => $paymentTypes,
            'total'        => count($paymentTypes),
        ], 'Payment types fetched successfully');
    }

    // =========================================================================
    // GET /api/v1/shop/get-payment-gateway   (?storecode=&type=)
    // =========================================================================

    public function getPaymentGateway(PaymentGatewayRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $storecode = $validated['storecode'];
        $type      = $validated['type'];

        $response = $this->shopService->getPaymentGateway($storecode, $type);

        if ($response->failed()) {
            return $this->handleStoreScopedError(
                $response,
                $request->user()->id,
                $storecode,
                'getPaymentGateway',
                ['type' => $type]
            );
        }

        // Credentials are a single object, not a list
        $credentials = $response->data['credentials']
            ?? $response->data['Credentials']
            ?? $response->data['slimcd']
            ?? $response->data['SlimCD']
            ?? $response->data;

        return $this->successResponse([
            'credentials' => $credentials,
        ], 'Payment gateway credentials fetched successfully');
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Handle failed responses from store-scoped SunLync endpoints.
     *
     * Maps SunLync HTTP 404 to our 404 "Store not found" (per spec).
     * All other failures map to 502 service unavailable.
     */
    private function handleStoreScopedError(
        \App\Services\SunLync\SunLyncResponse $response,
        int    $userId,
        string $storecode,
        string $method,
        array  $extra = []
    ): JsonResponse {
        if ($response->statusCode === 404) {
            Log::warning("SunLync {$method} — store not found", array_merge([
                'user_id'   => $userId,
                'storecode' => $storecode,
            ], $extra));

            return $this->notFoundResponse('Store not found.');
        }

        Log::error("SunLync {$method} failed", array_merge([
            'user_id'   => $userId,
            'storecode' => $storecode,
            'status'    => $response->statusCode,
            'error'     => $response->error,
        ], $extra));

        return $this->errorResponse('SunLync service unavailable.', null, 502);
    }

    /**
     * Extract a list from a SunLync response by trying candidate keys in order.
     * Falls back to the root data when it is already a numeric array.
     */
    private function extractList(array $data, array $keys): array
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return $data[$key];
            }
        }

        return isset($data[0]) && is_array($data[0]) ? $data : [];
    }
}
