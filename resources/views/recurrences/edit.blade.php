@extends('layouts.app')

@section('title', 'Editar recorrência')

@section('content')
    <div class="w-full">
        <div class="flex flex-wrap justify-center gap-3">
            <div class="w-full">
                <div class="page-hero mb-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="metric-label mb-2">Financeiro</div>
                            <h1 class="page-title mb-1">Editar recorrência</h1>
                            <p class="page-subtitle">Ajuste a regra que gera lançamentos automáticos. Os lançamentos já criados não são alterados.</p>
                        </div>
                        <a href="{{ route('recorrencias.index') }}" class="action-button action-button-outline-secondary">
                            <x-svg.arrow-left class="size-4 me-1" /> Voltar
                        </a>
                    </div>
                </div>

                <div class="section-card form-surface w-full rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="form-card-body">
                        <x-alert />

                        <form action="{{ route('recorrencias.update', ['id' => $recurrence->id]) }}" method="post"
                            class="form-grid">
                            @csrf
                            @method('PUT')

                            <div class="form-section">
                                <div class="form-section-title">Dados da recorrência</div>
                                <div class="form-section-desc">Esses dados alimentam os próximos lançamentos gerados automaticamente.</div>

                                <div class="grid grid-cols-1 justify-center gap-3 md:grid-cols-12">
                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-6 lg:col-start-2">
                                        <label for="name" class="field-label">Nome <span
                                                class="text-error-700 dark:text-error-400">*</span></label>
                                        <input type="text" class="field-control" id="name" name="name"
                                            value="{{ old('name', $recurrence->name) }}" placeholder="Ex: Aluguel">
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-2 lg:col-start-9">
                                        <label for="value" class="field-label">Valor <span
                                                class="text-error-700 dark:text-error-400">*</span></label>
                                        <input type="text" class="field-control" id="value" name="value"
                                            value="{{ old('value', $recurrence->value) }}" placeholder="0,00">
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-2 lg:col-start-2">
                                        <label for="type" class="field-label">Tipo <span
                                                class="text-error-700 dark:text-error-400">*</span></label>
                                        <select class="field-select" id="type" name="type">
                                            <option value="saida" {{ old('type', $recurrence->type) == 'saida' ? 'selected' : '' }}>Saída</option>
                                            <option value="entrada" {{ old('type', $recurrence->type) == 'entrada' ? 'selected' : '' }}>Entrada</option>
                                        </select>
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-4">
                                        <label for="category_id" class="field-label">Categoria <span
                                                class="text-error-700 dark:text-error-400">*</span></label>
                                        <select class="field-select" id="category_id" name="category_id">
                                            @foreach ($categorys as $category)
                                                <option value="{{ $category->id }}"
                                                    {{ old('category_id', $recurrence->category_id) == $category->id ? 'selected' : '' }}>
                                                    {{ $category->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-4">
                                        <label for="note" class="field-label">Observação</label>
                                        <input type="text" class="field-control" id="note" name="note"
                                            value="{{ old('note', $recurrence->note) }}" placeholder="Opcional">
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <div class="form-section-title">Regra de repetição</div>
                                <div class="form-section-desc">
                                    Início em {{ $recurrence->start_date->format('d/m/Y') }} (dia {{ $recurrence->anchor_day }}).
                                    Ao alterar frequência ou intervalo, a próxima data será recalculada com a nova regra.
                                </div>

                                <div class="grid grid-cols-1 justify-center gap-3 md:grid-cols-12">
                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-4 lg:col-start-2">
                                        <label for="recurrence_type" class="field-label">Frequência <span
                                                class="text-error-700 dark:text-error-400">*</span></label>
                                        <select class="field-select" id="recurrence_type" name="frequency">
                                            <option value="monthly" {{ old('frequency', $recurrence->frequency) == 'monthly' ? 'selected' : '' }}>Mensal</option>
                                            <option value="weekly" {{ old('frequency', $recurrence->frequency) == 'weekly' ? 'selected' : '' }}>Semanal</option>
                                            <option value="biweekly" {{ old('frequency', $recurrence->frequency) == 'biweekly' ? 'selected' : '' }}>Quinzenal (a cada 15 dias)</option>
                                            <option value="yearly" {{ old('frequency', $recurrence->frequency) == 'yearly' ? 'selected' : '' }}>Anual</option>
                                            <option value="custom" {{ old('frequency', $recurrence->frequency) == 'custom' ? 'selected' : '' }}>A cada X dias</option>
                                        </select>
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-4 {{ old('frequency', $recurrence->frequency) == 'custom' ? '' : 'hidden' }}"
                                        id="customIntervalDiv">
                                        <label for="recurrence_interval" class="field-label">Intervalo em dias <span
                                                class="text-error-700 dark:text-error-400">*</span></label>
                                        <div class="flex w-full items-stretch">
                                            <span
                                                class="inline-flex shrink-0 items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 px-3 text-gray-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">A
                                                cada</span>
                                            <input type="number" min="1" max="365" class="field-control min-w-0 flex-1 rounded-none"
                                                id="recurrence_interval" name="interval"
                                                value="{{ old('interval', $recurrence->interval) }}">
                                            <span
                                                class="inline-flex shrink-0 items-center rounded-r-lg border border-l-0 border-gray-300 bg-gray-50 px-3 text-gray-600 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300">dias</span>
                                        </div>
                                        <div class="form-help">Ex: 3 dias, 10 dias, 45 dias...</div>
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-4" id="recurrenceEndDateDiv">
                                        <label for="recurrence_end_date" class="field-label">Até (Data limite)</label>
                                        <input type="date" class="field-control" id="recurrence_end_date"
                                            name="end_date"
                                            value="{{ old('end_date', $recurrence->end_date?->format('Y-m-d')) }}">
                                        <div class="form-help">Opcional. Deixe em branco para tempo indeterminado.</div>
                                    </div>

                                    <div class="md:col-span-10 md:col-start-2 lg:col-span-4" id="recurrenceMaxDiv">
                                        <label for="recurrence_max_occurrences" class="field-label">Limite de ocorrências</label>
                                        <input type="number" min="1" max="365" class="field-control"
                                            id="recurrence_max_occurrences" name="max_occurrences"
                                            value="{{ old('max_occurrences', $recurrence->max_occurrences) }}" placeholder="Ex: 12">
                                        <div class="form-help">Opcional. Exemplo: 12 ocorrências.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="action-button action-button-primary px-4">Salvar alterações</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection