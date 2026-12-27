<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** A listener account. Staff accounts are a separate model (Staff). */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ACTIVE = 'Active';

    public const SUSPENDED = 'Suspended';

    protected $fillable = ['name', 'username', 'email', 'password', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function isActive(): bool
    {
        return $this->status !== self::SUSPENDED;
    }

    /** Kept in the session: a new password signs out every other session. */
    public function passwordFingerprint(): string
    {
        return hash_hmac('sha256', $this->password, (string) config('app.key'));
    }

    /** The shape the listener JavaScript reads. */
    public function toClient(): array
    {
        return ['name' => $this->name, 'username' => $this->username, 'email' => $this->email];
    }
}
