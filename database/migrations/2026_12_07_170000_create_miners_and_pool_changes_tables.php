<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('password');
        });

        Schema::create('miners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('ip_address', 45);
            $table->string('pool_url', 255);
            $table->string('worker_name', 100);
            $table->timestamps();

            $table->unique(['user_id', 'ip_address']);
        });

        // Audit rows restrict deletion of the miner/user they reference, so history cannot vanish by cascade.
        Schema::create('pool_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('miner_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('old_pool_url', 255);
            $table->string('new_pool_url', 255);
            $table->string('ip_address', 45);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['miner_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pool_changes');
        Schema::dropIfExists('miners');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
    }
};
