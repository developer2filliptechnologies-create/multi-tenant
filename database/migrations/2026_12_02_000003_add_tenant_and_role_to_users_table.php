<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')
                ->constrained('tenants')->restrictOnDelete();
            $table->unsignedBigInteger('role_id')->nullable()->after('tenant_id');
            $table->enum('status', ['active', 'disabled'])->default('active');
            $table->unique(['tenant_id', 'email']);
            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'role_id'])
                ->references(['tenant_id', 'id'])->on('roles')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id', 'role_id']);
            $table->dropUnique(['tenant_id', 'id']);
            $table->dropUnique(['tenant_id', 'email']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['role_id', 'status']);
        });
    }
};
