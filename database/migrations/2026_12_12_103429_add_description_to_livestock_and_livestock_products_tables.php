
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('livestock', 'description')) {
            Schema::table('livestock', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }

        if (!Schema::hasColumn('livestock_products', 'description')) {
            Schema::table('livestock_products', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('livestock', 'description')) {
            Schema::table('livestock', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }

        if (Schema::hasColumn('livestock_products', 'description')) {
            Schema::table('livestock_products', function (Blueprint $table) {
                $table->dropColumn('description');
            });
        }
    }
};
