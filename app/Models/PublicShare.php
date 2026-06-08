<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PublicShare extends Authenticatable
{
    use HasFactory;

    public $timestamps = false;

    /**
     * Transient flag: set at runtime by the auth guard when
     * the share is resolved via its verified_token column.
     */
    public $password_verified = false;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'shares';

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'token', 'collection_id', 'is_active', 'created_by',
        'password', 'verified_token',
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'verified_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'has_password', 'password_required',
    ];

    /**
     * Whether a password has been set on this share.
     */
    public function getHasPasswordAttribute(): bool
    {
        return !empty($this->attributes['password'] ?? null);
    }

    /**
     * Whether the current request still needs a password to proceed.
     * True when a password is set AND the request was not authenticated
     * via the verified_token (i.e. password_verified is false).
     */
    public function getPasswordRequiredAttribute(): bool
    {
        return $this->has_password && !$this->password_verified;
    }
}
