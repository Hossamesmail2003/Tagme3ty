<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->tinyInteger('score')->unsigned();
            $table->text('review')->nullable();
            $table->string('user_name');
            $table->string('user_email');
            $table->timestamps();

            $table->unique(['user_id', 'product_id']);
            $table->index('product_id');
        });

        // Add check constraint with raw SQL
        DB::statement('ALTER TABLE ratings ADD CONSTRAINT chk_score CHECK (score >= 1 AND score <= 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
