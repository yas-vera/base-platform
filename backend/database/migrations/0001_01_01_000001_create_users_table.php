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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')
                ->nullable()
                ->constrained('workspaces')
                ->onDelete('cascade');
            $table->string('name');
            $table->string('email');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->boolean('must_change_password')->default(false)->after('remember_token');
            $table->timestamps();
            $table->unique(['email', 'workspace_id']);

            $table->string('verification_code', 6)->nullable();
            $table->timestamp('verification_expires_at')->nullable();
            $table->boolean('is_verified')->default(false);

        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email');
            $table->unsignedBigInteger('workspace_id');
            $table->string('token');
            $table->timestamp('created_at')->nullable();

            $table->primary(['email', 'workspace_id']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
