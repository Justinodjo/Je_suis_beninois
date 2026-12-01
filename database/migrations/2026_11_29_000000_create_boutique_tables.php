<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->string('type', 20);                       // casquette | tshirt | sac | porte_cle
            $table->text('description')->nullable();
            $table->unsignedInteger('prix');                  // en FCFA (entier)
            $table->string('image')->nullable();              // chemin sur le disque "public"
            $table->string('statut', 10)->default('actif');   // actif | inactif
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();

            $table->index(['statut', 'type']);
        });

        Schema::create('variantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->cascadeOnDelete();
            $table->string('taille', 20)->nullable();
            $table->string('couleur', 30)->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->unique();
            $table->string('nom_client');
            $table->string('telephone', 30);
            $table->string('email');
            $table->string('ville', 80);
            $table->text('adresse');
            $table->text('note')->nullable();
            $table->unsignedInteger('sous_total');
            $table->unsignedInteger('frais_livraison')->default(0);
            $table->unsignedInteger('total');
            $table->string('statut', 15)->default('en_attente');
            $table->string('fedapay_transaction_id')->nullable()->index();
            $table->timestamp('paye_le')->nullable();
            $table->text('note_interne')->nullable();
            $table->timestamps();

            $table->index('statut');
        });

        Schema::create('commande_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes')->cascadeOnDelete();
            $table->unsignedBigInteger('variante_id')->nullable();
            $table->foreign('variante_id')->references('id')->on('variantes')->nullOnDelete();
            $table->string('produit_nom');
            $table->string('libelle_variante')->nullable();
            $table->unsignedInteger('prix_unitaire');
            $table->unsignedInteger('quantite');
            $table->unsignedInteger('total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_lignes');
        Schema::dropIfExists('commandes');
        Schema::dropIfExists('variantes');
        Schema::dropIfExists('produits');
    }
};
