<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->id();

            $table->foreignId('role_id')
                ->constrained('roles')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['role_id', 'user_id']);
        });

        $now = now();

        DB::table('roles')->insert([
            ['name' => 'SystemAdministrator', 'description' => 'Full system administration access.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'HRManager', 'description' => 'Human resources management access.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'HROfficer', 'description' => 'Human resources operational access.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Management', 'description' => 'Management reporting and oversight access.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'ReadOnly', 'description' => 'Read-only system access.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Employee', 'description' => 'Employee self-service access.', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
    }
};