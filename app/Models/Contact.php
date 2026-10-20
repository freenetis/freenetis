<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    protected $table = 'contacts';

    /** @var list<string> */
    protected $fillable = [
        'type',
        'value',
        'verify',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'verify' => 'boolean',
        ];
    }
}
