<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AppliesSearchFilters;
use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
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

    public function withSubscriptions(Request $request): JsonResponse
    {
        $query = $this->filteredQuery($request)->with(['trainer', 'subscriptions.plan']);

        if ($request->filled('status')) {
            $status = mb_strtolower((string) $request->query('status'));
            $query->whereHas('subscriptions', function (Builder $subQuery) use ($status): void {
                $subQuery->whereRaw('LOWER(status) = ?', [$status]);
            });
        }

        return $this->respondCollection($query, $request);
    }

    public function subscriptions(int $id): JsonResponse
    {
        $member = Member::with(['trainer', 'subscriptions.plan'])->findOrFail($id);

        return response()->json(['data' => $member]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:members,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'join_date' => ['nullable', 'date'],
            'trainer_id' => ['nullable', 'integer', 'exists:trainers,trainer_id'],
        ]);

        $member = Member::create($validated)->refresh();

        return response()->json(['data' => $member], 201);
    }

    public function show(int $id): JsonResponse
    {
        $member = Member::with('trainer')->findOrFail($id);

        return response()->json(['data' => $member]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $member = Member::findOrFail($id);

        $validated = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:100', "unique:members,email,{$member->member_id},member_id"],
            'phone' => ['nullable', 'string', 'max:20'],
            'join_date' => ['nullable', 'date'],
            'trainer_id' => ['nullable', 'integer', 'exists:trainers,trainer_id'],
        ]);

        $member->update($validated);

        return response()->json(['data' => $member->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $member = Member::findOrFail($id);
        $member->delete();

        return response()->json(['message' => 'Member deleted successfully.']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Member::query()->orderBy('member_id');

        if ($request->filled('id')) {
            $query->where('member_id', $request->query('id'));
        }

        $this->applyExactFilters($query, $request, ['member_id', 'trainer_id', 'join_date']);
        $this->applyLikeFilters($query, $request, ['full_name', 'email', 'phone']);
        $this->applyKeywordSearch($query, $request, ['member_id', 'full_name', 'email', 'phone']);

        return $query;
    }
}
