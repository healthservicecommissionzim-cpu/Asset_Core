<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrderCost extends Model
{
    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2'];

    public function workOrder() { return $this->belongsTo(WorkOrder::class); }
    public function logger() { return $this->belongsTo(User::class, 'logged_by'); }
}
