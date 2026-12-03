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
     * List all voting sessions with vote counts (YES, NEUTRAL, NO) and current user's vote status.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $sessions = VotingSession::with(['voteRecords', 'candidateUser'])
            ->latest()
            ->get();

        $data = $sessions->map(function (VotingSession $session) use ($userId) {
            $records = $session->voteRecords;
            $hasVoted = $records->contains('user_id', $userId);

            return [
                'id' => $session->id,
                'title' => $session->title,
                'candidate_name' => $session->candidateUser?->name,
                'description' => $session->description,
                'deadline' => $session->deadline?->format('d F Y'),
                'has_voted' => $hasVoted,
                'total_votes' => $records->count(),
                'yes_votes' => $records->where('vote_choice', 'YES')->count(),
                'neutral_votes' => $records->where('vote_choice', 'NEUTRAL')->count(),
                'no_votes' => $records->where('vote_choice', 'NO')->count(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ], Response::HTTP_OK);
    }

    /**
     * Cast or update the authenticated user's vote ('YES', 'NEUTRAL', or 'NO') for a voting session.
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
            'vote' => ['required', 'string', 'in:YES,NEUTRAL,NO'],
        ]);

        $record = VoteRecord::updateOrCreate(
            [
                'voting_session_id' => $session->id,
                'user_id' => $request->user()->id,
            ],
            [
                'vote_choice' => $validated['vote'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Vote recorded successfully.',
            'data' => [
                'voting_session_id' => $record->voting_session_id,
                'user_id' => $record->user_id,
                'vote' => $record->vote_choice,
            ],
        ], Response::HTTP_OK);
    }
}
