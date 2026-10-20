<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'members';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'sequence_id',
        'sequence_number',
        'registration',
        'name',
        'address_point_id',
        'type',
        'external_type',
        'organization_identifier',
        'vat_organization_identifier',
        'entrance_fee',
        'debt_payment_rate',
        'entrance_fee_left',
        'entrance_fee_date',
        'entrance_date',
        'entrance_form_received',
        'entrance_form_accepted',
        'leaving_date',
        'applicant_registration_datetime',
        'applicant_connected_from',
        'locked',
        'comment',
        'notification_by_redirection',
        'notification_by_email',
        'notification_by_sms',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'sequence_id' => 'integer',
            'registration' => 'boolean',
            'address_point_id' => 'integer',
            'type' => 'integer',
            'external_type' => 'integer',
            'entrance_fee' => 'decimal:2',
            'debt_payment_rate' => 'decimal:2',
            'entrance_fee_left' => 'decimal:2',
            'entrance_fee_date' => 'date',
            'entrance_date' => 'date',
            'entrance_form_received' => 'date',
            'entrance_form_accepted' => 'date',
            'leaving_date' => 'date',
            'applicant_registration_datetime' => 'datetime',
            'applicant_connected_from' => 'date',
            'locked' => 'boolean',
            'notification_by_redirection' => 'boolean',
            'notification_by_email' => 'boolean',
            'notification_by_sms' => 'boolean',
        ];
    }
}
