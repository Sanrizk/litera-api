<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ReviewController extends Controller
{
    /**
     * List reviews for a specific book.
     */
    public function index(int $bookId): JsonResponse
    {
        $book = Book::find($bookId);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $reviews = Review::with('user')
            ->where('book_id', $bookId)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Reviews fetched successfully.',
            'data' => ReviewResource::collection($reviews)->response()->getData(true),
        ], Response::HTTP_OK);
    }

    /**
     * Add or update rating and comment for a book.
     */
    public function store(StoreReviewRequest $request, int $bookId): JsonResponse
    {
        $book = Book::find($bookId);

        if (! $book || $book->status !== Book::STATUS_APPROVED) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot review unapproved or nonexistent book.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validated();
        $user = $request->user();

        $review = Review::updateOrCreate(
            [
                'user_id' => $user->id,
                'book_id' => $bookId,
            ],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        $review->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Review saved successfully.',
            'data' => new ReviewResource($review),
        ], Response::HTTP_OK);
    }
}
