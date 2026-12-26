<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AppliesSearchFilters;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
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
            'member_id' => ['required', 'integer', 'exists:members,member_id'],
            'plan_id' => ['required', 'integer', 'exists:membership_plans,plan_id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);

        $subscription = Subscription::create($validated)->refresh();

        return response()->json(['data' => $subscription->load(['member', 'plan'])], 201);
    }

    public function show(int $id): JsonResponse
    {
        $subscription = Subscription::with(['member', 'plan'])->findOrFail($id);

        return response()->json(['data' => $subscription]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);

        $validated = $request->validate([
            'member_id' => ['sometimes', 'required', 'integer', 'exists:members,member_id'],
            'plan_id' => ['sometimes', 'required', 'integer', 'exists:membership_plans,plan_id'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);

        $subscription->update($validated);

        return response()->json(['data' => $subscription->fresh(['member', 'plan'])]);
    }

    public function destroy(int $id): JsonResponse
    {
        $subscription = Subscription::findOrFail($id);
        $subscription->delete();

        return response()->json(['message' => 'Subscription deleted successfully.']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Subscription::query()->with(['member', 'plan'])->orderBy('subscription_id');

        if ($request->filled('id')) {
            $query->where('subscription_id', $request->query('id'));
        }

        $this->applyExactFilters($query, $request, ['subscription_id', 'member_id', 'plan_id', 'start_date', 'end_date']);
        $this->applyLikeFilters($query, $request, ['status']);
        $this->applyKeywordSearch($query, $request, ['subscription_id', 'member_id', 'plan_id', 'status']);

        return $query;
    }
}
