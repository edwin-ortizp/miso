<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ManagementCardEmptyTest extends TestCase
{
    public function test_default_pager_is_omitted_when_total_is_zero_but_retained_for_a_missing_page(): void
    {
        $view = '<x-ui.management-card id="example" title="Movimientos" icon="bi-journal-text" :paginator="$paginator"><x-ui.state variant="empty" title="Sin movimientos" /></x-ui.management-card>';
        $empty = Blade::render($view, ['paginator' => new LengthAwarePaginator([], 0, 25)]);
        $missingPage = Blade::render($view, ['paginator' => new LengthAwarePaginator([], 5, 25, 2)]);

        $this->assertStringContainsString('Sin movimientos', $empty);
        $this->assertStringNotContainsString('md-mcard__foot', $empty);
        $this->assertStringContainsString('md-mcard__foot', $missingPage);
    }

    public function test_an_explicit_footer_remains_available_for_empty_collections(): void
    {
        $view = '<x-ui.management-card id="example" title="Agenda" icon="bi-calendar" :paginator="$paginator"><x-slot:footer>Acción necesaria</x-slot:footer></x-ui.management-card>';
        $output = Blade::render($view, ['paginator' => new LengthAwarePaginator([], 0, 25)]);

        $this->assertStringContainsString('Acción necesaria', $output);
    }
}
