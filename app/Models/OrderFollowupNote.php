<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderFollowupNote extends Model
{
    protected $fillable = [
        'order_id',
        'created_by',
        'author_name',
        'body',
        'print_on_invoice',
        'request_token',
    ];

    protected function casts(): array
    {
        return [
            'print_on_invoice' => 'boolean',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
