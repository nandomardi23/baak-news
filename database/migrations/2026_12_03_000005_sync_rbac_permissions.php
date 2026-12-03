<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        PermissionCatalog::sync();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Permissions are kept intact on rollback to avoid breaking assigned roles.
    }
};
