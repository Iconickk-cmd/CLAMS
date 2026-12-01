<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('employee_id')
                ->nullable()
                ->after('company_id');

            $table->unique(
                'employee_id',
                'users_employee_id_unique'
            );

            $table->foreign(
                ['company_id', 'employee_id'],
                'users_company_employee_foreign'
            )
                ->references(['company_id', 'id'])
                ->on('employees')
                ->restrictOnDelete();
        });

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_account_employee_check
            CHECK (
                (account_type = 'platform' AND employee_id IS NULL)
                OR
                (account_type = 'company' AND employee_id IS NOT NULL)
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_account_employee_check
        ");

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_company_employee_foreign');
            $table->dropUnique('users_employee_id_unique');
            $table->dropColumn('employee_id');
        });
    }
};