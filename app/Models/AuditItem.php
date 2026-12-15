<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditItem extends Model
{
    protected $guarded = [];
    protected $casts = ['expected' => 'boolean', 'found' => 'boolean', 'flagged' => 'boolean', 'scanned_at' => 'datetime'];

    public function session() { return $this->belongsTo(AuditSession::class, 'audit_session_id'); }
    public function asset() { return $this->belongsTo(Asset::class); }
    public function scanner() { return $this->belongsTo(User::class, 'scanned_by'); }

    /** found | missing | unexpected */
    public function result(): string
    {
        return ! $this->expected ? 'unexpected' : ($this->found ? 'found' : 'missing');
    }
}
