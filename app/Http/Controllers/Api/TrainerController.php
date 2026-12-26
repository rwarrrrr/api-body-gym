<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AppliesSearchFilters;
use App\Http\Controllers\Controller;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrainerController extends Controller
{
    use AppliesSearchFilters;

    public function index(Request $request): JsonResponse
    {
        return $this->respondCollection($this->filteredQuery($request), $request);
    }

    public function search(Request $request): JsonResponse
    {
        return $this->respondCollection($this->filteredQuery($request), $request);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'specialty' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:trainers,phone'],
            'hire_date' => ['nullable', 'date'],
        ]);

        $trainer = Trainer::create($validated)->refresh();

        return response()->json(['data' => $trainer], 201);
    }

    public function show(int $id): JsonResponse
    {
        $trainer = Trainer::findOrFail($id);

        return response()->json(['data' => $trainer]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $trainer = Trainer::findOrFail($id);

        $validated = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'max:100'],
            'specialty' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', "unique:trainers,phone,{$trainer->trainer_id},trainer_id"],
            'hire_date' => ['nullable', 'date'],
        ]);

        $trainer->update($validated);

        return response()->json(['data' => $trainer->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $trainer = Trainer::findOrFail($id);
        $trainer->delete();

        return response()->json(['message' => 'Trainer deleted successfully.']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Trainer::query()->orderBy('trainer_id');

        if ($request->filled('id')) {
            $query->where('trainer_id', $request->query('id'));
        }

        $this->applyExactFilters($query, $request, ['trainer_id', 'hire_date']);
        $this->applyLikeFilters($query, $request, ['full_name', 'specialty', 'phone']);
        $this->applyKeywordSearch($query, $request, ['trainer_id', 'full_name', 'specialty', 'phone']);

        return $query;
    }
}
