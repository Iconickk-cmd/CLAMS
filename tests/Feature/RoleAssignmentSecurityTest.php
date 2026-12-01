<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Tests\TestCase;

class RoleAssignmentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(): Company
    {
        return Company::create([
            'company_code' => strtoupper(bin2hex(random_bytes(4))),
            'name' => 'Test Company',
            'status' => Company::STATUS_ACTIVE,
        ]);
    }

    private function createCompanyEmployee(Company $company): Employee
    {
        app(TenantContext::class)->setCompany($company);

        return Employee::create([
            'employee_number' => 'EMP-001',
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'employment_status' => Employee::STATUS_ACTIVE,
        ]);
    }

    private function createUser(
        string $accountType,
        ?Company $company = null,
        ?Employee $employee = null
    ): User {
        $email = bin2hex(random_bytes(8)) . '@example.test';

        $id = DB::table('users')->insertGetId([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('test-password'),
            'account_type' => $accountType,
            'company_id' => $company?->id,
            'employee_id' => $employee?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    public function test_platform_account_can_receive_platform_role(): void
    {
        $user = $this->createUser('platform');

        $user->assignRole('SystemAdministrator');

        $this->assertTrue($user->hasRole('SystemAdministrator'));
    }

    public function test_company_account_can_receive_company_role(): void
    {
        $company = $this->createCompany();
        $employee = $this->createCompanyEmployee($company);
        $user = $this->createUser('company', $company, $employee);

        $user->assignRole('HRManager');

        $this->assertTrue($user->hasRole('HRManager'));
    }

    public function test_company_account_cannot_receive_platform_role(): void
    {
        $company = $this->createCompany();
        $employee = $this->createCompanyEmployee($company);
        $user = $this->createUser('company', $company, $employee);

        $this->expectException(InvalidArgumentException::class);

        $user->assignRole('SystemAdministrator');
    }

    public function test_platform_account_cannot_receive_company_role(): void
    {
        $user = $this->createUser('platform');

        $this->expectException(InvalidArgumentException::class);

        $user->assignRole('HRManager');
    }

    public function test_database_rejects_direct_cross_scope_role_assignment(): void
    {
        $company = $this->createCompany();
        $employee = $this->createCompanyEmployee($company);
        $user = $this->createUser('company', $company, $employee);

        $platformRoleId = DB::table('roles')
            ->where('name', 'SystemAdministrator')
            ->value('id');

        $this->expectException(QueryException::class);

        DB::table('role_user')->insert([
            'user_id' => $user->id,
            'role_id' => $platformRoleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_rejects_account_type_change_that_invalidates_existing_roles(): void
    {
        $company = $this->createCompany();
        $employee = $this->createCompanyEmployee($company);
        $user = $this->createUser('company', $company, $employee);

        $user->assignRole('HRManager');

        $this->expectException(QueryException::class);

        DB::table('users')
            ->where('id', $user->id)
            ->update(['account_type' => 'platform']);
    }

    public function test_database_rejects_role_scope_change_that_invalidates_existing_assignments(): void
    {
        $user = $this->createUser('platform');

        $user->assignRole('SystemAdministrator');

        $this->expectException(QueryException::class);

        DB::table('roles')
            ->where('name', 'SystemAdministrator')
            ->update(['scope' => 'company']);
    }
}