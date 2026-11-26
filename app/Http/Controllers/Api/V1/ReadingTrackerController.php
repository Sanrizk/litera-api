<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReadingProgress\SyncProgressRequest;
use App\Http\Resources\ReadingProgressResource;
use App\Models\ReadingProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReadingTrackerController extends Controller
{
    /**
     * Get user's reading list/shelf grouped by status.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $progressList = ReadingProgress::with(['book'])
            ->where('user_id', $userId)
            ->latest('updated_at')
            ->get();

        $reading = $progressList->where('status', ReadingProgress::STATUS_READING)->values();
        $finished = $progressList->where('status', ReadingProgress::STATUS_FINISHED)->values();
        $onHold = $progressList->where('status', ReadingProgress::STATUS_ON_HOLD)->values();

        return response()->json([
            'success' => true,
            'message' => 'Reading tracker list fetched successfully.',
            'data' => [
                'reading' => ReadingProgressResource::collection($reading),
                'finished' => ReadingProgressResource::collection($finished),
                'on_hold' => ReadingProgressResource::collection($onHold),
                'all' => ReadingProgressResource::collection($progressList),
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Sync or upsert reading progress.
     */
    public function sync(SyncProgressRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = $request->user()->id;

        $progress = ReadingProgress::updateOrCreate(
            [
                'user_id' => $userId,
                'book_id' => $validated['book_id'],
            ],
            [
                'last_page' => $validated['last_page'],
                'percentage' => $validated['percentage'],
                'status' => $validated['status'],
            ]
        );

        $progress->load('book');

        return response()->json([
            'success' => true,
            'message' => 'Reading progress synchronized successfully.',
            'data' => new ReadingProgressResource($progress),
        ], Response::HTTP_OK);
    }
}
