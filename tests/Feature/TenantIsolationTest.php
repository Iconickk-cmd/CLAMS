<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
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

    private function useCompany(Company $company): void
    {
        app(TenantContext::class)->setCompany($company);
    }

    private function createEmployee(string $number): Employee
    {
        return Employee::create([
            'employee_number' => $number,
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'employment_status' => Employee::STATUS_ACTIVE,
        ]);
    }

    public function test_company_can_only_read_its_own_employees(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $this->useCompany($companyA);
        $this->createEmployee('EMP-A001');

        $this->useCompany($companyB);
        $this->createEmployee('EMP-B001');

        $this->useCompany($companyA);

        $employees = Employee::query()->pluck('employee_number')->all();

        $this->assertSame(['EMP-A001'], $employees);
        $this->assertSame($companyA->id, Employee::first()->company_id);
    }

    public function test_company_cannot_update_another_company_employee(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $this->useCompany($companyB);
        $employeeB = $this->createEmployee('EMP-B002');

        $this->useCompany($companyA);

        $this->expectException(LogicException::class);

        $employeeB->first_name = 'Changed';
        $employeeB->save();
    }

    public function test_company_cannot_delete_another_company_employee(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $this->useCompany($companyB);
        $employeeB = $this->createEmployee('EMP-B003');

        $this->useCompany($companyA);

        $this->expectException(LogicException::class);

        $employeeB->delete();
    }

    public function test_company_cannot_restore_another_company_employee(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $this->useCompany($companyB);
        $employeeB = $this->createEmployee('EMP-B004');
        $employeeB->delete();

        $this->useCompany($companyA);

        $this->expectException(LogicException::class);

        $employeeB->restore();
    }

    public function test_employee_cannot_be_created_without_a_company_tenant(): void
    {
        app(TenantContext::class)->clear();

        $this->expectException(LogicException::class);

        $this->createEmployee('EMP-NO-TENANT');
    }

    public function test_employee_creation_automatically_assigns_the_current_company(): void
    {
        $company = $this->createCompany('Company Creation Test');

        $this->useCompany($company);

        $employee = $this->createEmployee('EMP-AUTO-001');

        $this->assertSame($company->id, $employee->company_id);
    }
}