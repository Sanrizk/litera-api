<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    /**
     * List approved books with search & pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Book::query()
            ->approved()
            ->with(['user'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        // Search by title or author
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        if ($title = $request->input('title')) {
            $query->where('title', 'like', "%{$title}%");
        }

        if ($author = $request->input('author')) {
            $query->where('author', 'like', "%{$author}%");
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);
        $books = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Books fetched successfully.',
            'data' => BookResource::collection($books)->response()->getData(true),
        ], Response::HTTP_OK);
    }

    /**
     * Show book detail.
     */
    public function show(int $id): JsonResponse
    {
        $book = Book::with(['user'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->find($id);

        if (! $book || ($book->status !== Book::STATUS_APPROVED && (! auth('sanctum')->check() || auth('sanctum')->user()->role !== 'admin' && auth('sanctum')->id() !== $book->user_id))) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'message' => 'Book detail fetched successfully.',
            'data' => new BookResource($book),
        ], Response::HTTP_OK);
    }

    /**
     * Securely download/stream e-book file (protected by auth token & secure storage middleware).
     */
    public function download(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $book = Book::find($id);

        if (! $book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $user = $request->user();

        // Check if book is approved or requested by owner/admin
        if ($book->status !== Book::STATUS_APPROVED && (! $user || ($user->id !== $book->user_id && ! $user->isAdmin()))) {
            return response()->json([
                'success' => false,
                'message' => 'This book is not approved for public download.',
                'data' => null,
            ], Response::HTTP_FORBIDDEN);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($book->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'E-book binary file not found on secure storage.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $mimeType = $disk->mimeType($book->file_path) ?? 'application/octet-stream';
        $fileSize = $disk->size($book->file_path);
        $fileName = basename($book->file_path);

        return response()->streamDownload(
            function () use ($disk, $book) {
                $stream = $disk->readStream($book->file_path);
                fpassthru($stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            },
            $fileName,
            [
                'Content-Type' => $mimeType,
                'Content-Length' => $fileSize,
                'Cache-Control' => 'no-cache, private',
            ]
        );
    }
}
