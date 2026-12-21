<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\ActivityRule;
use Database\Factories\BankAccountsAutomaticalDownloadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankAccountsAutomaticalDownload extends Model
{
    /** @use HasFactory<BankAccountsAutomaticalDownloadFactory> */
    use BelongsToTenant, HasFactory;

    protected $table = 'bank_accounts_automatical_downloads';

    /** @var list<string> */
    protected $fillable = [
        'bank_account_id',
        'type',
        'attribute',
        'email_enabled',
        'sms_enabled',
    ];

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'bank_account_id' => 'integer',
            'type' => ActivityRule::class,
            'email_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
        ];
    }
}
