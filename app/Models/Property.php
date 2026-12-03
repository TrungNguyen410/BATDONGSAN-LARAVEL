<?php

namespace App\Models;

use App\Enums\PropertyStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasUuids;

    protected $fillable = [
        'broker_id',
        'category_id',
        'title',
        'address',
        'price',
        'status',
        'attributes',
    ];

    protected $hidden = [
        'attr_ward',
        'attr_transaction',
    ];

    protected $attributes = [
        'status' => 'AVAILABLE',
        'attributes' => '{}',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'status' => PropertyStatus::class,
            'attributes' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'broker_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function viewingAppointments(): HasMany
    {
        return $this->hasMany(ViewingAppointment::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
