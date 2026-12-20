<?php

namespace Modules\Contact\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Contact\Database\Factories\ContactFactory;

class Contact extends Model
{
    use HasFactory;

    public const TYPE_CONTACT = 1;

    public const TYPE_SUGGESTION = 2;

    protected $table = 'contact';

    protected $fillable = [
        'name', 'email', 'contact_number', 'content', 'type', 'is_read', 'read_at', 'read_by', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'type' => 'integer',
        'is_read' => 'integer',
        'read_at' => 'datetime',
    ];

    protected static function newFactory(): ContactFactory
    {
        return ContactFactory::new();
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeContacts(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.type', self::TYPE_CONTACT);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSuggestions(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.type', self::TYPE_SUGGESTION);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable().'.is_read', config('core.no'));
    }

    public function isUnread(): bool
    {
        return (int) $this->is_read !== (int) config('core.yes');
    }

    // Please Don't remove below Line
    // AppendFunctionHere
}
