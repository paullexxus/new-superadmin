# Super Admin — Feature Specification and Initial RBAC Migration

This file describes the Super Admin role capabilities for the booking & reservation management system and provides an initial database migration (RBAC + audit logging) to get started implementing these features.

## 1. Overview

A Super Admin has the highest-level privileges. This document outlines the responsibilities, required backend data model, recommended API endpoints, UI components, and a first-pass SQL migration to add roles, permissions, and audit logging.

## 2. Core Functional Areas

1. Centralized Management Dashboard
   - Real-time KPIs: occupancy, revenue, conversion, cancellations, ADR, RevPAR, channel breakdowns.
   - Quick actions: search listings, bookings, users, payouts.

2. User & Access Management
   - Create / edit / deactivate / delete user accounts (incl. other admins)
   - Role-Based Access Control (RBAC) with fine-grained permissions
   - Password resets and forced password change
   - Activity / audit logs for user actions

3. Booking & Inventory Management
   - View and edit all bookings, regardless of source
   - Create manual bookings and perform adjustments
   - Availability, pricing and promotion controls
   - Optional manual approval workflow for selected bookings

4. System Configuration & Integrations
   - Global settings (currency, timezone, languages)
   - Manage integrations (payment gateways, channel managers)
   - Manage public content and site branding

5. Financial & Reporting Management
   - Access billing, refunds, invoices, payment history
   - Generate exports and scheduled reports

6. Security & Compliance
   - Enforce MFA, password policies, session controls
   - Audit logs and data recovery policies

---

## 3. Data Model (core tables)

Below are the core tables needed to implement RBAC and audit logging. Add them to your main schema. Use the provided SQL migration as a starting point.

- `roles` — list of roles (superadmin, admin, manager, host, guest, member, etc.)
- `permissions` — atomic permissions (manage_users, manage_bookings, view_financials, manage_integrations, ...)
- `role_permissions` — many-to-many mapping between roles and permissions
- `user_roles` — mapping users to roles (user can have multiple roles)
- `audit_logs` — immutable logs for actions performed by users for compliance/auditing

---

## 4. Suggested API endpoints (backend)

These endpoints should be protected by RBAC (check the caller's permissions before performing action):

- Users
  - POST /api/users/create.php
  - POST /api/users/update.php
  - POST /api/users/delete.php
  - GET  /api/users/list.php
  - POST /api/users/reset-password.php
  - POST /api/users/assign-role.php

- Roles & Permissions
  - GET  /api/rbac/roles.php
  - POST /api/rbac/roles-create.php
  - POST /api/rbac/roles-update.php
  - GET  /api/rbac/permissions.php
  - POST /api/rbac/assign-permission.php

- Audit logs
  - GET /api/audit/list.php (filterable by user, date, action)

- Bookings & Inventory (examples)
  - GET /api/bookings/list.php
  - POST /api/bookings/create.php
  - POST /api/bookings/update.php
  - POST /api/bookings/cancel.php

All endpoints should:
- Use prepared statements
- Validate and sanitize input
- Require authentication and permission checks
- Log actions to `audit_logs` when appropriate

---

## 5. Minimal UI pages (frontend)

- `superadmin/dashboard.php` — KPI cards, quick search, charts
- `superadmin/users.php` — DataTable of users with CRUD modals
- `superadmin/roles.php` — Manage roles and assign permissions
- `superadmin/bookings.php` — Master bookings view with action buttons
- `superadmin/settings.php` — Global settings and integrations
- Reuse modals for confirming destructive actions and for editing entities

Use DataTables, SweetAlert2, and server-side APIs for large datasets.

---

## 6. Security & best practices

- Store passwords with `password_hash()` and verify with `password_verify()`.
- Protect admin endpoints with RBAC checks.
- Use HTTPS and secure cookie flags (HttpOnly, Secure, SameSite).
- Implement rate-limiting or request throttling for sensitive endpoints.
- Retain audit logs in append-only storage; consider log rotation policies.

---

## 7. Initial SQL Migration (RBAC + audit logs)

Save this migration and run it against your `superadmin_db` (backup first!). It creates roles, permissions, mappings, and an audit log table.

-- RBAC + Audit Migration SQL

CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL UNIQUE,
  description TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT NOT NULL,
  permission_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id INT NOT NULL,
  role_id INT NOT NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT NULL,
  actor_username VARCHAR(150) NULL,
  action VARCHAR(150) NOT NULL,
  resource_type VARCHAR(100) NULL,
  resource_id VARCHAR(100) NULL,
  ip_address VARCHAR(45) NULL,
  meta JSON NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Seed minimal permissions and role
INSERT IGNORE INTO permissions (name, description) VALUES
('manage_users', 'Create, update and delete user accounts'),
('manage_roles', 'Create and manage roles and permissions'),
('manage_bookings', 'View and manage all bookings'),
('view_financials', 'Access financial reports and billing'),
('manage_integrations', 'Configure integrations');

INSERT IGNORE INTO roles (name, description) VALUES
('superadmin', 'Full access to the platform'),
('admin', 'Administrator with broad permissions');

-- Assign all permissions to superadmin
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.name = 'superadmin';

-- Example: assign manage_users to admin
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name = 'manage_users' WHERE r.name = 'admin';


---

## 8. Next steps (recommended)

1. Run the migration on a staging database and verify the tables and seeded values.
2. Implement a small RBAC helper (`include/rbac.php`) with functions:
   - `user_has_permission($user_id, $permission_name)`
   - `require_permission($permission_name)` (redirect / 403 if not allowed)
   - `assign_role_to_user($user_id, $role_name)`
3. Build the basic user management API pages and the `superadmin/users.php` UI.
4. Integrate audit logging calls in those APIs.

If you'd like, I can:
- Add the `include/rbac.php` helper now and one or two API endpoints (create-user, get-users).
- Add a `superadmin/users.php` admin UI and `js/superadmin-users.js` client.

Tell me which of the next steps to start and I'll implement it. Thank you.
