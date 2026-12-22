<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardUxTest extends TestCase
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

    public function test_dashboard_renders_with_chart_data_for_current_month(): void
    {
        $this->makeConta(['name' => 'Aluguel', 'value' => '1500.00']);
        $this->makeConta(['name' => 'Salário', 'value' => '5000.00', 'type' => 'entrada', 'situation' => 'paid']);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Despesas por categoria')
            ->assertSee('Fluxo de caixa')
            ->assertSee('Aluguel')
            ->assertSee('Moradia');
    }

    public function test_dashboard_month_navigation_links_are_present(): void
    {
        $this->makeConta();

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();

        // Os links de navegação devem apontar para o mês anterior e seguinte
        $response->assertSee('Período anterior');
        $response->assertSee('Próximo período');
    }

    public function test_dashboard_quick_pay_form_targets_situation_route(): void
    {
        $conta = $this->makeConta(['situation' => 'pending', 'maturity' => now()->subDay()->toDateString()]);

        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk()->assertSee('Marcar como paga');

        // O formulário de pagamento rápido deve existir para a conta vencida
        $this->assertStringContainsString(
            route('contas.situacao', ['id' => $conta->id]),
            $response->getContent()
        );
    }

    public function test_home_page_month_navigation_preserves_filters(): void
    {
        $this->makeConta();

        $response = $this->actingAs($this->user)->get(route('home', [
            'data_inicio' => now()->startOfMonth()->toDateString(),
            'data_fim' => now()->endOfMonth()->toDateString(),
            'situation' => 'pending',
        ]));

        $response->assertOk()->assertSee('Anterior')->assertSee('Próximo');

        // O link "Próximo" deve preservar o filtro de situação ativo
        $this->assertStringContainsString('situation=pending', $response->getContent());
    }
}
