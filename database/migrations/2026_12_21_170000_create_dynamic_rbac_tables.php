<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('code')->nullable()->unique()->after('slug');
            $table->foreignId('department_id')->nullable()->unique()->after('code')
                ->constrained('departments')->nullOnDelete();
            $table->boolean('is_system_locked')->default(false)->after('is_system');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')->nullable()->after('department_id')
                ->constrained('roles')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('role_id');
        });

        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('group_name');
            $table->string('slug')->unique();
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->boolean('can_view')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->boolean('can_approve')->default(false);
            $table->string('scope', 10)->default('NONE');
            $table->timestamps();
            $table->unique(['role_id', 'module_id']);
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('warehouse_location_id')->nullable()->unique()
                ->constrained('warehouse_locations')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('user_branches', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'branch_id']);
        });

        Schema::create('rbac_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('target_type');
            $table->string('target_id');
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['action', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rbac_audit_logs');
        Schema::dropIfExists('user_branches');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('modules');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('is_active');
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('department_id');
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'is_system_locked']);
        });
    }
};
