<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Company identity
            $table->string('company_code', 50)->unique();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('trading_name')->nullable();

            // Registration details
            $table->string('registration_number')->nullable()->unique();
            $table->string('tax_identifier')->nullable();

            // Contact details
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website')->nullable();
            $table->char('country_code', 2)->nullable();

            // Company configuration
            $table->string('timezone', 100)->nullable();
            $table->char('default_currency', 3)->nullable();

            // Company lifecycle
            $table->string('status', 30)->default('onboarding')->index();
            $table->timestamp('activated_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};