<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PaymentSetting extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'account_number',
        'account_holder',
        'qris_image_path',
        'is_active',
        'sort_order',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'qris_image_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getQrisImageUrlAttribute(): ?string
    {
        return $this->qris_image_path
            ? Storage::disk(config('filesystems.public_upload_disk', 'public'))->url($this->qris_image_path)
            : null;
    }

    /**
     * @return Collection<int, self>
     */
    public static function allOrdered(): Collection
    {
        return static::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, self>
     */
    public static function activeOrdered(): Collection
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
