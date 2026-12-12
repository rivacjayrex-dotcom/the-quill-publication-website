<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_boards', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->index(['is_current', 'year']);
        });

        Schema::create('editorial_board_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('editorial_board_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('position', 150);
            $table->text('bio')->nullable();
            $table->string('photo_path', 2048)->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['editorial_board_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_board_members');
        Schema::dropIfExists('editorial_boards');
    }
};
