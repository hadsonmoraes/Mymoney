<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Recurrence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurrenceManagementTest extends TestCase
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

    private function makeRecurrence(array $overrides = []): Recurrence
    {
        return Recurrence::create(array_merge([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => 'Aluguel',
            'value' => '1500.00',
            'type' => 'saida',
            'frequency' => 'monthly',
            'interval' => 1,
            'anchor_day' => 10,
            'start_date' => '2026-12-10',
            'next_run_date' => '2027-01-10',
            'occurrences_count' => 1,
            'status' => 'active',
        ], $overrides));
    }

    private function makeOtherRecurrence(): Recurrence
    {
        $otherCategory = Category::create([
            'name' => 'Transporte',
            'user_id' => $this->otherUser->id,
        ]);

        return $this->makeRecurrence([
            'user_id' => $this->otherUser->id,
            'category_id' => $otherCategory->id,
            'name' => 'Condomínio',
        ]);
    }

    public function test_index_lists_only_own_recurrences(): void
    {
        $this->makeRecurrence();
        $this->makeOtherRecurrence();

        $this->actingAs($this->user)
            ->get(route('recorrencias.index'))
            ->assertOk()
            ->assertSee('Aluguel')
            ->assertDontSee('Condomínio');
    }

    public function test_index_can_filter_by_status(): void
    {
        $this->makeRecurrence();
        $this->makeRecurrence(['name' => 'Streaming', 'status' => 'paused']);

        $this->actingAs($this->user)
            ->get(route('recorrencias.index', ['status' => 'paused']))
            ->assertOk()
            ->assertSee('Streaming')
            ->assertDontSee('Aluguel');
    }

    public function test_edit_page_renders_recurrence_data(): void
    {
        $recurrence = $this->makeRecurrence();

        $this->actingAs($this->user)
            ->get(route('recorrencias.edit', ['id' => $recurrence->id]))
            ->assertOk()
            ->assertSee('Aluguel')
            ->assertSee('1500.00');
    }

    public function test_update_changes_recurrence_data_and_parses_value(): void
    {
        $recurrence = $this->makeRecurrence();

        $response = $this->actingAs($this->user)->put(route('recorrencias.update', ['id' => $recurrence->id]), [
            'name' => 'Aluguel Novo',
            'value' => '1.600,50',
            'category_id' => $this->category->id,
            'type' => 'saida',
            'frequency' => 'weekly',
            'interval' => 1,
            'note' => 'Negociado com o proprietário',
        ]);

        $response->assertRedirect(route('recorrencias.index'));

        $this->assertDatabaseHas('recurrences', [
            'id' => $recurrence->id,
            'name' => 'Aluguel Novo',
            'frequency' => 'weekly',
        ]);
        $this->assertSame('1600.50', $recurrence->refresh()->value);
    }

    public function test_update_rejects_invalid_value(): void
    {
        $recurrence = $this->makeRecurrence();

        $this->actingAs($this->user)
            ->put(route('recorrencias.update', ['id' => $recurrence->id]), [
                'name' => 'Aluguel',
                'value' => 'abc',
                'category_id' => $this->category->id,
                'type' => 'saida',
                'frequency' => 'monthly',
            ])
            ->assertSessionHasErrors('value');

        $this->assertSame('1500.00', $recurrence->refresh()->value);
    }

    public function test_update_rejects_zero_value(): void
    {
        $recurrence = $this->makeRecurrence();

        $this->actingAs($this->user)
            ->put(route('recorrencias.update', ['id' => $recurrence->id]), [
                'name' => 'Aluguel',
                'value' => '0,00',
                'category_id' => $this->category->id,
                'type' => 'saida',
                'frequency' => 'monthly',
            ])
            ->assertSessionHasErrors('value');
    }

    public function test_update_rejects_category_from_another_user(): void
    {
        $recurrence = $this->makeRecurrence();
        $otherCategory = Category::create([
            'name' => 'Transporte',
            'user_id' => $this->otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('recorrencias.update', ['id' => $recurrence->id]), [
                'name' => 'Aluguel',
                'value' => '1500,00',
                'category_id' => $otherCategory->id,
                'type' => 'saida',
                'frequency' => 'monthly',
            ])
            ->assertSessionHasErrors('category_id');
    }

    public function test_pause_sets_status_to_paused(): void
    {
        $recurrence = $this->makeRecurrence();

        $this->actingAs($this->user)
            ->post(route('recorrencias.pause', ['id' => $recurrence->id]))
            ->assertRedirect();

        $this->assertSame('paused', $recurrence->refresh()->status);
    }

    public function test_pause_rejects_when_not_active(): void
    {
        $recurrence = $this->makeRecurrence(['status' => 'paused']);

        $this->actingAs($this->user)
            ->post(route('recorrencias.pause', ['id' => $recurrence->id]))
            ->assertSessionHas('error');

        $this->assertSame('paused', $recurrence->refresh()->status);
    }

    public function test_resume_reactivates_and_generates_overdue_occurrences(): void
    {
        $recurrence = $this->makeRecurrence([
            'status' => 'paused',
            'next_run_date' => now()->subDays(5)->toDateString(),
        ]);

        $this->actingAs($this->user)
            ->post(route('recorrencias.resume', ['id' => $recurrence->id]))
            ->assertRedirect();

        $this->assertSame('active', $recurrence->refresh()->status);
        $this->assertDatabaseHas('contas', [
            'recurrence_id' => $recurrence->id,
            'user_id' => $this->user->id,
            'name' => 'Aluguel',
        ]);
    }

    public function test_resume_rejects_when_not_paused(): void
    {
        $recurrence = $this->makeRecurrence();

        $this->actingAs($this->user)
            ->post(route('recorrencias.resume', ['id' => $recurrence->id]))
            ->assertSessionHas('error');

        $this->assertSame('active', $recurrence->refresh()->status);
    }

    public function test_cancel_sets_status_to_canceled(): void
    {
        $recurrence = $this->makeRecurrence();

        $this->actingAs($this->user)
            ->post(route('recorrencias.cancel', ['id' => $recurrence->id]))
            ->assertRedirect();

        $this->assertSame('canceled', $recurrence->refresh()->status);
    }

    public function test_cancel_rejects_when_already_canceled(): void
    {
        $recurrence = $this->makeRecurrence(['status' => 'canceled']);

        $this->actingAs($this->user)
            ->post(route('recorrencias.cancel', ['id' => $recurrence->id]))
            ->assertSessionHas('error');
    }

    public function test_other_user_cannot_manage_a_recurrence(): void
    {
        $recurrence = $this->makeOtherRecurrence();

        // Payload válido (com categoria do próprio atacante) para passar pela
        // validação e provar que o isolamento é pelo ownership do registro
        $validPayload = [
            'name' => 'Hackeado',
            'value' => '10,00',
            'category_id' => $this->category->id,
            'type' => 'saida',
            'frequency' => 'monthly',
        ];

        $this->actingAs($this->user)->get(route('recorrencias.edit', ['id' => $recurrence->id]))->assertNotFound();
        $this->actingAs($this->user)->put(route('recorrencias.update', ['id' => $recurrence->id]), $validPayload)->assertNotFound();
        $this->actingAs($this->user)->post(route('recorrencias.pause', ['id' => $recurrence->id]))->assertNotFound();
        $this->actingAs($this->user)->post(route('recorrencias.resume', ['id' => $recurrence->id]))->assertNotFound();
        $this->actingAs($this->user)->post(route('recorrencias.cancel', ['id' => $recurrence->id]))->assertNotFound();

        $this->assertSame('active', $recurrence->refresh()->status);
        $this->assertSame('Condomínio', $recurrence->refresh()->name);
    }

    public function test_generate_now_processes_due_recurrences(): void
    {
        $recurrence = $this->makeRecurrence([
            'next_run_date' => now()->subDays(3)->toDateString(),
        ]);

        $this->actingAs($this->user)
            ->post(route('recorrencias.generate'))
            ->assertRedirect();

        $this->assertDatabaseHas('contas', [
            'recurrence_id' => $recurrence->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('recorrencias.index'))->assertRedirect(route('login'));
        $this->post(route('recorrencias.generate'))->assertRedirect(route('login'));
    }
}
