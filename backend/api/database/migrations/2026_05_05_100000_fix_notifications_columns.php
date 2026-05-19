<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Renommage des colonnes pour correspondre au modèle Notification
            if (Schema::hasColumn('notifications', 'titre') && ! Schema::hasColumn('notifications', 'title')) {
                $table->renameColumn('titre', 'title');
            }

            if (Schema::hasColumn('notifications', 'contenu') && ! Schema::hasColumn('notifications', 'message')) {
                $table->renameColumn('contenu', 'message');
            }

            if (Schema::hasColumn('notifications', 'lu') && ! Schema::hasColumn('notifications', 'is_read')) {
                $table->renameColumn('lu', 'is_read');
            }

            // Ajout des colonnes polymorphiques manquantes (relation text)
            if (! Schema::hasColumn('notifications', 'text_type')) {
                $table->string('text_type')->nullable()->after('user_id');
            }

            if (! Schema::hasColumn('notifications', 'text_id')) {
                $table->unsignedBigInteger('text_id')->nullable()->after('text_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasColumn('notifications', 'title') && ! Schema::hasColumn('notifications', 'titre')) {
                $table->renameColumn('title', 'titre');
            }

            if (Schema::hasColumn('notifications', 'message') && ! Schema::hasColumn('notifications', 'contenu')) {
                $table->renameColumn('message', 'contenu');
            }

            if (Schema::hasColumn('notifications', 'is_read') && ! Schema::hasColumn('notifications', 'lu')) {
                $table->renameColumn('is_read', 'lu');
            }

            if (Schema::hasColumn('notifications', 'text_type')) {
                $table->dropColumn('text_type');
            }

            if (Schema::hasColumn('notifications', 'text_id')) {
                $table->dropColumn('text_id');
            }
        });
    }
};
