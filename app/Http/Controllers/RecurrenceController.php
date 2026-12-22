<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurrenceRequest;
use App\Models\Category;
use App\Models\Recurrence;
use App\Services\RecurrenceService;
use App\Support\Money;
use Illuminate\Http\Request;

class RecurrenceController extends Controller
{
    public function index(Request $request)
    {
        $recurrences = Recurrence::where('user_id', auth()->id())
            ->with('category')
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'paused' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderBy('next_run_date')
            ->paginate(10)
            ->withQueryString();

        $counts = Recurrence::where('user_id', auth()->id())
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('recurrences.index', [
            'recurrences' => $recurrences,
            'counts' => $counts,
            'statusFilter' => $request->input('status'),
        ]);
    }

    public function edit($id)
    {
        $recurrence = Recurrence::where('user_id', auth()->id())->with('category')->findOrFail($id);

        $categorys = Category::where('user_id', auth()->id())->orderBy('name', 'asc')->get();

        return view('recurrences.edit', [
            'recurrence' => $recurrence,
            'categorys' => $categorys,
        ]);
    }

    public function update(RecurrenceRequest $request, $id)
    {
        $recurrence = Recurrence::where('user_id', auth()->id())->findOrFail($id);

        $data = $request->validated();
        $data['value'] = Money::parse($request->input('value')) ?? $recurrence->value;
        $data['interval'] = $request->input('interval', 1);

        $recurrence->update($data);

        return redirect()->route('recorrencias.index')
            ->with('success', 'Recorrência atualizada com sucesso! A próxima data será recalculada com a nova regra.');
    }

    public function pause($id)
    {
        $recurrence = Recurrence::where('user_id', auth()->id())->findOrFail($id);

        if ($recurrence->status !== 'active') {
            return back()->with('error', 'Apenas recorrências ativas podem ser pausadas.');
        }

        $recurrence->update(['status' => 'paused']);

        return back()->with('success', 'Recorrência pausada. Novos lançamentos não serão gerados até você retomar.');
    }

    public function resume($id, RecurrenceService $recurrenceService)
    {
        $recurrence = Recurrence::where('user_id', auth()->id())->findOrFail($id);

        if ($recurrence->status !== 'paused') {
            return back()->with('error', 'Apenas recorrências pausadas podem ser retomadas.');
        }

        $recurrence->update(['status' => 'active']);

        // Gera imediatamente as ocorrências que venceram durante a pausa
        $recurrenceService->processRecurrence($recurrence, now()->endOfMonth()->toDateString());

        return back()->with('success', 'Recorrência retomada com sucesso!');
    }

    public function cancel($id, RecurrenceService $recurrenceService)
    {
        $recurrence = Recurrence::where('user_id', auth()->id())->findOrFail($id);

        if (in_array($recurrence->status, ['canceled', 'completed'])) {
            return back()->with('error', 'Esta recorrência já está finalizada.');
        }

        $recurrenceService->cancelRecurrence($recurrence);

        return back()->with('success', 'Recorrência cancelada. Os lançamentos existentes foram mantidos.');
    }

    public function generateNow(RecurrenceService $recurrenceService)
    {
        $count = $recurrenceService->processForUser(auth()->user());

        return back()->with('success', "Verificação concluída: {$count} recorrência(s) geraram novos lançamentos.");
    }
}
