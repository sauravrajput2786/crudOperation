<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->enum('role',['admin','user'])->default('user')->after('course');
            $table->enum('status',['active','inactive'])->default('active')->after('role');
            $table->string('password')->nullable()->after('email');
            $table->rememberToken()->after('password');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('role','status','password','remember_token');
        });
    }
};
