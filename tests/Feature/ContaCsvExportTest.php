<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContaCsvExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->category = Category::create([
            'name' => 'Moradia',
            'user_id' => $this->user->id,
        ]);
    }

    private function makeConta(array $overrides = []): Conta
    {
        return Conta::create(array_merge([
            'name' => 'Conta Teste',
            'value' => '100.00',
            'maturity' => now()->toDateString(),
            'situation' => 'pending',
            'category_id' => $this->category->id,
            'type' => 'saida',
            'user_id' => $this->user->id,
        ], $overrides));
    }

    public function test_csv_export_starts_with_utf8_bom_and_has_attachment_headers(): void
    {
        $this->makeConta();

        $response = $this->actingAs($this->user)->get(route('contas.gerar-csv'));

        $response->assertOk();
        $this->assertStringStartsWith("\u{FEFF}", $response->getContent());
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_csv_export_includes_all_rows_beyond_the_page_size(): void
    {
        // Regressão: o export antigo paginava (padrão 5) e truncava o relatório.
        foreach (range(1, 12) as $i) {
            $this->makeConta(['name' => "Conta {$i}"]);
        }

        $response = $this->actingAs($this->user)->get(route('contas.gerar-csv'));

        $content = $response->getContent();
        foreach (range(1, 12) as $i) {
            $this->assertStringContainsString("Conta {$i}", $content);
        }
    }

    public function test_csv_export_respects_active_filters(): void
    {
        $this->makeConta(['name' => 'Somente Pagas', 'situation' => 'paid']);
        $this->makeConta(['name' => 'Somente Pendentes', 'situation' => 'pending']);

        $response = $this->actingAs($this->user)->get(route('contas.gerar-csv', ['situation' => 'paid']));

        $content = $response->getContent();
        $this->assertStringContainsString('Somente Pagas', $content);
        $this->assertStringNotContainsString('Somente Pendentes', $content);
    }
}
