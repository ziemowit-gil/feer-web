<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('r4_meetups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->unique()->constrained('events')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->unsignedSmallInteger('edition')->nullable();
            $table->string('host_name', 160)->nullable();
            $table->string('host_url', 500)->nullable();
            $table->string('level', 20)->nullable();
            $table->string('language', 20)->default('pl');
            $table->text('directions')->nullable();
            $table->text('to_bring')->nullable();
            $table->text('minors_info')->nullable();
            $table->string('live_url', 500)->nullable();
            $table->string('recording_url', 500)->nullable();
            $table->string('materials_url', 500)->nullable();
            $table->boolean('signup_enabled')->default(false);
            $table->unsignedInteger('seats')->nullable();
            $table->boolean('waitlist')->default(true);
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('closes_at')->nullable();
            $table->timestamps();
        });

        Schema::create('r4_meetup_talks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meetup_id')->constrained('r4_meetups')->cascadeOnDelete();
            $table->string('kind', 20)->default('talk');
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('speaker', 200)->nullable();
            $table->string('speaker_role', 200)->nullable();
            $table->string('speaker_url', 500)->nullable();
            $table->string('starts_at', 5)->nullable();
            $table->string('room', 100)->nullable();
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
        });

        Schema::create('r4_meetup_registrations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('meetup_id')->constrained('r4_meetups')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('email', 190);
            $table->string('affiliation', 160)->nullable();
            $table->boolean('is_minor')->default(false);
            $table->string('needs', 500)->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->dateTime('consented_at');
            $table->dateTime('attended_at')->nullable();
            $table->timestamps();
            $table->unique(['meetup_id', 'email']);
            $table->index(['meetup_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('r4_meetup_registrations');
        Schema::dropIfExists('r4_meetup_talks');
        Schema::dropIfExists('r4_meetups');
    }
};
