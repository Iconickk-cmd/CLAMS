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
            $table->string('account_type', 20)->nullable()->after('id')->index();

            $table->foreignId('company_id')
                ->nullable()
                ->after('account_type')
                ->constrained('companies')
                ->restrictOnDelete();
        });

        // Existing accounts are platform accounts unless explicitly
        // provisioned as customer-company accounts in future.
        DB::table('users')
            ->whereNull('account_type')
            ->update(['account_type' => 'platform']);

        DB::statement("
            ALTER TABLE users
            ALTER COLUMN account_type SET NOT NULL
        ");

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_account_type_check
            CHECK (account_type IN ('platform', 'company'))
        ");

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_account_company_check
            CHECK (
                (account_type = 'platform' AND company_id IS NULL)
                OR
                (account_type = 'company' AND company_id IS NOT NULL)
            )
        ");

        Schema::table('roles', function (Blueprint $table) {
            $table->string('scope', 20)->default('company')->index();
        });

        DB::table('roles')
            ->where('name', 'SystemAdministrator')
            ->update(['scope' => 'platform']);

        DB::statement("
            ALTER TABLE roles
            ADD CONSTRAINT roles_scope_check
            CHECK (scope IN ('platform', 'company'))
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE roles
            DROP CONSTRAINT IF EXISTS roles_scope_check
        ");

        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_account_company_check
        ");

        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_account_type_check
        ");

        Schema::table('roles', function (Blueprint $table) {
            $table->dropIndex(['scope']);
            $table->dropColumn('scope');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropIndex(['account_type']);
            $table->dropColumn(['company_id', 'account_type']);
        });
    }
};