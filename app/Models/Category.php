<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Category extends Model
{
    protected $guarded = [];

    /** Concurrency-safe tag: VEH-2026-000001 */
    public function nextTag(): string
    {
        return DB::transaction(function () {
            $c = static::whereKey($this->id)->lockForUpdate()->first();
            $n = $c->next_sequence;
            $c->increment('next_sequence');
            return sprintf('%s-%s-%06d', $c->code, now()->format('Y'), $n);
        });
    }
}
