# Login Pages Documentation

## Overview
- Login page path: `/pages/login.html`
- Register page path: `/pages/register.html`

## Login Behavior
- The login API call uses email-only authentication.
- On submit, frontend calls `AuthService.login(email)`.
- The password field in the login form is UI-only and is not sent to backend.

## UI-Only Password Field
- Field id: `password`
- Purpose: visual completeness for login form UX.
- Backend impact: none.
- Validation impact: none (not required for submit).

## Register Behavior
- Register form submits profile + restaurant fields to `/api/auth/register`.
- Register flow remains unchanged.
