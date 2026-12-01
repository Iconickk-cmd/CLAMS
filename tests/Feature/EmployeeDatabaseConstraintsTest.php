<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Employee;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EmployeeDatabaseConstraintsTest extends TestCase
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

    public function test_different_companies_can_use_the_same_employee_number(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $this->useCompany($companyA);
        $employeeA = $this->createEmployee('EMP-001');

        $this->useCompany($companyB);
        $employeeB = $this->createEmployee('EMP-001');

        $this->assertNotSame($employeeA->company_id, $employeeB->company_id);
        $this->assertSame($employeeA->employee_number, $employeeB->employee_number);
    }

    public function test_same_company_cannot_use_an_employee_number_twice(): void
    {
        $company = $this->createCompany('Company A');

        $this->useCompany($company);
        $this->createEmployee('EMP-DUPLICATE');

        $this->expectException(QueryException::class);

        $this->createEmployee('EMP-DUPLICATE');
    }

    public function test_employee_cannot_have_a_supervisor_from_another_company(): void
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $this->useCompany($companyA);
        $supervisor = $this->createEmployee('SUP-001');

        $this->useCompany($companyB);
        $employee = $this->createEmployee('EMP-002');

        $this->expectException(QueryException::class);

        DB::table('employees')
            ->where('id', $employee->id)
            ->update([
                'supervisor_employee_id' => $supervisor->id,
            ]);
    }

    public function test_employee_cannot_be_its_own_supervisor(): void
    {
        $company = $this->createCompany('Company A');

        $this->useCompany($company);
        $employee = $this->createEmployee('EMP-SELF');

        $this->expectException(QueryException::class);

        DB::table('employees')
            ->where('id', $employee->id)
            ->update([
                'supervisor_employee_id' => $employee->id,
            ]);
    }
}