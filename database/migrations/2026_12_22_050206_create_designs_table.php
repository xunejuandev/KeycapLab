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
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Nullable so a design survives without its product, and so a layout
            // generated from a photo (no product) can be saved later.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->json('selections');
            // A copy of the product's parts, so the design keeps its layout even
            // when the product's layout changes later.
            $table->json('parts');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('designs');
    }
};
