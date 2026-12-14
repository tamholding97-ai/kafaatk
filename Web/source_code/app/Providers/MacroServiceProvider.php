<?php

namespace App\Providers;

use App\Enums\StatusEnum;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;

class MacroServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            static::registerMacros();
        }
    }

    public static function registerMacros(): void
    {
        Blueprint::macro('status', function () {
            return $this->enum('status', StatusEnum::all())->default(StatusEnum::ACTIVE);
        });

        Blueprint::macro('companyId', function () {
            return $this->foreignId('company_id')
                ->default(1)
                ->constrained('companies')
                ->noActionOnDelete();
        });

        Blueprint::macro('branchId', function () {
            return $this->foreignId('branch_id')
                ->default(1)
                ->constrained('branches')
                ->noActionOnDelete();
        });

        Blueprint::macro('createdBy', function () {
            return $this->foreignId('created_by')
                ->nullable()
                // ->constrained('users')
                ->noActionOnDelete();
        });

        Blueprint::macro('updatedBy', function () {
            return $this->foreignId('updated_by')
                ->nullable()
                // ->constrained('users')
                ->noActionOnDelete();
        });

        Blueprint::macro('userId', function () {
            return $this->foreignId('user_id')
                ->nullable()
                ->constrained('users');
        });

        Blueprint::macro('departmentId', function () {
            return $this->foreignId('department_id')
                ->nullable()
                ->constrained('departments');
        });

        Blueprint::macro('designationId', function () {
            return $this->foreignId('designation_id')
                ->nullable()
                ->constrained('designations');
        });

        Blueprint::macro('roleId', function () {
            return $this->foreignId('role_id')
                ->nullable()
                ->constrained('roles');
        });
    }
}
