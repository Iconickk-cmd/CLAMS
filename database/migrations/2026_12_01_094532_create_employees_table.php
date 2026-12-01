<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // Company ownership
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            // Employee identity
            $table->string('employee_number', 50);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);

            // Basic personal and contact information
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('phone', 30)->nullable();

            // Reporting relationship (optional for now)
            $table->unsignedBigInteger('supervisor_employee_id')->nullable();

            // Employment status
            $table->string('employment_status', 30)
                ->default('active');

            // Company-specific employee numbering
            $table->unique(
                ['company_id', 'employee_number'],
                'employees_company_employee_number_unique'
            );

            // Required as the referenced key for the same-company
            // supervisor relationship.
            $table->unique(
                ['company_id', 'id'],
                'employees_company_id_id_unique'
            );

            $table->foreign(
                ['company_id', 'supervisor_employee_id'],
                'employees_company_supervisor_foreign'
            )
                ->references(['company_id', 'id'])
                ->on('employees')
                ->restrictOnDelete();

            $table->index(
                ['company_id', 'employment_status'],
                'employees_company_status_index'
            );

            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("
            ALTER TABLE employees
            ADD CONSTRAINT employees_cannot_supervise_self
            CHECK (
                supervisor_employee_id IS NULL
                OR supervisor_employee_id <> id
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};