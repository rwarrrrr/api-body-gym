<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\AppliesSearchFilters;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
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
            'check_in' => ['nullable', 'date'],
            'check_out' => ['nullable', 'date', 'after_or_equal:check_in'],
        ]);

        $attendance = Attendance::create($validated)->refresh();

        return response()->json(['data' => $attendance->load('member')], 201);
    }

    public function show(int $id): JsonResponse
    {
        $attendance = Attendance::with('member')->findOrFail($id);

        return response()->json(['data' => $attendance]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);

        $validated = $request->validate([
            'member_id' => ['sometimes', 'required', 'integer', 'exists:members,member_id'],
            'check_in' => ['nullable', 'date'],
            'check_out' => ['nullable', 'date'],
        ]);

        $attendance->update($validated);

        return response()->json(['data' => $attendance->fresh('member')]);
    }

    public function destroy(int $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->delete();

        return response()->json(['message' => 'Attendance deleted successfully.']);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Attendance::query()->with('member')->orderBy('attendance_id');

        if ($request->filled('id')) {
            $query->where('attendance_id', $request->query('id'));
        }

        $this->applyExactFilters($query, $request, ['attendance_id', 'member_id']);

        if ($request->filled('check_in_date')) {
            $query->whereDate('check_in', $request->query('check_in_date'));
        }

        if ($request->filled('check_out_date')) {
            $query->whereDate('check_out', $request->query('check_out_date'));
        }

        $this->applyKeywordSearch($query, $request, ['attendance_id', 'member_id', 'check_in', 'check_out']);

        return $query;
    }
}
