<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Contrat de l'entreprise avec le cabinet (un par entreprise). Un CDI laisse l'espace client ouvert,
     * un CDD le ferme au lendemain de sa date de fin, une résiliation le ferme à sa date.
     * Les entreprises déjà enregistrées reçoivent un CDI, pour que chacune ait son code contrat.
     */
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->unique()->constrained('organizations')->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('type', 10);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->date('terminated_on')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $sequences = [];

        DB::table('organizations')->orderBy('created_at')->orderBy('id')->each(function (object $organization) use (&$sequences): void {
            $startsOn = $organization->created_at ? Carbon::parse($organization->created_at) : now();
            $sequences[$startsOn->year] = ($sequences[$startsOn->year] ?? 0) + 1;

            DB::table('contracts')->insert([
                'id' => (string) Str::uuid7(),
                'organization_id' => $organization->id,
                'number' => sprintf('OC-%d-%04d', $startsOn->year, $sequences[$startsOn->year]),
                'type' => 'cdi',
                'starts_on' => $startsOn->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
