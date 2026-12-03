<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'category' => $this->category,
            'synopsis' => $this->synopsis,
            'cover_image_url' => $this->cover_image_path ? Storage::disk('public')->url($this->cover_image_path) : null,
            'status' => $this->status,
            'rejection_note' => $this->rejection_note,
            'contributor' => new UserResource($this->whenLoaded('user')),
            'average_rating' => $this->when(
                isset($this->reviews_avg_rating),
                round((float) $this->reviews_avg_rating, 1)
            ),
            'reviews_count' => $this->when(isset($this->reviews_count), $this->reviews_count),
            'download_url' => url("/api/v1/books/{$this->id}/download"),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
