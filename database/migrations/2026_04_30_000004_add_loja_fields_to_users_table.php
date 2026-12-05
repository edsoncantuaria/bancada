<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('loja_id')->nullable()->after('id')->constrained('lojas')->nullOnDelete();
            $table->string('papel', 20)->default('dono')->after('email');
            $table->boolean('ativo')->default(true)->after('papel');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loja_id');
            $table->dropColumn(['papel', 'ativo']);
        });
    }
};
