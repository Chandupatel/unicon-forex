# SunLync API V2 — Shop / Store Module (Server Implementation)

> **SunLync Base URL:** `https://transparent-shiloh-aprowl.ngrok-free.dev`
> **Auth:** `Authorization: Basic <base64(username:password)>`
> **All endpoints:** GET only — no POST in this module

---

## Overview — 8 Server Endpoints

| # | Your Server Endpoint | Method | Internally Calls (SunLync) |
|---|----------------------|--------|---------------------------|
| 1 | `/get-stores` | GET | `GET /slapi/stores/storelist` |
| 2 | `/get-employees` | GET | `GET /slapi/setup/employees` |
| 3 | `/get-products` | GET | `GET /slapi/setup/getproducts` |
| 4 | `/get-payment-types` | GET | `GET /slapi/setup/paymenttypes` |
| 5 | `/get-skin-types` | GET | `GET /slapi/setup/skintypes` |
| 6 | `/get-profile-questions` | GET | `GET /slapi/setup/profilequestions` |
| 7 | `/get-packages` | GET | `GET /slapi/packages/packagelist` |
| 8 | `/get-payment-gateway` | GET | `GET /slapi/setup/getslimcdcredentials` |

---

## Implementation Flow

```
Customer App opens Shop / Store Screen
          ↓
┌─────────────────────────────────────────────────────┐
│  GET /get-stores          → Show all store locations │
│  GET /get-skin-types      → Skin type dropdown       │
│  GET /get-packages        → Available plans/packages │
│  GET /get-profile-questions → Health profile form    │
└─────────────────────────────────────────────────────┘
          ↓
Customer selects a Store
          ↓
┌─────────────────────────────────────────────────────┐
│  GET /get-employees       → Staff list for store     │
│  GET /get-products        → Products for store       │
│  GET /get-payment-types   → Payment options for store│
│  GET /get-payment-gateway → Payment gateway creds    │
└─────────────────────────────────────────────────────┘
```

---

## 1. GET `/get-stores`

Returns all store locations. No filter available — full list returned.

### Customer App Request

No parameters required.

```
GET /get-stores
```

### Internal SunLync Call

```
GET /slapi/stores/storelist
```

| Param | Value |
|-------|-------|
| None | — |

### Server Response

```json
{
  "success": true,
  "stores": [ ...SunLync response... ]
}
```

---

## 2. GET `/get-employees`

Returns all employees for a specific store.

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `storecode` | string | ✅ | Store ID — obtain from `/get-stores` |

```
GET /get-employees?storecode=0000000001
```

### Internal SunLync Call

```
GET /slapi/setup/employees/?storecode=0000000001
```

| Query Param | Value |
|-------------|-------|
| `storecode` | from request |

### Server Response

```json
{
  "success": true,
  "employees": [ ...SunLync response... ]
}
```

### Use Case

- Show employee / staff list on booking screen
- `employeeNumber` from response is used in `POST /create-booking`

---

## 3. GET `/get-products`

Returns all retail products (lotions, accessories, tanning beds) available at a specific store.

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `storecode` | string | ✅ | Store ID — obtain from `/get-stores` |

```
GET /get-products?storecode=0000000001
```

### Internal SunLync Call

```
GET /slapi/setup/getproducts/?storecode=0000000001
```

| Query Param | Value |
|-------------|-------|
| `storecode` | from request |

### Server Response

```json
{
  "success": true,
  "products": [ ...SunLync response... ]
}
```

### Use Case

- Show product catalog on shop screen
- `productNumber` from response is used in `POST /create-booking` and `POST inserttransaction`

---

## 4. GET `/get-payment-types`

Returns all accepted payment methods for a specific store (Cash, VISA, Mastercard, ACH, etc.).

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `storecode` | string | ✅ | Store ID — obtain from `/get-stores` |

```
GET /get-payment-types?storecode=0000000001
```

### Internal SunLync Call

```
GET /slapi/setup/paymenttypes/?storecode=0000000001
```

| Query Param | Value |
|-------------|-------|
| `storecode` | from request |

### Server Response

```json
{
  "success": true,
  "paymentTypes": [ ...SunLync response... ]
}
```

### Use Case

- Show payment method options on checkout screen
- `paymentNumber` from response is used in `POST /slapi/clients/insertpayment`

---

## 5. GET `/get-skin-types`

Returns all configured skin types (Fair, Medium, Dark, etc.) — global, not store-specific.

### Customer App Request

No parameters required.

```
GET /get-skin-types
```

### Internal SunLync Call

```
GET /slapi/setup/skintypes
```

| Param | Value |
|-------|-------|
| None | — |

### Server Response

```json
{
  "success": true,
  "skinTypes": [ ...SunLync response... ]
}
```

### Use Case

- Skin type dropdown on client registration / profile screen
- Selected value stored in client profile

---

## 6. GET `/get-profile-questions`

Returns health and skin profile questionnaire — global, not store-specific.

### Customer App Request

No parameters required.

```
GET /get-profile-questions
```

### Internal SunLync Call

```
GET /slapi/setup/profilequestions
```

| Param | Value |
|-------|-------|
| None | — |

### Server Response

```json
{
  "success": true,
  "questions": [ ...SunLync response... ]
}
```

### Use Case

- Render health profile form for client onboarding
- Answers submitted via `POST /slapi/clients/insertprofileanswers`
- Each question has an `id` — use same `id` when posting answers

---

## 7. GET `/get-packages`

Returns all available tanning packages / plans — global list.

### Customer App Request

No parameters required.

```
GET /get-packages
```

### Internal SunLync Call

```
GET /slapi/packages/packagelist
```

| Param | Value |
|-------|-------|
| None | — |

### Server Response

```json
{
  "success": true,
  "packages": [ ...SunLync response... ]
}
```

### Use Case

- Show available packages on store / shop screen
- Different from EFT/NON-EFT membership plans — these are session-based packages
- `packageId` from response used in `inserttransaction` lineItems

---

## 8. GET `/get-payment-gateway`

Returns SlimCD payment gateway credentials for a specific store and terminal type.

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `storecode` | string | ✅ | Store ID — obtain from `/get-stores` |
| `type` | string | ✅ | Terminal type — `POS` for in-store, `Web` for online |

```
GET /get-payment-gateway?storecode=0000000001&type=POS
```

### Internal SunLync Call

```
GET /slapi/setup/getslimcdcredentials/?storecode=0000000001&type=POS
```

| Query Param | Value | Description |
|-------------|-------|-------------|
| `storecode` | from request | Store ID |
| `type` | `POS` or `Web` | Terminal type |

### `type` Values

| Value | Use Case |
|-------|----------|
| `POS` | In-store point of sale terminal |
| `Web` | Online / app-based payment |

### Server Response

```json
{
  "success": true,
  "credentials": { ...SunLync SlimCD credentials... }
}
```

### Use Case

- Initialize SlimCD payment gateway on checkout screen
- Use `Web` type for customer app payments
- Use `POS` type for in-store terminal payments
- **Never expose raw credentials to frontend** — use only server-side

---

## storecode Dependency Map

These 4 APIs require `storecode` — always call `/get-stores` first:

```
GET /get-stores
     ↓ storecode
     ├── GET /get-employees?storecode=
     ├── GET /get-products?storecode=
     ├── GET /get-payment-types?storecode=
     └── GET /get-payment-gateway?storecode=&type=
```

These 4 APIs are global — no storecode needed:

```
GET /get-skin-types
GET /get-profile-questions
GET /get-packages
GET /get-stores
```

---

## Error Handling

| Scenario | HTTP Status | Message |
|----------|-------------|---------|
| Missing `storecode` | `422` | `"Missing required param: storecode"` |
| Invalid `storecode` | `404` | `"Store not found"` |
| Invalid `type` in payment gateway | `422` | `"type must be POS or Web"` |
| SunLync API unreachable | `502` | `"SunLync service unavailable"` |

---

## Quick Reference

| Your Endpoint | Needs storecode | SunLync Endpoint |
|---------------|-----------------|-----------------|
| `/get-stores` | ❌ | `/slapi/stores/storelist` |
| `/get-employees` | ✅ | `/slapi/setup/employees` |
| `/get-products` | ✅ | `/slapi/setup/getproducts` |
| `/get-payment-types` | ✅ | `/slapi/setup/paymenttypes` |
| `/get-skin-types` | ❌ | `/slapi/setup/skintypes` |
| `/get-profile-questions` | ❌ | `/slapi/setup/profilequestions` |
| `/get-packages` | ❌ | `/slapi/packages/packagelist` |
| `/get-payment-gateway` | ✅ + `type` | `/slapi/setup/getslimcdcredentials` |
