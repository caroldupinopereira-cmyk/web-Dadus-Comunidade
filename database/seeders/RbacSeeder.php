<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    /**
     * Seed the 6 initial roles and the SRS Phase 2 permission matrix.
     */
    public function run(): void
    {
        $permissions = [
            'manage_accounts' => 'Manage user accounts, roles, and regional scope',
            'manage_technical_settings' => 'Manage technical configuration and locale settings',
            'view_regions' => 'View administrative region master',
            'manage_regions' => 'Modify administrative region master',
            'view_dashboard_reports' => 'View scoped dashboard KPIs and aggregate reports',
            'view_masked_citizens' => 'View masked citizen listings and details within scope',
            'create_citizen_draft' => 'Create citizen registration drafts/submissions',
            'edit_citizen_draft' => 'Edit allowed citizen drafts within scope',
            'verify_citizen' => 'Decide verification cases (excluding own submissions)',
            'manage_households' => 'Create and manage households and memberships',
            'archive_citizen' => 'Soft-archive citizen records with documented reason',
            'resolve_merge' => 'Resolve duplicate candidates and merge records',
            'reveal_identity' => 'Reveal full BI/electoral identifier with audit (T)',
            'download_document' => 'Download identity documents (T)',
            'export_aggregate' => 'Generate and download aggregate exports',
            'export_masked_rows' => 'Export masked individual rows (T)',
            'view_domain_audit' => 'View scoped domain activity audit logs',
            'view_system_audit' => 'View account and technical administration audit logs',
            'offline_sync' => 'Provision offline device and sync local drafts (T)',
        ];

        $permissionModels = [];
        foreach ($permissions as $code => $description) {
            $permissionModels[$code] = Permission::updateOrCreate(
                ['code' => $code],
                ['description' => $description]
            );
        }

        // Default 'S' permissions per role from SRS §3. 'T' permissions require explicit override.
        $roleMatrix = [
            'SYS' => [
                'name' => 'Administrator Sistem',
                'description' => 'Account provisioning, role/scope assignment, technical config; no default full identity access',
                'permissions' => ['manage_accounts', 'manage_technical_settings', 'view_regions', 'view_system_audit'],
            ],
            'NAT' => [
                'name' => 'Administrator Data Nasional',
                'description' => 'National region master, data quality oversight, aggregate reports',
                'permissions' => ['view_regions', 'manage_regions', 'view_dashboard_reports', 'view_masked_citizens', 'export_aggregate', 'view_domain_audit'],
            ],
            'REG' => [
                'name' => 'Registrar Município',
                'description' => 'Municipality registry management, household operations, verification, merge/archive',
                'permissions' => [
                    'view_regions', 'view_dashboard_reports', 'view_masked_citizens',
                    'create_citizen_draft', 'edit_citizen_draft', 'verify_citizen',
                    'manage_households', 'archive_citizen', 'resolve_merge',
                    'export_aggregate', 'view_domain_audit',
                ],
            ],
            'OPR' => [
                'name' => 'Operator Pendataan',
                'description' => 'Create and edit citizen drafts/submissions within assigned scope',
                'permissions' => ['view_regions', 'view_dashboard_reports', 'view_masked_citizens', 'create_citizen_draft', 'edit_citizen_draft'],
            ],
            'VER' => [
                'name' => 'Verifikator Suco',
                'description' => 'Review and verify citizen submissions within assigned Suco',
                'permissions' => ['view_regions', 'view_dashboard_reports', 'view_masked_citizens', 'verify_citizen'],
            ],
            'AUD' => [
                'name' => 'Auditor Baca-Saja',
                'description' => 'Read-only inspection of aggregate reports and domain audit logs',
                'permissions' => ['view_regions', 'view_dashboard_reports', 'export_aggregate', 'view_domain_audit'],
            ],
        ];

        foreach ($roleMatrix as $code => $config) {
            $role = Role::updateOrCreate(
                ['code' => $code],
                ['name' => $config['name'], 'description' => $config['description']]
            );
            $role->permissions()->sync(
                collect($config['permissions'])->map(fn (string $p) => $permissionModels[$p]->id)->all()
            );
        }
    }
}
