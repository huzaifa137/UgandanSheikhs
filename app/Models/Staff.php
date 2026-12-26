<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    public const ACTIVE = 'Active';

    public const DISABLED = 'Disabled';

    protected $table = 'staff';

    protected $fillable = ['name', 'email', 'password', 'role', 'sheikh_ref', 'status', 'must_change_password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'must_change_password' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function roleLabel(): string
    {
        return Permissions::ROLES[$this->role]['label'] ?? $this->role;
    }

    /** Kept in the session: a new password signs out every other session of this account. */
    public function passwordFingerprint(): string
    {
        return hash_hmac('sha256', $this->password, (string) config('app.key'));
    }

    /** The shape the admin JavaScript reads. */
    public function toClient(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'sheikhId' => $this->sheikh_ref,
            'status' => $this->status,
            'created' => $this->created_at?->toIso8601String(),
        ];
    }
}
