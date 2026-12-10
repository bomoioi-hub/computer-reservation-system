<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_control_center(): void
    {
        $admin = $this->user();
        foreach (['/admin/settings/general', '/admin/branding', '/admin/users', '/admin/roles', '/admin/modules', '/admin/audit-logs', '/admin/security', '/admin/backup', '/admin/integrations'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_customer_is_blocked_from_backend_routes_not_just_menu(): void
    {
        $customer = $this->user(Role::CUSTOMER);
        foreach (['/admin/settings/general', '/admin/users', '/admin/roles', '/finance', '/master/customers', '/services/create', '/admin/backup'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
        $this->actingAs($customer)->put('/admin/settings/general', ['app_name' => 'Hacked'])->assertForbidden();
    }

    public function test_administrator_cannot_assign_super_admin_role(): void
    {
        $administrator = $this->user(Role::ADMINISTRATOR);
        $superId = Role::query()->where('slug', Role::SUPER_ADMIN)->value('id');
        $this->actingAs($administrator)->post('/admin/users', [
            'name' => 'Penyusup', 'email' => 'x@test.local', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'roles' => [$superId],
        ])->assertSessionHasErrors('roles.0');
        $this->assertDatabaseMissing('users', ['email' => 'x@test.local']);
    }

    public function test_administrator_cannot_edit_or_deactivate_super_admin(): void
    {
        $administrator = $this->user(Role::ADMINISTRATOR);
        $super = $this->user();
        $this->actingAs($administrator)->get("/admin/users/{$super->id}/edit")->assertForbidden();
        $this->actingAs($administrator)->post("/admin/users/{$super->id}/toggle")->assertForbidden();
        $this->assertTrue($super->fresh()->is_active);
    }

    public function test_last_super_admin_cannot_be_demoted(): void
    {
        $super = $this->user();
        $managerId = Role::query()->where('slug', Role::MANAGER)->value('id');
        $this->actingAs($super)->put("/admin/users/{$super->id}", [
            'name' => $super->name, 'email' => $super->email, 'roles' => [$managerId], 'is_active' => 1,
        ])->assertSessionHas('error');
        $this->assertTrue($super->fresh()->isSuperAdmin());
    }

    public function test_super_admin_role_is_immutable(): void
    {
        $super = $this->user();
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->first();
        $this->actingAs($super)->get("/admin/roles/{$role->id}/edit")->assertForbidden();
        $this->actingAs($super)->delete("/admin/roles/{$role->id}")->assertForbidden();
    }

    public function test_granular_permission_granted_through_custom_role(): void
    {
        $super = $this->user();
        $perm = Permission::query()->where('slug', 'finance.view')->value('id');
        $this->actingAs($super)->post('/admin/roles', ['name' => 'Auditor Keuangan', 'permissions' => [$perm]])->assertRedirect();
        $auditor = $this->user('auditor-keuangan');
        $this->actingAs($auditor)->get('/finance')->assertOk();
        $this->actingAs($auditor)->get('/admin/users')->assertForbidden();
    }

    public function test_disabled_module_is_blocked_in_backend(): void
    {
        $super = $this->user();
        Module::query()->where('code', 'core-reports')->update(['is_enabled' => false]);
        $this->actingAs($super)->get('/reports')->assertForbidden();
    }

    public function test_planned_extension_cannot_be_enabled(): void
    {
        $super = $this->user();
        $airline = Module::query()->where('code', 'ext-airline')->firstOrFail();
        $this->assertSame('planned', $airline->status);
        $this->actingAs($super)->post("/admin/modules/{$airline->id}/toggle")->assertSessionHas('error');
        $this->assertFalse($airline->fresh()->is_enabled);
    }

    public function test_branch_scoped_user_only_sees_own_branch_bookings(): void
    {
        $company = Company::query()->create(['code' => 'CO', 'name' => 'Co']);
        $b1 = Branch::query()->create(['company_id' => $company->id, 'code' => 'B1', 'name' => 'Satu']);
        $b2 = Branch::query()->create(['company_id' => $company->id, 'code' => 'B2', 'name' => 'Dua']);
        $schedule = $this->schedule();
        $mine = $this->book($schedule, 1, null, ['branch_id' => $b1->id]);
        $other = $this->book($schedule, 1, null, ['branch_id' => $b2->id]);
        $officer = $this->user(Role::RESERVATION_OFFICER, ['branch_id' => $b1->id]);

        $this->actingAs($officer)->get("/bookings/{$mine->reference}")->assertOk();
        $this->actingAs($officer)->get("/bookings/{$other->reference}")->assertNotFound();
    }
}
