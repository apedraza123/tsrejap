<?php
// database/migrations/2025_09_03_000001_add_attended_meta_to_fichas.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('fichas', function (Blueprint $table) {
            $table->foreignId('atendido_por')->nullable()
                  ->after('estado_id')->constrained('users')->nullOnDelete();
            $table->timestamp('atendido_en')->nullable()->after('atendido_por');
        });
    }
    public function down(): void {
        Schema::table('fichas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('atendido_por');
            $table->dropColumn('atendido_en');
        });
    }
};
