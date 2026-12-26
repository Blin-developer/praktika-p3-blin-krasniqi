<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    public const DELETED_AT = 'archived_at';

    public const TYPE_INDIVIDUAL = 'individual';
    public const TYPE_BUSINESS = 'business';

    public const STATUS_POTENTIAL = 'potential';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'name',
        'type',
        'business_id',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'status',
        'owner_id',
        'user_id',
        'notes',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function portalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderByDesc('is_primary')->orderBy('name');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class)->orderByDesc('communicated_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ClientDocument::class)->orderByDesc('created_at');
    }
}
