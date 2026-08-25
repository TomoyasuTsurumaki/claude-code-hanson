<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentLoan extends Model
{
    use HasFactory;

    /** 絞り込み用の擬似ステータス（絞り込まない） */
    public const STATUS_ALL = 'all';

    /** 未返却かつ返却期限内 */
    public const STATUS_LENDING = 'lending';

    /** 未返却かつ返却期限を過ぎている */
    public const STATUS_OVERDUE = 'overdue';

    /** 返却済み（期限後の返却も含む） */
    public const STATUS_RETURNED = 'returned';

    /** 絞り込みUIの選択肢と表示ラベル */
    public const STATUS_LABELS = [
        self::STATUS_ALL => 'すべて',
        self::STATUS_LENDING => '貸出中',
        self::STATUS_OVERDUE => '延滞中',
        self::STATUS_RETURNED => '返却済み',
    ];

    protected $fillable = [
        'equipment_id',
        'borrower_name',
        'loan_date',
        'due_date',
        'returned_at',
    ];

    protected $casts = [
        'loan_date' => 'date',
        'due_date' => 'date',
        'returned_at' => 'datetime',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * 絞り込み値を正規化する。未指定・空・不正値はすべて「すべて」扱い。
     */
    public static function normalizeStatus(mixed $status): string
    {
        return in_array($status, [
            self::STATUS_LENDING,
            self::STATUS_OVERDUE,
            self::STATUS_RETURNED,
        ], true) ? $status : self::STATUS_ALL;
    }

    /**
     * 正規化済みのステータス値で絞り込む。STATUS_ALL のときは絞り込まない。
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            self::STATUS_LENDING => $query->lending(),
            self::STATUS_OVERDUE => $query->overdue(),
            self::STATUS_RETURNED => $query->returned(),
            default => $query,
        };
    }

    /** 未返却かつ返却期限を過ぎているもの（期限日当日は含まない） */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNull('returned_at')
            ->whereDate('due_date', '<', today());
    }

    /** 未返却かつ返却期限内のもの（期限日当日を含む） */
    public function scopeLending(Builder $query): Builder
    {
        return $query->whereNull('returned_at')
            ->whereDate('due_date', '>=', today());
    }

    /** 返却済みのもの */
    public function scopeReturned(Builder $query): Builder
    {
        return $query->whereNotNull('returned_at');
    }

    /**
     * 延滞中かどうか。返却済みなら期限を過ぎていても延滞としない。
     */
    public function isOverdue(): bool
    {
        return $this->returned_at === null
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    /**
     * 導出ステータス（returned / overdue / lending）。DBには保持しない。
     */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): string => match (true) {
            $this->returned_at !== null => self::STATUS_RETURNED,
            $this->isOverdue() => self::STATUS_OVERDUE,
            default => self::STATUS_LENDING,
        });
    }

    /**
     * 返却期限からの超過日数。延滞していない場合は 0。
     */
    protected function overdueDays(): Attribute
    {
        return Attribute::get(fn (): int => $this->isOverdue()
            ? (int) $this->due_date->startOfDay()->diffInDays(today())
            : 0);
    }
}
