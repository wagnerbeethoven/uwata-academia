<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Identidade é do Uwata (D3): aqui só a referência externa. Sem senha de usuário do Uwata. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('uwata_user_id')->nullable()->unique()->after('id');
            $table->boolean('is_super_admin')->default(false)->after('email_verified_at');
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['uwata_user_id']);
            $table->dropColumn(['uwata_user_id', 'is_super_admin']);
        });
    }
};
