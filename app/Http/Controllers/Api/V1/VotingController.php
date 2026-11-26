<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\VoteRecord;
use App\Models\VotingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VotingController extends Controller
{
    /**
     * List all voting sessions (active and past) with vote tallies and current user's vote.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $sessions = VotingSession::with('voteRecords')
            ->latest()
            ->get();

        $data = $sessions->map(function (VotingSession $session) use ($userId) {
            $records = $session->voteRecords;
            $userRecord = $records->firstWhere('user_id', $userId);

            return [
                'id' => $session->id,
                'title' => $session->title,
                'description' => $session->description,
                'deadline' => $session->deadline?->toISOString(),
                'is_active' => (bool) $session->is_active,
                'total_votes' => $records->count(),
                'candidate_votes' => $records->where('vote', 'YES')->count(),
                'has_voted' => $userRecord !== null,
                'user_vote' => $userRecord?->vote,
                'created_at' => $session->created_at?->toISOString(),
                'updated_at' => $session->updated_at?->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Voting sessions retrieved successfully.',
            'data' => $data,
        ], Response::HTTP_OK);
    }

    /**
     * Cast or update the authenticated user's vote ('YES' or 'NO') for a voting session.
     */
    public function vote(Request $request, int $id): JsonResponse
    {
        $session = VotingSession::find($id);

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Voting session not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        if (! $session->is_active || ($session->deadline && $session->deadline->isPast())) {
            return response()->json([
                'success' => false,
                'message' => 'Voting session is closed.',
                'data' => null,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validate([
            'vote' => ['required', 'string', 'in:YES,NO'],
        ]);

        $record = VoteRecord::updateOrCreate(
            [
                'voting_session_id' => $session->id,
                'user_id' => $request->user()->id,
            ],
            [
                'vote' => $validated['vote'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Vote recorded successfully.',
            'data' => [
                'voting_session_id' => $record->voting_session_id,
                'user_id' => $record->user_id,
                'vote' => $record->vote,
            ],
        ], Response::HTTP_OK);
    }
}
