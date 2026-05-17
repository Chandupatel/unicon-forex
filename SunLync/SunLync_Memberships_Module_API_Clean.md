# SunLync API V2 — Memberships Module

> **Base URL:** `https://transparent-shiloh-aprowl.ngrok-free.dev`
> **Authentication:** HTTP Basic Authentication
> **Header:** `Authorization: Basic <base64(username:password)>`
> **Content-Type:** `application/json` (required for all POST requests)

---

## Table of Contents

1. [Get Client Memberships](#1-get-client-memberships)
2. [Get Memberships — EFT Plans](#2-get-memberships--eft-plans)
3. [Get Memberships — NON-EFT Plans](#3-get-memberships--non-eft-plans)
4. [Get EFT Deduct Types](#4-get-eft-deduct-types)
5. [Get EFT Draw Days](#5-get-eft-draw-days)
6. [Insert Client Membership](#6-insert-client-membership)
7. [Cancel Membership](#7-cancel-membership)
8. [Activate Membership](#8-activate-membership)
9. [Upgrade Membership](#9-upgrade-membership)
10. [Downgrade Membership](#10-downgrade-membership)
11. [Unfreeze Membership](#11-unfreeze-membership)
12. [Legacy — CIPClientMembershipInfo](#12-legacy--cipclientmembershipinfo)
13. [Recommended Implementation Flow](#recommended-implementation-flow)
14. [Quick Reference Table](#quick-reference-table)

---

## 1. Get Client Memberships

Retrieves all membership records associated with a specific client, including active, cancelled, and frozen memberships.

- **Method:** `GET`
- **Endpoint:** `/slapi/clients/clientmemberships`

### Query Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `clientnumber` | string | ✅ Required | Unique 10-digit zero-padded client identifier |

### cURL

```bash
curl -X GET \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/clientmemberships?clientnumber=0000000046' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN'
```

---

## 2. Get Memberships — EFT Plans

Returns all configured EFT (Electronic Funds Transfer / Auto-Debit) membership plan definitions available in the system.

- **Method:** `GET`
- **Endpoint:** `/slapi/memberships/eft`

### Query Parameters

No parameters — returns all EFT plans.

### cURL

```bash
curl -X GET \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/memberships/eft' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN'
```

---

## 3. Get Memberships — NON-EFT Plans

Returns all configured Non-EFT membership plan definitions where payment is collected manually.

- **Method:** `GET`
- **Endpoint:** `/slapi/memberships/noneft`

### Query Parameters

No parameters — returns all Non-EFT plans.

### cURL

```bash
curl -X GET \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/memberships/noneft' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN'
```

---

## 4. Get EFT Deduct Types

Returns the list of supported EFT deduction types such as VISA, Mastercard, Personal Checking, and Business Checking.

- **Method:** `GET`
- **Endpoint:** `/slapi/memberships/eftdeducttypes`

### Query Parameters

No parameters.

### cURL

```bash
curl -X GET \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/memberships/eftdeducttypes' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN'
```

---

## 5. Get EFT Draw Days

Returns the list of permitted monthly draw days for EFT payment processing (e.g., 1, 5, 10, 15, 20, 25).

- **Method:** `GET`
- **Endpoint:** `/slapi/memberships/eftdrawdays`

### Query Parameters

No parameters.

### cURL

```bash
curl -X GET \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/memberships/eftdrawdays' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN'
```

---

## 6. Insert Client Membership

Assigns a new membership plan to an existing client.

- **Method:** `POST`
- **Endpoint:** `/slapi/clients/insertmembership`

### Request Body Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `clientNumber` | string | ✅ Required | Unique 10-digit client identifier |
| `membershipNumber` | string | ✅ Required | Membership plan ID — obtain from Get Memberships (EFT or NON-EFT) |
| `storecode` | string | ✅ Required | Store location code where the membership is being assigned |
| `employeeNumber` | string | ✅ Required | Employee ID processing the transaction |
| `drawDay` | string | ✅ Required | Monthly EFT draw day — obtain from Get EFT Draw Days (e.g., `"01"`) |

### Complete Payload

```json
{
  "clientNumber":     "0000000055",
  "membershipNumber": "0000000002",
  "storecode":        "0000000001",
  "employeeNumber":   "0000000001",
  "drawDay":          "01"
}
```

### cURL

```bash
curl -X POST \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/insertmembership' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "clientNumber":     "0000000055",
    "membershipNumber": "0000000002",
    "storecode":        "0000000001",
    "employeeNumber":   "0000000001",
    "drawDay":          "01"
  }'
```

---

## 7. Cancel Membership

Cancels an active membership for a client.

- **Method:** `POST`
- **Endpoint:** `/slapi/clients/cancelmembership`

### Request Body Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `membershipId` | string | ✅ Required | The active membership record ID — obtain from Get Client Memberships |

### Complete Payload

```json
{
  "membershipId": "0000000005"
}
```

### cURL

```bash
curl -X POST \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/cancelmembership' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "membershipId": "0000000005"
  }'
```

---

## 8. Activate Membership

Reactivates a previously cancelled or inactive membership.

- **Method:** `POST`
- **Endpoint:** `/slapi/clients/activatemembership`

### Request Body Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `clientNumber` | string | ✅ Required | Unique 10-digit client identifier |
| `membershipId` | string | ✅ Required | The membership record ID to activate |

### Complete Payload

```json
{
  "clientNumber": "0000000002",
  "membershipId": "0000000005"
}
```

### cURL

```bash
curl -X POST \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/activatemembership' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "clientNumber": "0000000002",
    "membershipId": "0000000005"
  }'
```

---

## 9. Upgrade Membership

Upgrades a client's current membership to a higher-tier plan and sets the new dues amount.

- **Method:** `POST`
- **Endpoint:** `/slapi/clients/upgrademembership`

### Request Body Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `membershipId` | string | ✅ Required | The client's current active membership record ID |
| `upgradeMembershipNumber` | string | ✅ Required | The membership plan number of the higher-tier plan — obtain from Get Memberships (EFT) |
| `nextDuesAmount` | number | ✅ Required | Monthly dues amount for the upgraded plan (decimal) |

### Complete Payload

```json
{
  "membershipId":            "0000000024",
  "upgradeMembershipNumber": "0000000004",
  "nextDuesAmount":           69.99
}
```

### cURL

```bash
curl -X POST \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/upgrademembership' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "membershipId":            "0000000024",
    "upgradeMembershipNumber": "0000000004",
    "nextDuesAmount":           69.99
  }'
```

---

## 10. Downgrade Membership

Downgrades a client's current membership to a lower-tier plan and sets the new dues amount.

- **Method:** `POST`
- **Endpoint:** `/slapi/clients/downgrademembership`

### Request Body Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `membershipId` | string | ✅ Required | The client's current active membership record ID |
| `downgradeMembershipNumber` | string | ✅ Required | The membership plan number of the lower-tier plan — obtain from Get Memberships (EFT) |
| `nextDuesAmount` | number | ✅ Required | Monthly dues amount for the downgraded plan (decimal) |

### Complete Payload

```json
{
  "membershipId":              "0000000024",
  "downgradeMembershipNumber": "0000000004",
  "nextDuesAmount":             29.99
}
```

### cURL

```bash
curl -X POST \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/downgrademembership' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "membershipId":              "0000000024",
    "downgradeMembershipNumber": "0000000004",
    "nextDuesAmount":             29.99
  }'
```

---

## 11. Unfreeze Membership

Reactivates a frozen (paused) membership and optionally includes any affiliated shared package.

- **Method:** `POST`
- **Endpoint:** `/slapi/clients/unfreezemembership`

### Request Body Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `clientNumber` | string | ✅ Required | Unique 10-digit client identifier |
| `membershipId` | string | ✅ Required | The frozen membership record ID to unfreeze |
| `incAffiliatedPackage` | number | ✅ Required | `1` = also unfreeze the affiliated shared package, `0` = unfreeze this membership only |

### Complete Payload

```json
{
  "clientNumber":         "0000000002",
  "membershipId":         "0000000005",
  "incAffiliatedPackage":  1
}
```

### cURL

```bash
curl -X POST \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/clients/unfreezemembership' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "clientNumber":         "0000000002",
    "membershipId":         "0000000005",
    "incAffiliatedPackage":  1
  }'
```

---

## 12. Legacy — CIPClientMembershipInfo

Returns membership information for a client in the legacy CIP response format.

- **Method:** `GET`
- **Endpoint:** `/slapi/legacy/CIPClientMembershipInfo/{clientnumber}`

### Path Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `clientnumber` | string | ✅ Required | Client number passed directly in the URL path |

### cURL

```bash
curl -X GET \
  'https://transparent-shiloh-aprowl.ngrok-free.dev/slapi/legacy/CIPClientMembershipInfo/0000000004' \
  -H 'Authorization: Basic YOUR_BASE64_TOKEN'
```

> ⚠️ **Deprecated:** Avoid using in new implementations. Use **Get Client Memberships** (`/slapi/clients/clientmemberships`) instead.

---

## Recommended Implementation Flow

### Flow 1 — Assigning a New Membership

```
Step 1: GET /slapi/memberships/eft
        or
        GET /slapi/memberships/noneft
        → Extract: membershipNumber

Step 2: GET /slapi/memberships/eftdrawdays
        → Extract: drawDay (e.g. "01", "15")

Step 3: GET /slapi/stores/storelist
        → Extract: storecode

Step 4: POST /slapi/clients/insertmembership
        Body: { clientNumber, membershipNumber, storecode, employeeNumber, drawDay }
```

### Flow 2 — Managing an Existing Membership

```
Step 1: GET /slapi/clients/clientmemberships?clientnumber=XXXX
        → Extract: membershipId

Step 2: Choose operation:
        Cancel    → POST /slapi/clients/cancelmembership
        Activate  → POST /slapi/clients/activatemembership
        Upgrade   → POST /slapi/clients/upgrademembership
        Downgrade → POST /slapi/clients/downgrademembership
        Unfreeze  → POST /slapi/clients/unfreezemembership
```

### Generating the Authorization Header

```bash
echo -n 'username:password' | base64
# Output: dXNlcm5hbWU6cGFzc3dvcmQ=
# Use as: Authorization: Basic dXNlcm5hbWU6cGFzc3dvcmQ=
```

---

## Quick Reference Table

| # | API Name | Method | Endpoint | Key Parameters |
|---|----------|--------|----------|----------------|
| 1 | Get Client Memberships | GET | `/slapi/clients/clientmemberships` | `clientnumber` |
| 2 | Get Memberships (EFT) | GET | `/slapi/memberships/eft` | — |
| 3 | Get Memberships (NON-EFT) | GET | `/slapi/memberships/noneft` | — |
| 4 | Get EFT Deduct Types | GET | `/slapi/memberships/eftdeducttypes` | — |
| 5 | Get EFT Draw Days | GET | `/slapi/memberships/eftdrawdays` | — |
| 6 | Insert Client Membership | POST | `/slapi/clients/insertmembership` | `clientNumber`, `membershipNumber`, `storecode`, `employeeNumber`, `drawDay` |
| 7 | Cancel Membership | POST | `/slapi/clients/cancelmembership` | `membershipId` |
| 8 | Activate Membership | POST | `/slapi/clients/activatemembership` | `clientNumber`, `membershipId` |
| 9 | Upgrade Membership | POST | `/slapi/clients/upgrademembership` | `membershipId`, `upgradeMembershipNumber`, `nextDuesAmount` |
| 10 | Downgrade Membership | POST | `/slapi/clients/downgrademembership` | `membershipId`, `downgradeMembershipNumber`, `nextDuesAmount` |
| 11 | Unfreeze Membership | POST | `/slapi/clients/unfreezemembership` | `clientNumber`, `membershipId`, `incAffiliatedPackage` |
| 12 | CIPClientMembershipInfo (Legacy) | GET | `/slapi/legacy/CIPClientMembershipInfo/{clientnumber}` | path param |
