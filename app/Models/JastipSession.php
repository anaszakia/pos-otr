<?php

namespace App\Models;

use App\Enums\JastipSessionStatus;
use App\Traits\HasAuditTrails;
use Database\Factories\JastipSessionFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JastipSession extends Model
{
    /** @use HasFactory<JastipSessionFactory> */
    use HasAuditTrails, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'scheduled_at',
        'order_start_at',
        'order_deadline_at',
        'description',
        'pickup_location',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'order_start_at' => 'datetime',
            'order_deadline_at' => 'datetime',
            'status' => JastipSessionStatus::class,
        ];
    }

    /**
     * @return HasMany<SessionMenu, $this>
     */
    public function menus(): HasMany
    {
        return $this->hasMany(SessionMenu::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @var list<string>
     */
    protected $appends = [
        'display_status',
    ];

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === JastipSessionStatus::Closed || $this->order_deadline_at?->isPast()) {
            return 'closed';
        }

        if ($this->status === JastipSessionStatus::Draft || ($this->order_start_at !== null && $this->order_start_at->isFuture())) {
            return 'coming_soon';
        }

        return 'open';
    }

    public static function syncExpiredStatuses(): void
    {
        static::query()
            ->where('status', '!=', JastipSessionStatus::Closed)
            ->where('order_deadline_at', '<=', now())
            ->update(['status' => JastipSessionStatus::Closed]);

        static::query()
            ->where('status', JastipSessionStatus::Draft)
            ->where(function ($query): void {
                $query->whereNull('order_start_at')
                    ->orWhere('order_start_at', '<=', now());
            })
            ->where('order_deadline_at', '>', now())
            ->update(['status' => JastipSessionStatus::Open]);
    }

    public static function paginateForManagement(): LengthAwarePaginator
    {
        return static::query()
            ->withCount(['menus', 'orders'])
            ->latest('scheduled_at')
            ->paginate(10);
    }

    /**
     * @return Collection<int, self>
     */
    public static function forPublicListing(): Collection
    {
        return static::query()
            ->withCount(['menus' => fn ($query) => $query->where('is_available', true)])
            ->orderByDesc('scheduled_at')
            ->get();
    }

    /**
     * @return Collection<int, self>
     */
    public static function forOnSpotSelection(): Collection
    {
        return static::query()
            ->whereHas('menus', fn ($query) => $query->where('is_available', true))
            ->withCount(['menus' => fn ($query) => $query->where('is_available', true)])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('scheduled_at')
            ->get(['id', 'name', 'status', 'scheduled_at', 'order_start_at', 'order_deadline_at']);
    }

    /**
     * @return Collection<int, self>
     */
    public static function forOrderSelection(): Collection
    {
        return static::query()
            ->withCount('orders')
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('scheduled_at')
            ->get(['id', 'name', 'status', 'scheduled_at']);
    }

    public static function countOpenActive(): int
    {
        return static::query()
            ->where('status', JastipSessionStatus::Open)
            ->where('order_deadline_at', '>', now())
            ->count();
    }

    public function isAcceptingOrders(): bool
    {
        if ($this->status !== JastipSessionStatus::Open) {
            return false;
        }

        if ($this->order_start_at !== null && $this->order_start_at->isFuture()) {
            return false;
        }

        return $this->order_deadline_at->isFuture();
    }
}
