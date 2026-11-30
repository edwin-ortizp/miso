<?php

namespace Tests\Feature;

use App\Models\MoodState;
use App\Models\Relationship;
use App\Models\User;
use App\Support\Relationships\RelationshipInteractions;
use App\Support\Relationships\RelationshipTrends;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** CHG-193: tendencias de una relación. */
class RelationshipTrendsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-30 10:00:00'); // lunes
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_counts_and_mood_averages_by_week_and_type(): void
    {
        $person = Relationship::create(['full_name' => 'Alison Pino', 'category' => 'pareja']);
        $good = MoodState::create(['emoji' => '😄', 'text' => 'Genial', 'value' => 5, 'is_active' => true]);
        $meh = MoodState::create(['emoji' => '😐', 'text' => 'Normal', 'value' => 3, 'is_active' => true]);

        RelationshipInteractions::record($person, 'met', null, $good, '2026-11-30');
        RelationshipInteractions::record($person, 'message', null, $meh, '2026-11-30');
        RelationshipInteractions::record($person, 'intimacy', null, null, '2026-11-24');
        RelationshipInteractions::record($person, 'message', null, null, '2026-01-01'); // fuera de 12 semanas

        $trends = RelationshipTrends::for($person, 12);

        $this->assertCount(12, $trends['labels']);
        $this->assertSame(3, $trends['total']);
        $this->assertSame(2, $trends['seen']);
        $this->assertSame(1, $trends['intimacy']);
        $this->assertSame(4.0, $trends['moodAverage']);
        $this->assertSame(4.0, end($trends['moodLine']));
        $this->assertFalse($trends['smoothed']);
        $met = collect($trends['series'])->firstWhere('key', 'met');
        $this->assertSame(1, end($met['data']));
        $this->assertEquals([['name' => 'Mensaje', 'average' => 3.0, 'count' => 1], ['name' => 'Nos vimos', 'average' => 5.0, 'count' => 1]], $trends['moodByType']);
    }

    public function test_a_year_is_the_default_and_intimacy_only_shows_for_a_partner(): void
    {
        $friend = Relationship::create(['full_name' => 'Angie Ortiz', 'category' => 'amigo']);
        RelationshipInteractions::record($friend, 'call');

        $trends = RelationshipTrends::for($friend);

        $this->assertSame(52, $trends['weeks']);
        $this->assertTrue($trends['smoothed']);
        $this->assertNull($trends['intimacy']);
        $this->get(route('relationships.trends', $friend))->assertOk()->assertSee('Tendencias')->assertDontSee('Intimidad');
    }
}
