<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerateBookRequest;
use App\Http\Requests\Admin\StoreVotingSessionRequest;
use App\Http\Resources\BookResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\VotingSessionResource;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use App\Models\VotingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
    /**
     * List all pending books waiting for moderation.
     */
    public function pendingBooks(Request $request): JsonResponse
    {
        $books = Book::pending()
            ->with(['user'])
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Pending books retrieved successfully.',
            'data' => BookResource::collection($books)->response()->getData(true),
        ], Response::HTTP_OK);
    }

    /**
     * Moderate (Approve or Reject) a book upload.
     */
    public function moderateBook(ModerateBookRequest $request, int $id): JsonResponse
    {
        $book = Book::find($id);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validated();

        $book->update([
            'status' => $validated['status'],
            'rejection_note' => $validated['status'] === Book::STATUS_REJECTED ? ($validated['rejection_note'] ?? null) : null,
        ]);

        $book->load('user');

        return response()->json([
            'success' => true,
            'message' => "Book status successfully updated to '{$book->status}'.",
            'data' => new BookResource($book),
        ], Response::HTTP_OK);
    }

    /**
     * Get all non-admin community members.
     */
    public function getMembers(): JsonResponse
    {
        $users = User::where('role', '!=', User::ROLE_ADMIN)
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Members fetched successfully.',
            'data' => $users,
        ], Response::HTTP_OK);
    }

    /**
     * Get non-admin users eligible to be candidates in a voting session.
     */
    public function getEligibleCandidates(): JsonResponse
    {
        $candidates = User::where('role', '!=', User::ROLE_ADMIN)
            ->select(['id', 'name', 'email', 'role'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $candidates,
        ], Response::HTTP_OK);
    }

    /**
     * Create a new voting session for a non-admin candidate.
     */
    public function createVotingSession(StoreVotingSessionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $session = VotingSession::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'candidate_user_id' => $validated['candidate_user_id'],
            'deadline' => $validated['deadline'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Voting session created successfully.',
            'data' => new VotingSessionResource($session),
        ], Response::HTTP_CREATED);
    }

    /**
     * Create a new voting session for admin candidates.
     */
    public function storeVotingSession(StoreVotingSessionRequest $request): JsonResponse
    {
        return $this->createVotingSession($request);
    }

    /**
     * List voting sessions and calculate aggregated results/recap.
     */
    public function votingSessions(): JsonResponse
    {
        $sessions = VotingSession::latest()->get();

        $data = $sessions->map(function (VotingSession $session) {
            // Calculate candidate tallies
            $results = DB::table('vote_records')
                ->join('users', 'vote_records.candidate_user_id', '=', 'users.id')
                ->where('vote_records.voting_session_id', $session->id)
                ->select(
                    'users.id as candidate_id',
                    'users.name as candidate_name',
                    'users.email as candidate_email',
                    DB::raw('count(vote_records.id) as votes_count')
                )
                ->groupBy('users.id', 'users.name', 'users.email')
                ->orderByDesc('votes_count')
                ->get();

            $totalVotes = $results->sum('votes_count');

            $session->total_votes = $totalVotes;
            $session->results = $results;

            return new VotingSessionResource($session);
        });

        return response()->json([
            'success' => true,
            'message' => 'Voting sessions and recap retrieved successfully.',
            'data' => $data,
        ], Response::HTTP_OK);
    }

    /**
     * Delete inappropriate user review.
     */
    public function deleteReview(int $id): JsonResponse
    {
        $review = Review::find($id);

        if (! $review) {
            return response()->json([
                'success' => false,
                'message' => 'Review not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Review successfully deleted by admin.',
            'data' => null,
        ], Response::HTTP_OK);
    }

    /**
     * Suspend / Ban a community user (soft delete & revoke active tokens).
     */
    public function banUser(int $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        if ($user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Admin users cannot be banned.',
                'data' => null,
            ], Response::HTTP_FORBIDDEN);
        }

        // Revoke all existing auth tokens
        $user->tokens()->delete();

        // Soft delete the user
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User account has been banned and tokens revoked.',
            'data' => new UserResource($user),
        ], Response::HTTP_OK);
    }
}
