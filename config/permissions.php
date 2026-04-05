<?php

/**
 * Role-Based Permissions Configuration
 *
 * Defines roles and their associated permissions for the Finance system.
 * Role codes must match the values stored in the people.role column.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Role Definitions
    |--------------------------------------------------------------------------
    |
    | Each role has a set of permissions. Roles are stored in the 'people' table.
    | Role codes must match exactly what's stored in the database.
    |
    */

    'roles' => [
        // Super Admin - Highest privilege, cannot be modified by anyone except another super admin
        'super_admin' => [
            'label' => 'Super Admin',
            'permissions' => [
                'view',
                'create',
                'edit',
                'delete',
                'manage_roles',
                'manage_users',
                'configure_settings',
                'export_sheets',
                'manage_budget_lines',
                'manage_contacts',
                'manage_expenses',
                'manage_payments',
                'manage_cash_advances',
                'manage_sponsor_inflows',
                'manage_internal_transfers',
            ],
            'description' => 'Super Admin - Full access to everything, protected role',
        ],

        // Finance Lead - Full access including role management
        'finance_lead' => [
            'label' => 'Finance Committee Lead',
            'permissions' => [
                'view',
                'create',
                'edit',
                'delete',
                'manage_roles',
                'manage_users',
                'configure_settings',
                'export_sheets',
                'manage_budget_lines',
                'manage_contacts',
                'manage_expenses',
                'manage_payments',
                'manage_cash_advances',
                'manage_sponsor_inflows',
                'manage_internal_transfers',
            ],
            'description' => 'Finance Lead - Full access to everything',
        ],

        // Admins - Full CRUD except role management
        'lic' => [
            'label' => 'Lecturer in Charge',
            'permissions' => [
                'view',
                'create',
                'edit',
                'delete',
                'export_sheets',
                'manage_budget_lines',
                'manage_contacts',
                'manage_expenses',
                'manage_payments',
                'manage_cash_advances',
                'manage_sponsor_inflows',
                'manage_internal_transfers',
            ],
            'description' => 'Full CRUD access except role management',
        ],
        'chair' => [
            'label' => 'Chair',
            'permissions' => [
                'view',
                'create',
                'edit',
                'delete',
                'export_sheets',
                'manage_budget_lines',
                'manage_contacts',
                'manage_expenses',
                'manage_payments',
                'manage_cash_advances',
                'manage_sponsor_inflows',
                'manage_internal_transfers',
            ],
            'description' => 'Full CRUD access except role management',
        ],
        'vice_chair' => [
            'label' => 'Vice Chair',
            'permissions' => [
                'view',
                'create',
                'edit',
                'delete',
                'export_sheets',
                'manage_budget_lines',
                'manage_contacts',
                'manage_expenses',
                'manage_payments',
                'manage_cash_advances',
                'manage_sponsor_inflows',
                'manage_internal_transfers',
            ],
            'description' => 'Full CRUD access except role management',
        ],
        'finance_member' => [
            'label' => 'Finance Committee Member',
            'permissions' => [
                'view',
                'create',
                'edit',
                'delete',
                'export_sheets',
                'manage_budget_lines',
                'manage_contacts',
                'manage_expenses',
                'manage_payments',
                'manage_cash_advances',
                'manage_sponsor_inflows',
                'manage_internal_transfers',
            ],
            'description' => 'Full CRUD access except role management',
        ],

        // Read-only access
        'committee_lead' => [
            'label' => 'Committee Lead',
            'permissions' => ['view'],
            'description' => 'Read-only access to all data',
        ],

        // No access to the finance system
        'committee_member' => [
            'label' => 'Committee Member',
            'permissions' => ['view'],
            'description' => 'Standard access',
        ],

        // Vendor - typically just a reference, no login access
        'vendor' => [
            'label' => 'Vendor / External',
            'permissions' => [],
            'description' => 'External vendor or supplier (no system access)',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Definitions
    |--------------------------------------------------------------------------
    */

    'permissions' => [
        'view' => 'Can view all pages and data',
        'create' => 'Can create new records',
        'edit' => 'Can edit existing records',
        'delete' => 'Can delete records',
        'manage_roles' => 'Can change user roles',
        'manage_users' => 'Can manage user accounts and access',
        'configure_settings' => 'Can update system settings and integrations',
        'export_sheets' => 'Can export data to Google Sheets',
        'manage_budget_lines' => 'Can manage budget lines and allocations',
        'manage_contacts' => 'Can manage contacts and contact balances',
        'manage_expenses' => 'Can manage bills and expenses',
        'manage_payments' => 'Can manage expense settlements',
        'manage_cash_advances' => 'Can manage fund withdrawals',
        'manage_sponsor_inflows' => 'Can manage sponsor inflows',
        'manage_internal_transfers' => 'Can manage internal transfers',
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles that can access the application (login)
    |--------------------------------------------------------------------------
    | committee_member and vendor are excluded - no login access
    */

    'allowed_roles' => [
        'super_admin',
        'finance_lead',
        'lic',
        'chair',
        'vice_chair',
        'finance_member',
        'committee_lead',
        'committee_member',
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles with full CRUD (Admin-level)
    |--------------------------------------------------------------------------
    */

    'admin_roles' => [
        'super_admin',
        'finance_lead',
        'lic',
        'chair',
        'vice_chair',
        'finance_member',
    ],

    /*
    |--------------------------------------------------------------------------
    | Super Admin Role (can manage roles)
    |--------------------------------------------------------------------------
    */

    'super_admin_role' => 'super_admin',
];
