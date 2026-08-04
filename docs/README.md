# API Documentation — CURL Reference

Each `.curl` file contains the endpoint spec, full curl command with dummy data, and sample success/error responses.

## Structure

```
docs/
├── auth/
│   ├── signup.curl               POST /api/v1/auth/signup  (alias: /register)
│   ├── login.curl                POST /api/v1/auth/login
│   ├── profile.curl              GET  /api/v1/auth/profile
│   ├── update-profile.curl       POST /api/v1/auth/update-profile  (multipart/form-data)
│   ├── change-password.curl      POST /api/v1/auth/change-password
│   └── logout.curl               POST /api/v1/auth/logout
├── shop/                         ← SunLync V2 API
│   ├── get-stores.curl           GET  /api/v1/shop/get-stores
│   ├── get-skin-types.curl       GET  /api/v1/shop/get-skin-types
│   ├── get-profile-questions.curl GET /api/v1/shop/get-profile-questions
│   ├── get-packages.curl         GET  /api/v1/shop/get-packages
│   ├── get-employees.curl        GET  /api/v1/shop/get-employees       ?storecode=
│   ├── get-products.curl         GET  /api/v1/shop/get-products         ?storecode=
│   ├── get-payment-types.curl    GET  /api/v1/shop/get-payment-types    ?storecode=
│   └── get-payment-gateway.curl  GET  /api/v1/shop/get-payment-gateway  ?storecode=&type=
├── memberships/
│   ├── get-client-memberships.curl  GET  /api/v1/memberships/client
│   ├── get-eft-plans.curl           GET  /api/v1/memberships/plans/eft
│   ├── get-noneft-plans.curl        GET  /api/v1/memberships/plans/noneft
│   ├── get-eft-deduct-types.curl    GET  /api/v1/memberships/eft-deduct-types
│   ├── get-eft-draw-days.curl       GET  /api/v1/memberships/eft-draw-days
│   ├── insert-membership.curl       POST /api/v1/memberships/insert
│   ├── cancel-membership.curl       POST /api/v1/memberships/cancel
│   ├── activate-membership.curl     POST /api/v1/memberships/activate
│   ├── upgrade-membership.curl      POST /api/v1/memberships/upgrade
│   ├── downgrade-membership.curl    POST /api/v1/memberships/downgrade
│   ├── unfreeze-membership.curl     POST /api/v1/memberships/unfreeze
│   └── legacy-membership-info.curl  GET  /api/v1/memberships/legacy/{clientnumber}  ⚠️ deprecated
└── bookings/
    ├── create-booking.curl          POST /api/v1/bookings/create-booking
    ├── get-bookings.curl            GET  /api/v1/bookings/get-bookings
    ├── get-my-bookings.curl         GET  /api/v1/bookings/get-my-bookings
    ├── get-tran-history.curl        GET  /api/v1/bookings/get-tran-history
    └── get-membership-status.curl   GET  /api/v1/bookings/get-membership-status
```

## Authentication

Protected endpoints require a `Bearer` token in the `Authorization` header:
```
Authorization: Bearer {token_from_login_or_signup}
```

## Content types

| Endpoint              | Content-Type          |
|-----------------------|-----------------------|
| signup / login        | application/json      |
| update-profile        | multipart/form-data   |
| change-password       | application/json      |
| create-booking        | application/json      |
| memberships (write)   | application/json      |
| GET endpoints         | — (no body)           |

## storecode dependency (Shop module)

Four shop endpoints require a `storecode` — always call `/shop/get-stores` first:

```
GET /api/v1/shop/get-stores
         ↓ storeCode
         ├── GET /api/v1/shop/get-employees?storecode=
         ├── GET /api/v1/shop/get-products?storecode=
         ├── GET /api/v1/shop/get-payment-types?storecode=
         └── GET /api/v1/shop/get-payment-gateway?storecode=&type=POS|Web
```

Four shop endpoints are global — no storecode needed:
```
GET /api/v1/shop/get-stores
GET /api/v1/shop/get-skin-types
GET /api/v1/shop/get-profile-questions
GET /api/v1/shop/get-packages
```

## How to add a new module

1. Create `docs/{module}/` directory
2. Add one `.curl` file per endpoint
3. Follow the format: headers → curl command → query parameters / field reference → success response → error responses

## Base URL

```
Local: http://localhost/unicon-forex/public
```
