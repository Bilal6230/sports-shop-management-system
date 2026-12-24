<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 20)->nullable()->after('name');
            $table->string('phone', 20)->nullable()->after('username');
            $table->foreignId('role_id')->nullable()->after('phone')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('password');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('last_active_at')->nullable()->after('must_change_password');
        });

        // Rows from before staff accounts existed (such as the old test user)
        // are kept, but can't sign in until the owner reactivates them.
        $cashier = DB::table('roles')->where('key', 'cashier')->value('id');
        foreach (DB::table('users')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['username' => "user{$id}", 'role_id' => $cashier, 'is_active' => false]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email', 'email_verified_at']);
            $table->string('username', 20)->nullable(false)->change();
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
            $table->unique('username');
        });

        // Passwords are reset by the owner, not by email.
        Schema::dropIfExists('password_reset_tokens');
    }

    public function down(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->after('name');
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        foreach (DB::table('users')->pluck('username', 'id') as $id => $username) {
            DB::table('users')->where('id', $id)->update(['email' => "{$username}@example.com"]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropUnique(['username']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'phone', 'role_id', 'is_active', 'must_change_password', 'last_active_at']);
            $table->string('email')->nullable(false)->change();
            $table->unique('email');
        });
    }
};
