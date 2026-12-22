<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/**
 * Which legacy texts are plain text stored escaped for HTML.
 *
 * Legacy forms escape everything they return unless told otherwise, so any
 * text may carry entities, and the exceptions are what is listed: a column
 * nobody listed is decoded, on an installation where it holds entities the
 * production copy did not show too.
 */
final class EscapedText
{
    /** HTML: an entity in it belongs to the content and decoding would make a tag of it. */
    private const array HTML = [
        'devices' => ['comment'],
        'email_queues' => ['body'],
        'mail_messages' => ['body'],
        'messages' => ['text', 'email_text'],
        'tickets' => ['comment'],
        'tickets_comments' => ['comment'],
    ];

    /** Stored as it came, never through an escaping form. */
    private const array RAW = [
        'api_account_logs' => ['description'],
        'api_accounts' => ['allowed_paths', 'notification_token', 'token', 'username'],
        'dns_records' => ['name', 'param', 'ttl', 'type', 'value'],
        'email_queues' => ['body_plain_text', 'from', 'from_name', 'hash', 'message_id', 'to', 'to_name'],
        'files' => ['path'],
        'log_queues' => ['description', 'exception_backtrace'],
        'messages' => ['sms_text'],
        'user_favourite_pages' => ['page'],
        'users' => ['application_password', 'login', 'password', 'password_request'],
        'variable_symbols' => ['variable_symbol'],
    ];

    /** Decoding the whole text would break the JSON around the escaped one. */
    private const array JSON = [
        'bank_accounts' => ['settings'],
        'device_templates' => ['values'],
        'users' => ['settings'],
    ];

    /** Written once, or by a form that decodes the value it prints. */
    private const array ONCE = [
        'comments' => ['text'],
        'device_active_links' => ['url_pattern'],
        'messages' => ['name'],
        'messages_ip_addresses' => ['comment'],
        'private_users_contacts' => ['description'],
        'sms_messages' => ['text'],
        'tickets' => ['title'],
    ];

    /** Free text of the settings forms that escape; the other settings are stored as typed. */
    public const array SETTINGS = [
        'cuzk_whisper_url', 'domain', 'keys_grid_size', 'mapycz_token', 'monitoring_email_to',
        'monitoring_notification_minimum_down_host_time', 'qos_active_speed', 'qos_high_priority_ip_addresses',
        'qos_high_priority_speed', 'ruian_url', 'suffix', 'title',
    ];

    /** The history of a ticket: `attribute` names the column of `tickets` the two values come from. */
    private const string HISTORY = 'tickets_changes_details';

    private const array HISTORY_VALUES = ['old_value', 'new_value'];

    /** The HTML of an added comment, which is no column of `tickets`. */
    private const string ADDED_COMMENT = 'added_comment';

    /** The state of a received e-mail, whose subject is stored as it came; a sent reply has a `message_id` too. */
    private const int RECEIVED = 4;

    /**
     * The rows of a column to decode, as SQL of the legacy database, and how; nothing for a column left as it is.
     *
     * @return list<array{HtmlLayers, string}>
     */
    public static function rows(string $table, string $column): array
    {
        if ($table === self::HISTORY && in_array($column, self::HISTORY_VALUES, true)) {
            $once = self::ONCE['tickets'];

            return [
                [HtmlLayers::One, '`attribute` IN ('.self::quoted($once).')'],
                [HtmlLayers::Many, '`attribute` NOT IN ('.self::quoted([...$once, ...self::HTML['tickets'], self::ADDED_COMMENT]).')'],
            ];
        }

        $layers = self::layers($table, $column);

        return $layers instanceof HtmlLayers ? [[$layers, self::isEmailSubject($table, $column) ? '`state` <> '.self::RECEIVED : 'TRUE']] : [];
    }

    /**
     * The values of one record as plain text; a value whose verdict depends on one that is not there stays.
     *
     * @param  array<string, mixed>  $values  legacy column => value
     * @return array<string, mixed>
     */
    public static function decoded(string $table, array $values): array
    {
        $decoded = [];

        foreach ($values as $column => $value) {
            $layers = self::ofRecord($table, $column, $values);
            $decoded[$column] = is_string($value) && $layers instanceof HtmlLayers ? $layers->decode($value) : $value;
        }

        return $decoded;
    }

    public static function setting(string $name, string $value): string
    {
        return in_array($name, self::SETTINGS, true) ? HtmlLayers::Many->decode($value) : $value;
    }

    /** @param  array<string, mixed>  $values */
    private static function ofRecord(string $table, string $column, array $values): ?HtmlLayers
    {
        if ($table === self::HISTORY && in_array($column, self::HISTORY_VALUES, true)) {
            $attribute = $values['attribute'] ?? null;

            return is_string($attribute) && $attribute !== self::ADDED_COMMENT ? self::layers('tickets', $attribute) : null;
        }

        if (self::isEmailSubject($table, $column) && (! is_numeric($values['state'] ?? null) || (int) $values['state'] === self::RECEIVED)) {
            return null;
        }

        return self::layers($table, $column);
    }

    private static function layers(string $table, string $column): ?HtmlLayers
    {
        foreach ([self::HTML, self::RAW, self::JSON] as $left) {
            if (in_array($column, $left[$table] ?? [], true)) {
                return null;
            }
        }

        return in_array($column, self::ONCE[$table] ?? [], true) ? HtmlLayers::One : HtmlLayers::Many;
    }

    private static function isEmailSubject(string $table, string $column): bool
    {
        return $table === 'email_queues' && $column === 'subject';
    }

    /** @param  list<string>  $attributes */
    private static function quoted(array $attributes): string
    {
        return "'".implode("', '", $attributes)."'";
    }
}
