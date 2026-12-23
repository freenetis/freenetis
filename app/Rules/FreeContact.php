<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Contact;
use App\Models\User;
use App\Support\Settings\Settings;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;

/** A contact of nobody else; phone numbers and e-mails may be shared where the installation lets people do so. */
final class FreeContact implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<int, string> kind of contact => the setting that lets two people have the same one */
    private const array SHARED = [
        Contact::PHONE => 'user_phone_duplicities_enabled',
        Contact::EMAIL => 'user_email_duplicities_enabled',
    ];

    /**
     * @param  int|string  $type  the kind, or the field it is chosen in
     * @param  string|null  $country  the field the prefix is chosen in: the same number after another one is another
     * @param  Contact|null  $current  the contact being edited, whose own value stands
     */
    public function __construct(private readonly int|string $type, private readonly ?string $country = null, private readonly ?Contact $current = null) {}

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $type = is_int($this->type) ? $this->type : filter_var($this->data[$this->type] ?? null, FILTER_VALIDATE_INT);
        $shared = self::SHARED[$type] ?? null;

        if ($type === false || ! is_scalar($value) || ($shared !== null && app(Settings::class)->bool($shared))) {
            return;
        }

        $country = $this->country === null ? null : filter_var($this->data[$this->country] ?? null, FILTER_VALIDATE_INT);
        $taken = Contact::query()->same($type, (string) $value, is_int($country) ? $country : null)
            ->when($this->current instanceof Contact, fn (Builder $others): Builder => $others->whereKeyNot($this->current?->id))
            ->whereIn('id', User::query()->join('users_contacts', 'users_contacts.user_id', '=', 'users.id')->select('users_contacts.contact_id'))
            ->exists();

        if ($taken) {
            $fail(match ($type) {
                Contact::PHONE => 'contacts.validation.phone_taken',
                Contact::EMAIL => 'contacts.validation.email_taken',
                default => 'contacts.validation.taken',
            })->translate();
        }
    }
}
