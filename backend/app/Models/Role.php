<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    public const ADMIN = 'admin';
    public const SALES_MANAGER = 'sales_manager';
    public const FINANCE_MANAGER = 'finance_manager';
    public const PROJECT_MANAGER = 'project_manager';
    public const EMPLOYEE = 'employee';
    public const CLIENT = 'client';

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->withTimestamps();
    }
}
