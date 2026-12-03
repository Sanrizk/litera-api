<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contributor\StoreBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ContributorController extends Controller
{
    /**
     * Upload new e-book with cover and binary file (PDF/EPUB).
     * Securely saved to local private storage disk.
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        // Store cover image in public disk for public CDN / asset display
        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('covers', 'public');
        }

        // Store book file in local private disk (unreachable via direct URL)
        $bookFile = $request->file('book_file');
        $filePath = $bookFile->store('ebooks', 'local');

        $status = $user->role === 'admin' ? Book::STATUS_APPROVED : Book::STATUS_PENDING;

        $book = Book::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'author' => $validated['author'],
            'synopsis' => $validated['synopsis'] ?? null,
            'cover_image_path' => $coverPath,
            'file_path' => $filePath,
            'status' => $status,
            'rejection_note' => null,
        ]);

        $book->load('user');

        $message = $status === Book::STATUS_APPROVED
            ? 'Book uploaded and published to catalog.'
            : 'Book uploaded successfully. Waiting for admin moderation.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => new BookResource($book),
        ], Response::HTTP_CREATED);
    }

    /**
     * List books uploaded by current user with approval status.
     */
    public function index(Request $request): JsonResponse
    {
        $books = Book::where('user_id', $request->user()->id)
            ->with(['user'])
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Contributor books fetched successfully.',
            'data' => BookResource::collection($books)->response()->getData(true),
        ], Response::HTTP_OK);
    }

    /**
     * Update metadata of an uploaded book owned by the authenticated user.
     */
    public function updateBook(Request $request, int $id): JsonResponse
    {
        $book = Book::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'synopsis' => ['nullable', 'string'],
        ]);

        $book->update([
            'title' => $validated['title'],
            'author' => $validated['author'],
            'category' => $validated['category'],
            'synopsis' => $validated['synopsis'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data e-book berhasil diperbarui.',
            'data' => new BookResource($book->fresh()),
        ], Response::HTTP_OK);
    }

    /**
     * Delete an uploaded book owned by the authenticated user.
     */
    public function destroyBook(Request $request, int $id): JsonResponse
    {
        $book = Book::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'E-Book berhasil dihapus dari sistem.',
            'data' => null,
        ], Response::HTTP_OK);
    }
}
