<?php

namespace App\Http\Controllers;

use App\Models\Conta;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = auth()->user();

        $dataInicio = $request->filled('data_inicio') ? $request->data_inicio : Carbon::now()->startOfMonth()->toDateString();
        $dataFim = $request->filled('data_fim') ? $request->data_fim : Carbon::now()->endOfMonth()->toDateString();

        // Agregação no banco (uma query) em vez de carregar e somar em PHP
        $periodo = Conta::where('user_id', $user->id)
            ->where('maturity', '>=', Carbon::parse($dataInicio)->toDateString())
            ->where('maturity', '<=', Carbon::parse($dataFim)->toDateString())
            ->selectRaw("
                COALESCE(SUM(CASE WHEN situation = 'paid' THEN value ELSE 0 END), 0) AS pagas_valor,
                COALESCE(SUM(CASE WHEN situation = 'paid' THEN 1 ELSE 0 END), 0) AS pagas_quantidade,
                COALESCE(SUM(CASE WHEN situation = 'pending' THEN value ELSE 0 END), 0) AS pendentes_valor,
                COALESCE(SUM(CASE WHEN situation = 'pending' THEN 1 ELSE 0 END), 0) AS pendentes_quantidade,
                COALESCE(SUM(CASE WHEN situation = 'canceled' THEN value ELSE 0 END), 0) AS canceladas_valor,
                COALESCE(SUM(CASE WHEN situation = 'canceled' THEN 1 ELSE 0 END), 0) AS canceladas_quantidade,
                COALESCE(SUM(CASE WHEN type = 'entrada' THEN value ELSE 0 END), 0) AS entrada_valor,
                COALESCE(SUM(CASE WHEN type = 'entrada' THEN 1 ELSE 0 END), 0) AS entrada_quantidade,
                COALESCE(SUM(CASE WHEN type = 'saida' THEN value ELSE 0 END), 0) AS saida_valor,
                COALESCE(SUM(CASE WHEN type = 'saida' THEN 1 ELSE 0 END), 0) AS saida_quantidade,
                COALESCE(SUM(value), 0) AS total_valor,
                COUNT(*) AS total_quantidade
            ")
            ->first();

        $contasEntradaValor = $periodo->entrada_valor;
        $contasSaidaValor = $periodo->saida_valor;
        $MyTotal = ($contasEntradaValor - $contasSaidaValor);

        // --- Visão de Futuro / Próximos 30 dias ---
        $today = Carbon::today();
        $next30Days = (clone $today)->addDays(30);

        $futureTotals = Conta::where('user_id', $user->id)
            ->where('situation', 'pending')
            ->whereDate('maturity', '>=', $today)
            ->whereDate('maturity', '<=', $next30Days)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'entrada' THEN value ELSE 0 END), 0) AS entrada_valor,
                COALESCE(SUM(CASE WHEN type = 'saida' THEN value ELSE 0 END), 0) AS saida_valor
            ")
            ->first();

        $futureEntradasValor = $futureTotals->entrada_valor;
        $futureSaidasValor = $futureTotals->saida_valor;
        $futureSaldoProjetado = $futureEntradasValor - $futureSaidasValor;

        // Vencidos pendentes
        $overdueContas = Conta::where('user_id', $user->id)
            ->where('situation', '!=', 'paid')
            ->whereDate('maturity', '<', $today)
            ->orderBy('maturity')
            ->get();
        $overdueValor = $overdueContas->sum('value');
        $overdueCount = $overdueContas->count();

        // Vencendo hoje
        $dueTodayContas = Conta::where('user_id', $user->id)
            ->where('situation', '!=', 'paid')
            ->whereDate('maturity', '=', $today)
            ->get();

        // Vencendo nos próximos 7 dias (excluindo hoje)
        $next7Days = (clone $today)->addDays(7);
        $upcoming7DaysContas = Conta::where('user_id', $user->id)
            ->where('situation', '!=', 'paid')
            ->whereDate('maturity', '>', $today)
            ->whereDate('maturity', '<=', $next7Days)
            ->orderBy('maturity')
            ->get();

        // Despesas por categoria no período (saídas não canceladas)
        $expensesQuery = Conta::where('user_id', $user->id)
            ->where('type', 'saida')
            ->where('situation', '!=', 'canceled')
            ->where('maturity', '>=', $dataInicio)
            ->where('maturity', '<=', $dataFim);

        $totalExpensesPeriod = (float) (clone $expensesQuery)->toBase()->sum('value');

        $topExpenses = (clone $expensesQuery)
            ->selectRaw('category_id, SUM(value) as total')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->load('category');

        $expensesByCategory = $topExpenses
            ->map(fn (Conta $item) => [
                'name' => $item->category?->name ?? 'Sem categoria',
                'total' => (float) $item->total,
            ]);

        $topExpensesSum = $topExpenses->sum('total');
        if ($topExpenses->count() === 6 && $totalExpensesPeriod - $topExpensesSum > 0.005) {
            $expensesByCategory->push([
                'name' => 'Outros',
                'total' => round($totalExpensesPeriod - $topExpensesSum, 2),
            ]);
        }

        // Fluxo de caixa dos últimos 6 meses (incluindo o atual)
        $flowMonths = collect(range(5, 0))->map(fn (int $i) => Carbon::now()->subMonths($i));
        $flowStart = $flowMonths->first()->copy()->startOfMonth();

        $flowContas = Conta::where('user_id', $user->id)
            ->where('situation', '!=', 'canceled')
            ->where('maturity', '>=', $flowStart->toDateString())
            ->where('maturity', '<=', Carbon::now()->endOfMonth()->toDateString())
            ->get(['maturity', 'type', 'value']);

        $monthLabels = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

        $cashFlow = $flowMonths->map(function (Carbon $month) use ($flowContas, $monthLabels) {
            $monthContas = $flowContas->filter(
                fn (Conta $conta) => $conta->maturity->year === $month->year
                    && $conta->maturity->month === $month->month
            );

            return [
                'label' => $monthLabels[$month->month - 1],
                'entradas' => (float) $monthContas->where('type', 'entrada')->sum('value'),
                'saidas' => (float) $monthContas->where('type', 'saida')->sum('value'),
            ];
        });

        // Navegação mês a mês preservando o período selecionado
        $navPrev = route('dashboard', [
            'data_inicio' => Carbon::parse($dataInicio)->subMonthNoOverflow()->toDateString(),
            'data_fim' => Carbon::parse($dataFim)->subMonthNoOverflow()->toDateString(),
        ]);
        $navNext = route('dashboard', [
            'data_inicio' => Carbon::parse($dataInicio)->addMonthNoOverflow()->toDateString(),
            'data_fim' => Carbon::parse($dataFim)->addMonthNoOverflow()->toDateString(),
        ]);

        return view('dashboard', [
            'expensesByCategory' => $expensesByCategory,
            'cashFlow' => $cashFlow,
            'navPrev' => $navPrev,
            'navNext' => $navNext,
            'contasPagasValor' => $periodo->pagas_valor,
            'contasPagasQuantidade' => $periodo->pagas_quantidade,
            'contasPendentesValor' => $periodo->pendentes_valor,
            'contasPendentesQuantidade' => $periodo->pendentes_quantidade,
            'contasCanceladasValor' => $periodo->canceladas_valor,
            'contasCanceladasQuantidade' => $periodo->canceladas_quantidade,
            'contasEntradaValor' => $contasEntradaValor,
            'contasEntradaQuantidade' => $periodo->entrada_quantidade,
            'contasSaidaValor' => $contasSaidaValor,
            'contasSaidaQuantidade' => $periodo->saida_quantidade,
            'MyTotal' => $MyTotal,
            'total' => $periodo->total_valor,
            'totalquantidade' => $periodo->total_quantidade,
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
            // Futuro & Compromissos
            'futureEntradasValor' => $futureEntradasValor,
            'futureSaidasValor' => $futureSaidasValor,
            'futureSaldoProjetado' => $futureSaldoProjetado,
            'overdueContas' => $overdueContas,
            'overdueValor' => $overdueValor,
            'overdueCount' => $overdueCount,
            'dueTodayContas' => $dueTodayContas,
            'upcoming7DaysContas' => $upcoming7DaysContas,
        ]);
    }
}
