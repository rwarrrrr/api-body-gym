<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AppliesSearchFilters;
use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipPlanController extends Controller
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
            'plan_name' => ['required', 'string', 'max:50'],
            'duration_months' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $plan = MembershipPlan::create($validated)->refresh();

        return response()->json(['data' => $plan], 201);
    }

    public function show(int $id): JsonResponse
    {
        $plan = MembershipPlan::findOrFail($id);

        return response()->json(['data' => $plan]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $plan = MembershipPlan::findOrFail($id);

        $validated = $request->validate([
            'plan_name' => ['sometimes', 'required', 'string', 'max:50'],
            'duration_months' => ['sometimes', 'required', 'integer', 'min:1'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $plan->update($validated);

        return response()->json(['data' => $plan->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $plan = MembershipPlan::findOrFail($id);
        $plan->delete();

        return response()->json(['message' => 'Membership plan deleted successfully.']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = MembershipPlan::query()->orderBy('plan_id');

        if ($request->filled('id')) {
            $query->where('plan_id', $request->query('id'));
        }

        $this->applyExactFilters($query, $request, ['plan_id', 'duration_months', 'price']);
        $this->applyLikeFilters($query, $request, ['plan_name', 'description']);
        $this->applyKeywordSearch($query, $request, ['plan_id', 'plan_name', 'description']);

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->query('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->query('max_price'));
        }

        return $query;
    }
}
