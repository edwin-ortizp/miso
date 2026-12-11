<?php

namespace Tests\Unit\QuickCapture;

use App\Support\QuickCapture\CaptureToken;
use App\Support\QuickCapture\DateMatch;
use App\Support\QuickCapture\QuickCaptureParser as Parser;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuickCaptureParserTest extends TestCase
{
    private const ALL = [Parser::PERSON, Parser::CATEGORY, Parser::PRIORITY, Parser::DURATION, Parser::DATE];

    /** Thursday 10 December 2026, 10:00 in Bogotá. */
    private function now(): CarbonImmutable
    {
        return CarbonImmutable::create(2026, 12, 10, 10, 0, 0, 'America/Bogota');
    }

    private function date(string $line, ?string $meridiem = null): ?DateMatch
    {
        $tokens = Parser::parse($line, self::ALL, $this->now(), $meridiem)->ofType(Parser::DATE);

        return $tokens[0]->value ?? null;
    }

    public function test_reads_every_token_of_a_full_line(): void
    {
        $parsed = Parser::parse('Llamar a @ana mañana 3pm #trabajo !1 ~30m', self::ALL, $this->now());
        $byType = collect($parsed->tokens)->keyBy('type');

        $this->assertSame('ana', $byType[Parser::PERSON]->name);
        $this->assertSame('trabajo', $byType[Parser::CATEGORY]->name);
        $this->assertSame('urgent-important', $byType[Parser::PRIORITY]->value);
        $this->assertSame(30, $byType[Parser::DURATION]->value);
        $this->assertSame(['2026-12-11', '15:00', null, false], $this->dateParts($byType[Parser::DATE]->value));
        $this->assertSame('Llamar a', $parsed->render(fn (CaptureToken $token) => ''));
    }

    public function test_priority_accepts_numbers_and_words(): void
    {
        $values = fn (string $line) => Parser::parse($line, self::ALL, $this->now())->ofType(Parser::PRIORITY)[0]->value ?? null;

        $this->assertSame('urgent-important', $values('x !urgente'));
        $this->assertSame('not-urgent-important', $values('x !importante'));
        $this->assertSame('not-urgent-important', $values('x !2'));
        $this->assertSame('not-urgent-not-important', $values('x !4'));
        $this->assertNull($values('x !5'));
    }

    public function test_quoted_names_ids_escapes_and_emails(): void
    {
        $parsed = Parser::parse('Con @"Juan Pablo" y @[Ana](rel:abc-1) a soporte\@miso o a@b.com #"Salidas en familia"', self::ALL, $this->now());

        $this->assertSame(['Juan Pablo', 'Ana'], array_map(fn ($t) => $t->name, $parsed->ofType(Parser::PERSON)));
        $this->assertSame('abc-1', $parsed->ofType(Parser::PERSON)[1]->id);
        $this->assertSame('Salidas en familia', $parsed->ofType(Parser::CATEGORY)[0]->name);
        $this->assertSame('Con y a soporte@miso o a@b.com', $parsed->render(fn () => ''));
    }

    public function test_tokens_a_module_does_not_accept_stay_as_text(): void
    {
        $parsed = Parser::parse('Cena con @ana !1 ~2h', [Parser::PERSON], $this->now());

        $this->assertCount(1, $parsed->tokens);
        $this->assertSame('Cena con !1 ~2h', $parsed->render(fn () => ''));
    }

    public function test_durations(): void
    {
        $minutes = fn (string $line) => Parser::parse($line, self::ALL, $this->now())->ofType(Parser::DURATION)[0]->value ?? null;

        $this->assertSame(45, $minutes('x ~45m'));
        $this->assertSame(120, $minutes('x ~2h'));
        $this->assertSame(90, $minutes('x ~1h30'));
        $this->assertSame(15, $minutes('x ~15min'));
    }

    /** @return array<string, array{0:string,1:?array}> */
    public static function dates(): array
    {
        return [
            'número de tarea' => ['Revisar la tarea número 9 del gestor', null],
            'tarea 9' => ['Revisar tarea 9', null],
            'número solo' => ['Comprar 3 panes', null],
            'a las 3 es de la tarde' => ['Llamar a mamá a las 3', ['2026-12-10', '15:00', null, true]],
            'a las 7 es de la noche' => ['Gym a las 7', ['2026-12-10', '19:00', null, true]],
            'a las 9 es de la mañana y ya pasó' => ['Reunión a las 9', ['2026-12-11', '09:00', null, true]],
            'capítulo no es fecha' => ['Leer cap 12 mañana', ['2026-12-11', null, null, false]],
            'de la mañana' => ['a las 9 de la mañana', ['2026-12-11', '09:00', null, false]],
            'hoy' => ['hoy', ['2026-12-10', null, null, false]],
            'pasado mañana' => ['pasado mañana', ['2026-12-12', null, null, false]],
            'día de hoy' => ['jueves', ['2026-12-10', null, null, false]],
            'día abreviado con hora' => ['vie 15:30', ['2026-12-11', '15:30', null, false]],
            'martes corto solo con hora' => ['mar 3pm', ['2026-12-15', '15:00', null, false]],
            'mar no es martes' => ['Ir al mar', null],
            'día del mes pasado' => ['Pagar el 5', ['2027-01-05', null, null, false]],
            'día y mes' => ['15 dic', ['2026-12-15', null, null, false]],
            'día y mes pasado' => ['3 dic', ['2027-12-03', null, null, false]],
            'numérica con año' => ['15/12/2027', ['2027-12-15', null, null, false]],
            'fecha imposible' => ['31/02', null],
            'en días' => ['en 3 días', ['2026-12-13', null, null, false]],
            'en una semana' => ['en una semana', ['2026-12-17', null, null, false]],
            'rango con p. m. al final' => ['Cine vie de 7 a 10pm', ['2026-12-11', '19:00', '22:00', false]],
            'rango que cruza mediodía' => ['de 11 a 1pm', ['2026-12-10', '11:00', '13:00', false]],
            'reloj de 24 horas' => ['15:30', ['2026-12-10', '15:30', null, false]],
            'p. m. con puntos' => ['a las 4 p. m.', ['2026-12-10', '16:00', null, false]],
            'hora pasada sin fecha' => ['9am', ['2026-12-11', '09:00', null, false]],
        ];
    }

    #[DataProvider('dates')]
    public function test_dates_and_times(string $line, ?array $expected): void
    {
        $date = $this->date($line);

        $this->assertSame($expected, $date ? $this->dateParts($date) : null);
    }

    public function test_the_guessed_half_of_the_day_can_be_flipped(): void
    {
        $this->assertSame('07:00', $this->date('Gym a las 7', 'am')->startTime);
        $this->assertSame('21:00', $this->date('Reunión a las 9', 'pm')->startTime);
    }

    private function dateParts(DateMatch $date): array
    {
        return [$date->date, $date->startTime, $date->endTime, $date->assumedMeridiem];
    }
}
