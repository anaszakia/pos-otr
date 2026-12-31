<?php

namespace App\Models;

use App\Traits\HasAuditTrails;
use Database\Factories\SessionMenuFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class SessionMenu extends Model
{
    /** @use HasFactory<SessionMenuFactory> */
    use HasAuditTrails, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'jastip_session_id',
        'name',
        'image_path',
        'price',
        'is_stock_limited',
        'stock_quantity',
        'is_available',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'image_url',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? Storage::disk(config('filesystems.public_upload_disk', 'public'))->url($this->image_path)
            : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_stock_limited' => 'boolean',
            'stock_quantity' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<JastipSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(JastipSession::class, 'jastip_session_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function hasSufficientStock(int $quantity): bool
    {
        if (! $this->is_available) {
            return false;
        }

        if (! $this->is_stock_limited) {
            return true;
        }

        return ($this->stock_quantity ?? 0) >= $quantity;
    }
}
