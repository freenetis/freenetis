<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TranslationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Translation extends Model
{
    /** @use HasFactory<TranslationFactory> */
    use HasFactory;

    protected $table = 'translations';

    /** @var list<string> */
    protected $fillable = [
        'original_term',
        'translated_term',
        'lang',
    ];
}
