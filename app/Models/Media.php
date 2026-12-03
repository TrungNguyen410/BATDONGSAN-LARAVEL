<?php

namespace App\Models;

use App\Enums\MediaType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasUuids;

    public const CREATED_AT = 'uploaded_at';

    public const UPDATED_AT = null;

    protected $table = 'media';

    protected $fillable = [
        'property_id',
        'media_type',
        'url',
        'is_thumbnail',
    ];

    protected $hidden = [
        'video_slot',
    ];

    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
            'is_thumbnail' => 'boolean',
            'uploaded_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
