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
├── skin-types/
│   └── get-skin-types.curl       GET  /api/v1/skin-types
├── stores/
│   └── get-store-list.curl       GET  /api/v1/stores
└── memberships/
    ├── get-client-memberships.curl  GET  /api/v1/memberships/client
    ├── get-eft-plans.curl           GET  /api/v1/memberships/plans/eft
    ├── get-noneft-plans.curl        GET  /api/v1/memberships/plans/noneft
    ├── get-eft-deduct-types.curl    GET  /api/v1/memberships/eft-deduct-types
    ├── get-eft-draw-days.curl       GET  /api/v1/memberships/eft-draw-days
    ├── insert-membership.curl       POST /api/v1/memberships/insert
    ├── cancel-membership.curl       POST /api/v1/memberships/cancel
    ├── activate-membership.curl     POST /api/v1/memberships/activate
    ├── upgrade-membership.curl      POST /api/v1/memberships/upgrade
    ├── downgrade-membership.curl    POST /api/v1/memberships/downgrade
    ├── unfreeze-membership.curl     POST /api/v1/memberships/unfreeze
    └── legacy-membership-info.curl  GET  /api/v1/memberships/legacy/{clientnumber}  ⚠️ deprecated
```

## Authentication

Protected endpoints require a `Bearer` token in the `Authorization` header:
```
Authorization: Bearer {token_from_login_or_signup}
```

## Content types

| Endpoint        | Content-Type          |
|-----------------|-----------------------|
| signup / login  | application/json      |
| update-profile  | multipart/form-data   |
| change-password | application/json      |

## How to add a new module

1. Create `docs/{module}/` directory
2. Add one `.curl` file per endpoint
3. Follow the format: headers → curl command → field reference → success response → error responses

## Base URL

```
Local: http://localhost/unicon-forex/public
```
