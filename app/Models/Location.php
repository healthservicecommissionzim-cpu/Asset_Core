<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $guarded = [];

    public function branch() { return $this->belongsTo(Branch::class); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }

    /** "HQ > Block A > Room 12" */
    public function getPathAttribute(): string
    {
        $parts = [$this->name];
        for ($p = $this->parent; $p; $p = $p->parent) {
            array_unshift($parts, $p->name);
        }
        return implode(' > ', $parts);
    }
}
