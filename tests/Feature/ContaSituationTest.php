<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContaSituationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otherUser;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->category = Category::create([
            'name' => 'Moradia',
            'user_id' => $this->user->id,
        ]);
    }

    private function makeConta(array $overrides = []): Conta
    {
        return Conta::create(array_merge([
            'name' => 'Internet',
            'value' => '120.00',
            'maturity' => now()->toDateString(),
            'situation' => 'pending',
            'category_id' => $this->category->id,
            'type' => 'saida',
            'user_id' => $this->user->id,
        ], $overrides));
    }

    public function test_user_can_mark_conta_as_paid(): void
    {
        $conta = $this->makeConta();

        $this->actingAs($this->user)
            ->from(route('home'))
            ->post(route('contas.situacao', ['id' => $conta->id]), ['situation' => 'paid'])
            ->assertRedirect(route('home'));

        $this->assertSame('paid', $conta->refresh()->situation);
    }

    public function test_user_can_undo_payment_and_cancel_a_conta(): void
    {
        $paidConta = $this->makeConta(['situation' => 'paid']);

        $this->actingAs($this->user)
            ->post(route('contas.situacao', ['id' => $paidConta->id]), ['situation' => 'pending']);

        $this->assertSame('pending', $paidConta->refresh()->situation);

        $this->actingAs($this->user)
            ->post(route('contas.situacao', ['id' => $paidConta->id]), ['situation' => 'canceled']);

        $this->assertSame('canceled', $paidConta->refresh()->situation);
    }

    public function test_situation_endpoint_rejects_invalid_values(): void
    {
        $conta = $this->makeConta();

        $this->actingAs($this->user)
            ->post(route('contas.situacao', ['id' => $conta->id]), ['situation' => 'invalido'])
            ->assertSessionHasErrors('situation');

        $this->assertSame('pending', $conta->refresh()->situation);
    }

    public function test_situation_endpoint_requires_a_situation_field(): void
    {
        $conta = $this->makeConta();

        $this->actingAs($this->user)
            ->post(route('contas.situacao', ['id' => $conta->id]), [])
            ->assertSessionHasErrors('situation');
    }

    public function test_cannot_change_situation_of_another_user_conta(): void
    {
        $otherCategory = Category::create([
            'name' => 'Lazer',
            'user_id' => $this->otherUser->id,
        ]);
        $conta = $this->makeConta([
            'user_id' => $this->otherUser->id,
            'category_id' => $otherCategory->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('contas.situacao', ['id' => $conta->id]), ['situation' => 'paid'])
            ->assertNotFound();

        $this->assertSame('pending', $conta->refresh()->situation);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $conta = $this->makeConta();

        $this->post(route('contas.situacao', ['id' => $conta->id]), ['situation' => 'paid'])
            ->assertRedirect(route('login'));
    }

    public function test_old_insecure_get_situation_route_is_removed(): void
    {
        $conta = $this->makeConta();

        $this->actingAs($this->user)
            ->get("/contas/situacao/alterar/{$conta->id}")
            ->assertNotFound();

        $this->assertSame('pending', $conta->refresh()->situation);
    }
}
