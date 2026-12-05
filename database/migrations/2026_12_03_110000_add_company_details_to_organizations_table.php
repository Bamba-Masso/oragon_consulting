<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Informations fiscales de la fiche entreprise et nombre maximal de comptes actifs sur l'espace client.
     */
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('tax_regime', 10)->nullable()->after('tax_number');
            $table->string('tax_office')->nullable()->after('tax_regime');
            $table->string('teledeclarant_number', 50)->nullable()->after('tax_office');
            $table->string('accounting_post')->nullable()->after('teledeclarant_number');
            $table->string('activity')->nullable()->after('accounting_post');
            $table->string('activity_code', 50)->nullable()->after('activity');
            $table->date('activity_started_on')->nullable()->after('activity_code');
            $table->date('last_declaration_on')->nullable()->after('activity_started_on');
            $table->unsignedSmallInteger('max_client_users')->default(3)->after('city');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn([
                'tax_regime',
                'tax_office',
                'teledeclarant_number',
                'accounting_post',
                'activity',
                'activity_code',
                'activity_started_on',
                'last_declaration_on',
                'max_client_users',
            ]);
        });
    }
};
