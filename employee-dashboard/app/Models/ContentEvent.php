<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentEvent extends Model
{
    protected $table = 'content_events';

    protected $fillable = [
        'title',
        'event_date',
        'post_time',
        'content_type',
        'content_pillar',
        'content_account_id',
        'divisi_id_divisi',
        'status',
        'caption',
        'description',
        'todos',
        'content_url',
        'content_links',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date:Y-m-d',
        'todos' => 'array',
        'content_links' => 'array',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(ContentType::class, 'content_type', 'slug');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ContentAccount::class, 'content_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User2::class, 'created_by', 'id_user');
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id_divisi', 'id_divisi');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ContentEventComment::class)->orderBy('created_at');
    }

    public function scopeInRange(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->whereBetween('event_date', [
            $start->toDateString(),
            $end->toDateString(),
        ]);
    }

    /**
     * "10 Nov 2026" — never the numeric locale default.
     */
    public function dateLabel(): string
    {
        return $this->event_date->copy()->locale('id')->translatedFormat('j M Y');
    }

    /**
     * "17:00" — 24 hour, empty when no time was set.
     */
    public function timeLabel(): ?string
    {
        if ($this->post_time === null || $this->post_time === '') {
            return null;
        }

        return substr((string) $this->post_time, 0, 5);
    }
}
