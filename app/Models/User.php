<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use Auditable, HasFactory, HasRoles, Notifiable;

    /** Never written to the audit trail. */
    protected array $auditHidden = ['password', 'remember_token'];

    protected $fillable = [
        'employee_id',
        'first_name', 
        'last_name',
        'name', 
        'email', 
        'password', 
        'branch_id', 
        'department_id',
        'designation',
        'location_id',
        'phone', 
        'notify_email', 
        'notify_sms', 
        'is_active'
    ];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'notify_email' => 'boolean', 'notify_sms' => 'boolean', 'is_active' => 'boolean'];
    }

    public function branch() { return $this->belongsTo(Branch::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function categories() { return $this->belongsToMany(Category::class); }

    /** The Commission's own name for this person's role, e.g. "IT – System Administrator". */
    public function roleLabel(): string
    {
        $name = $this->getRoleNames()->first();
        return config('hsc.role_labels.'.$name, $name ?? '—');
    }

    public function canManageCategory(int $categoryId): bool
    {
        return $this->hasAnyRole(['super-admin', 'procurement']) || $this->categories()->whereKey($categoryId)->exists();
    }
}
