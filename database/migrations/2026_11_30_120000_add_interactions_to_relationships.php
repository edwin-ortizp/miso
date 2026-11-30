<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** CHG-192: las interacciones viven en el historial; el último contacto y la última vez que se vieron se derivan de él. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relationship_events', function (Blueprint $table): void {
            $table->string('interaction_type', 20)->nullable()->after('category');
        });
        Schema::table('relationships', function (Blueprint $table): void {
            $table->timestamp('last_seen_at')->nullable()->after('last_contact_at');
        });

        // El último contacto puesto a mano no tenía registro: se conserva como un mensaje en esa fecha.
        DB::table('relationships')->whereNotNull('last_contact_at')->orderBy('id')
            ->each(function (object $person): void {
                $day = Carbon::parse($person->last_contact_at)->toDateString();
                DB::table('relationship_events')->insert([
                    'id' => (string) Str::uuid7(),
                    'user_id' => $person->user_id,
                    'relationship_id' => $person->id,
                    'title' => 'Contacto',
                    'category' => 'conversation',
                    'event_type' => 'conversation',
                    'interaction_type' => 'message',
                    'event_date' => $day,
                    'starts_on' => $day,
                    'ends_on' => $day,
                    'date_precision' => 'day',
                    'is_sensitive' => false,
                    'is_archived' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        // Verse en persona: hasta hoy solo lo registraban las visitas a planes.
        DB::table('plan_visit_relationship')
            ->join('plan_visits', 'plan_visits.id', '=', 'plan_visit_relationship.plan_visit_id')
            ->groupBy('plan_visit_relationship.relationship_id')
            ->selectRaw('plan_visit_relationship.relationship_id as id, max(plan_visits.visited_on) as seen')
            ->get()
            ->each(fn (object $row) => DB::table('relationships')->where('id', $row->id)->update(['last_seen_at' => $row->seen]));
    }

    public function down(): void
    {
        DB::table('relationship_events')->whereNotNull('interaction_type')->where('title', 'Contacto')->delete();
        Schema::table('relationship_events', fn (Blueprint $table) => $table->dropColumn('interaction_type'));
        Schema::table('relationships', fn (Blueprint $table) => $table->dropColumn('last_seen_at'));
    }
};
