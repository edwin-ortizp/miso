<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** CHG-193: el ánimo pertenece a la interacción que lo trajo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mood_entries', function (Blueprint $table): void {
            $table->foreignUuid('relationship_event_id')->nullable()->after('mood_state_id')
                ->constrained('relationship_events')->nullOnDelete();
        });

        // Solo se enlaza cuando hay una única interacción y un único ánimo de esa persona en el día.
        DB::table('relationship_events')->whereNotNull('interaction_type')
            ->select('relationship_id', 'starts_on', DB::raw('min(id) as id'), DB::raw('count(*) as total'))
            ->groupBy('relationship_id', 'starts_on')->having('total', 1)->get()
            ->each(function (object $event): void {
                $moods = DB::table('mood_entries')
                    ->join('mood_entry_relationship', 'mood_entry_relationship.mood_entry_id', '=', 'mood_entries.id')
                    ->where('mood_entry_relationship.relationship_id', $event->relationship_id)
                    ->whereDate('mood_entries.date', $event->starts_on)
                    ->whereNull('mood_entries.relationship_event_id')
                    ->pluck('mood_entries.id');
                if ($moods->count() === 1) {
                    DB::table('mood_entries')->where('id', $moods->first())->update(['relationship_event_id' => $event->id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('mood_entries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('relationship_event_id');
        });
    }
};
