# SunLync — Booking Module (Server API Documentation)

> **Your Server Base URL:** `https://your-server.com`
> **SunLync Base URL:** `https://transparent-shiloh-aprowl.ngrok-free.dev`
> **Auth (SunLync):** `Authorization: Basic <base64(username:password)>`
> **Client is always pre-registered** — no registration flow in this module.

---

## Overview — 5 Server Endpoints

| # | Your Server Endpoint | Method | Internally Calls (SunLync) |
|---|----------------------|--------|---------------------------|
| 1 | `/create-booking` | POST | `GET clientmemberships` → `POST insertmembership` (if needed) → `POST inserttransaction` |
| 2 | `/get-bookings` | GET | `GET clientpackages` |
| 3 | `/get-my-bookings` | GET | `GET transactionhistory` (trantypes=T only) |
| 4 | `/get-tran-history` | GET | `GET transactionhistory` (trantypes=T,R,P,M) |
| 5 | `/get-membership-status` | GET | `GET clientmemberships` |

---

## 1. POST `/create-booking`

Creates a tanning session booking for a registered client.

### Internal Flow

```
Step 1: GET  /slapi/clients/clientmemberships   → Check active membership
         ↓
         if NO active membership → REJECT booking (return 400)
         if active membership   → continue
         ↓
Step 2: POST /slapi/clients/inserttransaction   → Create tanning session
         ↓
        Booking Created ✅
```

### Customer App Request Body

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `clientNumber` | string | ✅ | Registered client ID |
| `storecode` | string | ✅ | Store where booking is made |
| `employeeNumber` | string | ✅ | Employee / tanning bed ID |
| `productNumber` | string | ✅ | Tanning product / bed ID |
| `pricePerUnit` | number | ✅ | Session price — `0.00` if membership covered |
| `tax1` | number | ✅ | Tax amount — `0.0` if none |

### Customer App Request Payload

```json
{
  "clientNumber":   "0000000055",
  "storecode":      "0000000001",
  "employeeNumber": "0000000001",
  "productNumber":  "0000000001",
  "pricePerUnit":   0.00,
  "tax1":           0.0
}
```

### Step 1 — SunLync: Check Active Membership

```
GET /slapi/clients/clientmemberships?clientnumber=0000000055
```

| Query Param | Value |
|-------------|-------|
| `clientnumber` | from request body |

**Logic:**
- If response has active membership → extract `membershipId` → go to Step 2
- If no active membership → return `400` to customer app: `"No active membership. Booking rejected."`

### Step 2 — SunLync: Insert Transaction

```
POST /slapi/clients/inserttransaction
```

| Field | Type | Description |
|-------|------|-------------|
| `clientNumber` | string | From customer request |
| `storecode` | string | From customer request |
| `employeeNumber` | string | From customer request |
| `lineItems` | array | Single tanning session item |

**lineItems object:**

| Field | Value | Description |
|-------|-------|-------------|
| `tranType` | `"T"` | Tanning session |
| `description` | `"Tanning Session Booking"` | Fixed label |
| `pricePerUnit` | from request | `0.00` if membership covered |
| `units` | `1` | Always 1 session |
| `tax1` | from request | Tax amount |
| `tax2` | `0.0` | Fixed |
| `tax3` | `0.0` | Fixed |
| `amount` | `pricePerUnit × units` | Calculated |
| `membershipId` | from Step 1 response | Active membership ID |
| `packageId` | `null` | — |
| `productNumber` | from request | Tanning bed/product |

**Complete SunLync Payload:**

```json
{
  "clientNumber":   "0000000055",
  "storecode":      "0000000001",
  "employeeNumber": "0000000001",
  "lineItems": [
    {
      "tranType":      "T",
      "description":   "Tanning Session Booking",
      "pricePerUnit":  0.00,
      "units":         1,
      "tax1":          0.0,
      "tax2":          0.0,
      "tax3":          0.0,
      "amount":        0.00,
      "membershipId":  "0000000002",
      "packageId":     null,
      "productNumber": "0000000001"
    }
  ]
}
```

### Server Response to Customer App

```json
{
  "success": true,
  "message": "Booking created successfully",
  "membershipId": "0000000002",
  "storecode": "0000000001"
}
```

---

## 2. GET `/get-bookings`

Returns available packages (sessions/visits) for a client.

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `clientNumber` | string | ✅ | Registered client ID |

```
GET /get-bookings?clientNumber=0000000055
```

### Internal SunLync Call

```
GET /slapi/clients/clientpackages?clientnumber=0000000055
```

| Query Param | Value |
|-------------|-------|
| `clientnumber` | from request |

### Server Response to Customer App

```json
{
  "success": true,
  "packages": [ ...SunLync response... ]
}
```

---

## 3. GET `/get-my-bookings`

Returns only tanning session history for a client (booked sessions only).

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `clientNumber` | string | ✅ | Registered client ID |
| `startdate` | string | ✅ | Format `YYYY-MM-DD` |
| `enddate` | string | ✅ | Format `YYYY-MM-DD` |

```
GET /get-my-bookings?clientNumber=0000000055&startdate=2025-01-01&enddate=2026-05-20
```

### Internal SunLync Call

```
GET /slapi/clients/transactionhistory
  ?clientnumber=0000000055
  &startdate=2025-01-01
  &enddate=2026-05-20
  &includedetail=1
  &trantypes=T
```

| Query Param | Value | Description |
|-------------|-------|-------------|
| `clientnumber` | from request | — |
| `startdate` | from request | — |
| `enddate` | from request | — |
| `includedetail` | `1` | Always include detail |
| `trantypes` | `T` | Tanning sessions only |

### Server Response to Customer App

```json
{
  "success": true,
  "bookings": [ ...SunLync response filtered by tranType T... ]
}
```

---

## 4. GET `/get-tran-history`

Returns complete transaction history for a client (all types — tanning, retail, payments, membership).

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `clientNumber` | string | ✅ | Registered client ID |
| `startdate` | string | ✅ | Format `YYYY-MM-DD` |
| `enddate` | string | ✅ | Format `YYYY-MM-DD` |

```
GET /get-tran-history?clientNumber=0000000055&startdate=2025-01-01&enddate=2026-05-20
```

### Internal SunLync Call

```
GET /slapi/clients/transactionhistory
  ?clientnumber=0000000055
  &startdate=2025-01-01
  &enddate=2026-05-20
  &includedetail=1
  &trantypes=T,R,P,M
```

| Query Param | Value | Description |
|-------------|-------|-------------|
| `clientnumber` | from request | — |
| `startdate` | from request | — |
| `enddate` | from request | — |
| `includedetail` | `1` | Always include detail |
| `trantypes` | `T,R,P,M` | All transaction types |

### tranType Reference

| Code | Meaning |
|------|---------|
| `T` | Tanning Session |
| `R` | Retail / Product |
| `P` | Payment |
| `M` | Membership |

### Server Response to Customer App

```json
{
  "success": true,
  "transactions": [ ...SunLync response... ]
}
```

---

## 5. GET `/get-membership-status`

Returns current membership status for a client.

### Customer App Request

| Query Param | Type | Required | Description |
|-------------|------|----------|-------------|
| `clientNumber` | string | ✅ | Registered client ID |

```
GET /get-membership-status?clientNumber=0000000055
```

### Internal SunLync Call

```
GET /slapi/clients/clientmemberships?clientnumber=0000000055
```

| Query Param | Value |
|-------------|-------|
| `clientnumber` | from request |

### Server Response to Customer App

```json
{
  "success": true,
  "memberships": [ ...SunLync response... ]
}
```

---

## Error Handling

| Scenario | HTTP Status | Message |
|----------|-------------|---------|
| No active membership on booking | `400` | `"No active membership. Booking rejected."` |
| SunLync API unreachable | `502` | `"SunLync service unavailable."` |
| Missing required params | `422` | `"Missing required field: {fieldName}"` |
| SunLync returns error | `500` | Forward SunLync error message |

---

## Complete Flow Diagram

```
Customer App
     │
     ├── POST /create-booking ──────────► GET  clientmemberships (check)
     │                                         ↓ active? 
     │                                    POST inserttransaction ✅
     │                                         ↓ no membership?
     │                                    400 Rejected ❌
     │
     ├── GET  /get-bookings ────────────► GET  clientpackages
     │
     ├── GET  /get-my-bookings ──────────► GET  transactionhistory (T only)
     │
     ├── GET  /get-tran-history ─────────► GET  transactionhistory (T,R,P,M)
     │
     └── GET  /get-membership-status ───► GET  clientmemberships
```
