<?php

declare(strict_types=1);

use App\Domain\Activity\Actions\PruneActivity;
use App\Domain\Activity\Actions\WriteActivity;
use App\Models\Activity;

return [

    'enabled' => env('ACTIVITYLOG_ENABLED', true),

    // `freenetis:activity:prune` keeps records as long as the setting `activity_log_keep_days` says.
    'clean_after_days' => 365,

    'default_log_name' => 'default',

    'default_auth_driver' => null,

    'include_soft_deleted_subjects' => true,

    'activity_model' => Activity::class,

    // Secrets, and moments every save changes; a model's hidden and encrypted attributes are left out by `Audited`.
    'default_except_attributes' => [
        'password',
        'application_password',
        'remember_token',
        'password_request',
        'token',
        'notification_token',
        'created_at',
        'updated_at',
    ],

    // Written in the transaction of the change, so a record that fails takes the change back with it.
    'buffer' => [
        'enabled' => false,
    ],

    'actions' => [
        'log_activity' => WriteActivity::class,
        'clean_log' => PruneActivity::class,
    ],
];
