<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
    use HasFactory, Notifiable;
    protected $fillable = ['name', 'email', 'password', 'role_id'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'password' => 'hashed']; }

    public function role(): BelongsTo { return $this->belongsTo(Role::class); }

    public function isAdmin(): bool { return $this->role_id === 1; }
    public function isEditor(): bool { return $this->isAdmin(); } // admin puede editar, viewer no
    public function isViewer(): bool { return true; } // todos pueden ver
}
