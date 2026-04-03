<?php

namespace Dropi\Laravel\Models;

use Illuminate\Database\Eloquent\Model;

class DropiWebhookLog extends Model
{
    protected $table = 'dropi_webhook_logs';
    
    protected $fillable = [
        'event_type',
        'payload',
        'signature',
        'ip_address',
        'user_agent',
        'processed',
        'error_message',
    ];
    
    protected $casts = [
        'payload' => 'array',
        'processed' => 'boolean',
    ];
}