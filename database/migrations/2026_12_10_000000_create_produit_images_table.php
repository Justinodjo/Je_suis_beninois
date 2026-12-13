<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Photos supplémentaires d'un produit (la photo principale reste dans produits.image)
        Schema::create('produit_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->cascadeOnDelete();
            $table->string('chemin');                          // chemin sur le disque "public"
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();

            $table->index(['produit_id', 'ordre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produit_images');
    }
};
