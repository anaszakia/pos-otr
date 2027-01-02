<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Traits\HasAuditTrails;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasAuditTrails, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'source',
        'jastip_session_id',
        'customer_name',
        'customer_whatsapp',
        'customer_address',
        'total_amount',
        'status',
        'notes',
        'ordered_at',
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
            'source' => OrderSource::class,
            'status' => OrderStatus::class,
            'total_amount' => 'integer',
            'ordered_at' => 'datetime',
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
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return list<string>
     */
    public static function paidStatusValues(): array
    {
        return [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::ReadyForPickup->value,
            OrderStatus::Completed->value,
        ];
    }

    public static function totalPaidRevenue(): int
    {
        return (int) static::query()
            ->whereIn('status', static::paidStatusValues())
            ->sum('total_amount');
    }

    public static function countPaid(): int
    {
        return static::query()
            ->whereIn('status', static::paidStatusValues())
            ->count();
    }

    public static function countPendingVerification(): int
    {
        return static::query()
            ->where('status', OrderStatus::PendingVerification->value)
            ->count();
    }

    /**
     * @return Collection<int, self>
     */
    public static function recentForDashboard(int $limit = 5): Collection
    {
        return static::query()
            ->with('session:id,name')
            ->latest('ordered_at')
            ->limit($limit)
            ->get(['id', 'order_number', 'source', 'jastip_session_id', 'customer_name', 'total_amount', 'status', 'ordered_at']);
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }
}
