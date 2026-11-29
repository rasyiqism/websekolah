<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'ticket_number',
    'name',
    'email',
    'phone',
    'subject',
    'message',
    'type',
    'status',
    'admin_response',
])]
class FeedbackMessage extends Model {}
