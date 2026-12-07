<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dernière alerte de fin de CDD envoyée (30, 7 ou 0 jour avant la fin) : chaque alerte ne part qu'une fois.
     * Remise à vide quand la date de fin ou le type du contrat change (renouvellement, modification).
     */
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->unsignedTinyInteger('expiry_alert_days')->nullable()->after('terminated_on');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn('expiry_alert_days');
        });
    }
};
