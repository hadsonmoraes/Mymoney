@extends('layouts.app')

@section('title', 'Recorrências')

@section('content')
    <div class="w-full">
        <div class="flex flex-wrap justify-center gap-3">
            <div class="w-full">

                <div class="page-hero mb-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="metric-label mb-2">Financeiro</div>
                            <h1 class="page-title mb-1">Recorrências</h1>
                            <p class="page-subtitle">Gerencie as regras que geram lançamentos automáticos: pause, retome, cancele ou edite.</p>
                        </div>
                        <form action="{{ route('recorrencias.generate') }}" method="post">
                            @csrf
                            <button type="submit" class="action-button action-button-primary">
                                <x-svg.time class="size-4 me-1" /> Gerar lançamentos agora
                            </button>
                        </form>
                    </div>
                </div>

                @php
                    $statusAtual = $statusFilter ?? '';
                    $filtros = [
                        '' => ['label' => 'Todas', 'total' => $counts->sum()],
                        'active' => ['label' => 'Ativas', 'total' => $counts->get('active', 0)],
                        'paused' => ['label' => 'Pausadas', 'total' => $counts->get('paused', 0)],
                        'completed' => ['label' => 'Concluídas', 'total' => $counts->get('completed', 0)],
                        'canceled' => ['label' => 'Canceladas', 'total' => $counts->get('canceled', 0)],
                    ];
                @endphp

                <div class="mb-3 flex flex-wrap items-center gap-2">
                    @foreach ($filtros as $valor => $filtro)
                        <a href="{{ route('recorrencias.index', $valor !== '' ? ['status' => $valor] : []) }}"
                            class="status-badge border {{ $statusAtual === $valor
                                ? 'bg-brand-600 text-white border-brand-600'
                                : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 dark:hover:bg-gray-700' }}">
                            {{ $filtro['label'] }} ({{ $filtro['total'] }})
                        </a>
                    @endforeach
                </div>

                <div class="section-card min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="p-5">

                        <x-alert />
                        <div class="w-full overflow-x-auto">
                            <table class="data-table align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col">Nome</th>
                                        <th scope="col">Valor</th>
                                        <th scope="col">Tipo</th>
                                        <th scope="col">Frequência</th>
                                        <th scope="col">Próxima execução</th>
                                        <th scope="col">Geradas</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recurrences as $recurrence)
                                        @php
                                            $statusClasses = match ($recurrence->status) {
                                                'active' => 'bg-success-600 text-white dark:bg-success-500/15 dark:text-success-300',
                                                'paused' => 'bg-warning-600 text-white dark:bg-warning-500/15 dark:text-warning-300',
                                                'completed' => 'bg-gray-500 text-white dark:bg-gray-500/20 dark:text-gray-300',
                                                default => 'bg-error-600 text-white dark:bg-error-500/15 dark:text-error-300',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="align-middle">
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <span class="font-medium">{{ $recurrence->name }}</span>
                                                    @if ($recurrence->category)
                                                        <span class="status-badge bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 border"
                                                            title="Categoria">
                                                            {{ $recurrence->category->name }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="align-middle">
                                                <span class="font-semibold">R$ {{ number_format((float) $recurrence->value, 2, ',', '.') }}</span>
                                            </td>
                                            <td class="align-middle">
                                                <span @class([
                                                    'inline-flex items-center gap-1 whitespace-nowrap',
                                                    'text-success-700 dark:text-success-400' => $recurrence->type == 'entrada',
                                                    'text-error-700 dark:text-error-400' => $recurrence->type != 'entrada',
                                                ])>
                                                    @if ($recurrence->type == 'entrada')
                                                        <x-svg.arrow-up class="size-4 shrink-0" /> Entrada
                                                    @else
                                                        <x-svg.arrow-down class="size-4 shrink-0" /> Saída
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="align-middle">{{ $recurrence->frequency_label }}</td>
                                            <td class="align-middle">
                                                @if (in_array($recurrence->status, ['active', 'paused']))
                                                    @if ($recurrence->status === 'active' && $recurrence->next_run_date->lt(now()))
                                                        <span class="text-error-700 dark:text-error-400 font-medium"
                                                            title="Data atrasada — use Gerar lançamentos agora">
                                                            {{ $recurrence->next_run_date->format('d/m/Y') }}
                                                        </span>
                                                    @else
                                                        {{ $recurrence->next_run_date->format('d/m/Y') }}
                                                    @endif
                                                @else
                                                    <span class="text-gray-400 dark:text-gray-500">—</span>
                                                @endif
                                            </td>
                                            <td class="align-middle">
                                                {{ $recurrence->occurrences_count }}{{ $recurrence->max_occurrences ? ' / ' . $recurrence->max_occurrences : '' }}
                                            </td>
                                            <td class="align-middle">
                                                <span class="status-badge {{ $statusClasses }}">{{ $recurrence->status_label }}</span>
                                            </td>
                                            <td class="text-center">
                                                <div class="flex items-center justify-center gap-1">
                                                    <a href="{{ route('recorrencias.edit', ['id' => $recurrence->id]) }}"
                                                        class="action-button action-button-outline-secondary action-button-sm" title="Editar">Editar</a>

                                                    @if ($recurrence->status === 'active')
                                                        <form action="{{ route('recorrencias.pause', ['id' => $recurrence->id]) }}" method="post"
                                                            class="inline">
                                                            @csrf
                                                            <button type="submit" class="action-button action-button-outline-warning action-button-sm"
                                                                title="Pausar">Pausar</button>
                                                        </form>
                                                    @elseif ($recurrence->status === 'paused')
                                                        <form action="{{ route('recorrencias.resume', ['id' => $recurrence->id]) }}" method="post"
                                                            class="inline">
                                                            @csrf
                                                            <button type="submit" class="action-button action-button-outline-primary action-button-sm"
                                                                title="Retomar">Retomar</button>
                                                        </form>
                                                    @endif

                                                    @if (!in_array($recurrence->status, ['canceled', 'completed']))
                                                        <button type="button"
                                                            class="action-button action-button-outline-danger action-button-sm"
                                                            data-url="{{ route('recorrencias.cancel', ['id' => $recurrence->id]) }}"
                                                            data-title="Cancelar recorrência?"
                                                            data-message="Novos lançamentos <strong>não</strong> serão gerados automaticamente para esta regra. Os lançamentos já registrados serão mantidos."
                                                            data-confirm-text="Sim, cancelar!"
                                                            data-confirm-color="#ffc107"
                                                            onclick="confirmarAcaoSimples(this)"
                                                            title="Cancelar recorrência">Cancelar</button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach

                                    @if (count($recurrences) == 0)
                                        <tr>
                                            <td colspan="8">
                                                <div class="empty-state">
                                                    <div class="icon"><x-svg.time class="size-6" /></div>
                                                    <div class="font-semibold text-gray-800 dark:text-gray-200">Nenhuma recorrência encontrada</div>
                                                    <div>Ao criar ou editar uma conta, escolha um tipo de recorrência para gerar lançamentos automáticos.</div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif

                                </tbody>

                            </table>
                        </div>
                        {{ $recurrences->onEachSide(0)->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
