<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingProgress extends Model
{
    use HasFactory;

    protected $table = 'reading_progress';

    public const STATUS_READING = 'Reading';

    public const STATUS_FINISHED = 'Finished';

    public const STATUS_ON_HOLD = 'On Hold';

    protected $fillable = [
        'user_id',
        'book_id',
        'last_page',
        'percentage',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'last_page' => 'integer',
            'percentage' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
