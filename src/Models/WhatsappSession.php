<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'phone_number',
        'name',
        'status',
        'qr_code',
        'last_seen',
        'session_data',
        'is_active'
    ];

    protected $casts = [
        'session_data' => 'array',
        'last_seen' => 'datetime',
        'is_active' => 'boolean'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', \App\Models\User::class));
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeReady($query)
    {
        return $query->where('status', 'ready');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAuthenticated(): bool
    {
        return in_array($this->status, ['authenticated', 'ready']);
    }

    public function updateStatus(string $status, array $data = []): void
    {
        $this->update([
            'status' => $status,
            'session_data' => array_merge($this->session_data ?? [], $data),
            'last_seen' => now()
        ]);
    }

    public function setQrCode(string $qrCode): void
    {
        $this->update([
            'qr_code' => $qrCode,
            'status' => 'pending'
        ]);
    }

    public function setReady(array $clientInfo = []): void
    {
        $this->update([
            'status' => 'ready',
            'phone_number' => $clientInfo['phone'] ?? null,
            'name' => $clientInfo['name'] ?? null,
            'qr_code' => null,
            'last_seen' => now()
        ]);
    }
}
