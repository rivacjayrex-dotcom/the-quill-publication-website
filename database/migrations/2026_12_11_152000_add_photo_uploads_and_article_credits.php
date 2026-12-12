<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('featured_image_path', 2048)->nullable();
        });

        Schema::create('credit_types', function (Blueprint $table) {
            $table->string('slug', 32)->primary();
            $table->string('label', 100);
            $table->unsignedSmallInteger('sort_order')->unique();
        });

        Schema::create('contributors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->unique();
            $table->timestamps();
        });

        Schema::create('article_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('credit_type_slug', 32);
            $table->foreign('credit_type_slug')->references('slug')->on('credit_types')->cascadeOnDelete();
            $table->foreignId('contributor_id')->constrained()->cascadeOnDelete();
            $table->unique(['article_id', 'credit_type_slug', 'contributor_id'], 'article_credit_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_credits');
        Schema::dropIfExists('contributors');
        Schema::dropIfExists('credit_types');
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('featured_image_path');
        });
    }
};
