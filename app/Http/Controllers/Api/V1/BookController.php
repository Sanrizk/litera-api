<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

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
     * Get distinct categories from approved books.
     */
    public function getCategories(): JsonResponse
    {
        $categories = Book::where('status', Book::STATUS_APPROVED)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category');

        return response()->json([
            'success' => true,
            'data' => $categories,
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
    public function download(Request $request, int $id): BinaryFileResponse|JsonResponse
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

        $ext = strtolower($book->file_type ?? pathinfo($book->file_path, PATHINFO_EXTENSION));
        $mimeType = $ext === 'pdf' ? 'application/pdf' : 'application/epub+zip';
        $safeTitle = preg_replace('/[^\w\s\-\.]/u', '', $book->title) ?: 'ebook';
        $downloadName = $safeTitle . '.' . ($ext ?: 'epub');

        return response()->download(
            $disk->path($book->file_path),
            $downloadName,
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
                'Access-Control-Allow-Origin' => '*',
                'Cache-Control' => 'no-cache, private',
            ]
        );
    }

    /**
     * Extract chapters from an EPUB file and return them as JSON.
     */
    public function chapters(Request $request, int $id): JsonResponse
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
        if ($book->status !== Book::STATUS_APPROVED && (! $user || ($user->id !== $book->user_id && ! $user->isAdmin()))) {
            return response()->json([
                'success' => false,
                'message' => 'This book is not approved for public access.',
                'data' => null,
            ], Response::HTTP_FORBIDDEN);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($book->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'E-book file not found on storage.',
                'data' => null,
            ], Response::HTTP_NOT_FOUND);
        }

        $ext = strtolower($book->file_type ?? pathinfo($book->file_path, PATHINFO_EXTENSION));
        if ($ext !== 'epub') {
            return response()->json([
                'success' => false,
                'message' => 'Chapter extraction is only supported for EPUB files.',
                'data' => [],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $zip = new \ZipArchive();
        if ($zip->open($disk->path($book->file_path)) !== true) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to open EPUB archive.',
                'data' => [],
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $chapters = $this->extractEpubChapters($zip);
        $zip->close();

        return response()->json([
            'success' => true,
            'data' => $chapters,
        ], Response::HTTP_OK);
    }

    /**
     * Parse OPF spine/manifest from an opened EPUB ZipArchive into chapter arrays.
     *
     * @return array<int, array{chapter: int, title: string, content_html: string}>
     */
    private function extractEpubChapters(\ZipArchive $zip): array
    {
        $containerXml = $zip->getFromName('META-INF/container.xml');
        if (! $containerXml) {
            return [];
        }

        $container = @simplexml_load_string($containerXml);
        $opfPath = (string) ($container->rootfiles->rootfile['full-path'] ?? '');
        if ($opfPath === '') {
            return [];
        }

        $opfContent = $zip->getFromName($opfPath);
        if (! $opfContent) {
            return [];
        }

        $opf = @simplexml_load_string($opfContent);
        if (! $opf) {
            return [];
        }

        $opfDir = dirname($opfPath);
        $opfDir = $opfDir === '.' ? '' : $opfDir . '/';

        $manifest = [];
        foreach ($opf->manifest->item ?? [] as $item) {
            $id = (string) $item['id'];
            $manifest[$id] = [
                'href' => urldecode((string) $item['href']),
                'media_type' => (string) $item['media-type'],
            ];
        }

        $chapters = [];
        $chapterNum = 1;

        foreach ($opf->spine->itemref ?? [] as $itemref) {
            $idref = (string) $itemref['idref'];
            if (! isset($manifest[$idref])) {
                continue;
            }

            $html = $zip->getFromName($opfDir . $manifest[$idref]['href']);
            if ($html === false) {
                continue;
            }

            $title = "Bab {$chapterNum}";
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $titleMatch)) {
                $extractedTitle = trim(strip_tags($titleMatch[1]));
                if ($extractedTitle !== '') {
                    $title = $extractedTitle;
                }
            }

            $bodyHtml = $html;
            if (preg_match('/<body[^>]*>(.*?)<\/body>/is', $html, $bodyMatch)) {
                $bodyHtml = trim($bodyMatch[1]);
            }

            $chapters[] = [
                'chapter' => $chapterNum,
                'title' => $title,
                'content_html' => $bodyHtml,
            ];
            $chapterNum++;
        }

        return $chapters;
    }
}
