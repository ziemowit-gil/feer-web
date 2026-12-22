<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('r4_team_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->index();
            $table->string('name', 160);
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::create('r4_team_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->index();
            $table->string('name', 160);
            $table->string('role', 160)->nullable();
            $table->text('bio')->nullable();
            $table->string('linkedin_url', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::create('r4_team_group_member', function (Blueprint $table) {
            $table->foreignId('group_id')->constrained('r4_team_groups')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('r4_team_members')->cascadeOnDelete();
            $table->primary(['group_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('r4_team_group_member');
        Schema::dropIfExists('r4_team_members');
        Schema::dropIfExists('r4_team_groups');
    }
};
