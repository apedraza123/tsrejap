<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MailConfiguration extends Model
{
    use HasFactory;

    protected $table = 'mail_configurations';

    protected $fillable = [
        'description', 'mailer', 'host', 'port', 'username', 'password',
        'encryption', 'timeout', 'authentication', 'max_retries',
        'from_address', 'from_name', 'reply_to_address', 'reply_to_name',
        'is_enabled', 'is_default', 'last_test_at', 'last_test_result', 'last_test_message',
    ];

    protected $casts = [
        'is_default'     => 'boolean',
        'is_enabled'     => 'boolean',
        'authentication' => 'boolean',
        'password'       => 'encrypted',
        'port'           => 'integer',
        'timeout'        => 'integer',
        'max_retries'    => 'integer',
        'last_test_at'   => 'datetime',
    ];

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public static function current(): ?self
    {
        return static::enabled()
            ->where('is_default', true)
            ->first();
    }
}