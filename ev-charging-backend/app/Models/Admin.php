<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

/**
 * App\Models\Admin
 *
 * @property int $id
 * @property string $full_name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class Admin extends Authenticatable
{
    // Installing tools
    // - HasApiTokens: Allows it to have API tokens (Sanctum functionality).
    // - HasFactory: Allows it to use factories for generating test data.
    // - Notifiable: Allows it to receive notifications (like the email to send).
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, Auditable;

    /**
     * The attributes that are mass assignable.
     * This acts as a security whitelist to prevent unintended modifications to sensitive columns.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'password',
        'role',
        'status',
        'avatar_url'
    ];

    /**
     * The attributes that should be hidden for serialization.
     * Sensitive information like passwords should never be exposed to API consumers.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token', // A token used for "remember me" functionality on websites, not needed for our API.
    ];

    /**
     * The attributes that should be cast to native types.
     * This ensures automatic hashing for the password attribute and proper type formatting for others.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'password' => 'hashed',
    ];

    /**
     * An accessor for the 'avatar_url' attribute.
     * This function is automatically called when accessing `$admin->avatar_url`.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get:function($value){
                if($value){
                    return Storage::url($value);
                }
                return asset('images/avatars/default.jpg');
            }
        );
    }

    /**
     * Stations owned by this admin (for white labelling)
     */
    public function stations()
    {
        return $this->hasMany(Station::class);
    }
}
