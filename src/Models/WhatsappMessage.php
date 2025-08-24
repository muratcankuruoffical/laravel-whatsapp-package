<?php

namespace MuratCanKuru\LaravelWhatsappPackage\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'whatsapp_session_id',
        'message_id',
        'from',
        'to',
        'body',
        'type',
        'direction',
        'is_group',
        'group_name',
        'media_data',
        'contact_data',
        'location_data',
        'is_forwarded',
        'quoted_message_id',
        'message_timestamp',
        'is_read'
    ];

    protected $casts = [
        'media_data' => 'array',
        'contact_data' => 'array',
        'location_data' => 'array',
        'is_group' => 'boolean',
        'is_forwarded' => 'boolean',
        'is_read' => 'boolean',
        'message_timestamp' => 'datetime'
    ];

    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->whatsappSession->user();
    }

    public function scopeIncoming($query)
    {
        return $query->where('direction', 'incoming');
    }

    public function scopeOutgoing($query)
    {
        return $query->where('direction', 'outgoing');
    }

    public function scopeFromContact($query, string $contact)
    {
        return $query->where('from', $contact);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeGroups($query)
    {
        return $query->where('is_group', true);
    }

    public function scopePrivate($query)
    {
        return $query->where('is_group', false);
    }

    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }

    public function hasMedia(): bool
    {
        return in_array($this->type, ['image', 'audio', 'video', 'document', 'sticker']);
    }

    public function isText(): bool
    {
        return $this->type === 'text';
    }

    public function getContactName(): string
    {
        if ($this->is_group) {
            return $this->group_name ?? 'Unknown Group';
        }

        return $this->contact_data['name'] ?? $this->from;
    }
}
