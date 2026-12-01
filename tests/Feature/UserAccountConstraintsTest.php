<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountConstraintsTest extends TestCase
{
    use RefreshDatabase;

    private function createCompany(string $name): Company
    {
        return Company::create([
            'company_code' => strtoupper(bin2hex(random_bytes(4))),
            'name' => $name,
            'status' => Company::STATUS_ACTIVE,
        ]);
    }

    private function createEmployee(Company $company, string $number): Employee
    {
        app(TenantContext::class)->setCompany($company);

        return Employee::create([
            'employee_number' => $number,
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'employment_status' => Employee::STATUS_ACTIVE,
        ]);
    }

    private function insertUser(
        string $accountType,
        ?int $companyId,
        ?int $employeeId
    ): void {
        $email = bin2hex(random_bytes(8)) . '@example.test';

        DB::table('users')->insert([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('test-password'),
            'account_type' => $accountType,
            'company_id' => $companyId,
            'employee_id' => $employeeId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_platform_account_can_exist_without_company_or_employee(): void
    {
        $this->insertUser('platform', null, null);

        $this->assertDatabaseHas('users', [
            'account_type' => 'platform',
            'company_id' => null,
            'employee_id' => null,
        ]);
    }

    public function test_company_account_can_be_linked_to_its_employee(): void
    {
        $company = $this->createCompany('Company A');
        $employee = $this->createEmployee($company, 'EMP-001');

        $this->insertUser('company', $company->id, $employee->id);

        $this->assertDatabaseHas('users', [
            'account_type' => 'company',
            'company_id' => $company->id,
            'employee_id' => $employee->id,
        ]);
    }

    public function test_company_account_cannot_link_to_another_company_employee(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $employee = $this->createEmployee($companyA, 'EMP-002');

        $this->expectException(QueryException::class);

        $this->insertUser('company', $companyB->id, $employee->id);
    }

    public function test_company_account_cannot_exist_without_an_employee(): void
    {
        $company = $this->createCompany('Company A');

        $this->expectException(QueryException::class);

        $this->insertUser('company', $company->id, null);
    }

    public function test_platform_account_cannot_be_linked_to_an_employee(): void
    {
        $company = $this->createCompany('Company A');
        $employee = $this->createEmployee($company, 'EMP-003');

        $this->expectException(QueryException::class);

        $this->insertUser('platform', null, $employee->id);
    }

    public function test_employee_cannot_be_linked_to_multiple_user_accounts(): void
    {
        $company = $this->createCompany('Company A');
        $employee = $this->createEmployee($company, 'EMP-004');

        $this->insertUser('company', $company->id, $employee->id);

        $this->expectException(QueryException::class);

        $this->insertUser('company', $company->id, $employee->id);
    }
}