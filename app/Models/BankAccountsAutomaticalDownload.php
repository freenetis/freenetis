<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BankAccountsAutomaticalDownloadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BankAccountsAutomaticalDownload extends Model
{
    /** @use HasFactory<BankAccountsAutomaticalDownloadFactory> */
    use HasFactory;

    protected $table = 'bank_accounts_automatical_downloads';

    /** @var list<string> */
    protected $fillable = [
        'bank_account_id',
        'type',
        'attribute',
        'email_enabled',
        'sms_enabled',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'bank_account_id' => 'integer',
            'type' => 'integer',
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }
}
