<?php

declare(strict_types=1);

namespace App\Http\Forms\Contacts;

use App\Domain\Contacts\Queries\ContactTypes;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\Contact;
use App\Models\User;
use App\Rules\FreeContact;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Legacy `contacts/add` and `contacts/edit`: the kind says what is typed - a number after its prefix, an e-mail or a
 * text. The kind of a stored contact does not change; the note and the redirection are the user's, on the pivot.
 */
final class ContactForm extends Form
{
    protected string $translations = 'contacts';

    /** @param  Contact  $contact  read through the user's `contacts()`, or a new one */
    public static function of(Contact $contact, User $owner): self
    {
        return self::for($contact->setRelation('users', new Collection([$owner])));
    }

    public function submit(): array
    {
        $uri = "users/{$this->owner()->id}/contacts";

        return $this->contact()->exists
            ? ['method' => 'PUT', 'uri' => $uri.'/'.$this->contact()->id]
            : ['method' => 'POST', 'uri' => $uri];
    }

    /**
     * What the form held, whatever the kind.
     *
     * @param  array<string, mixed>  $values
     * @return array{type: int, value: string, country: int|null, comment: string|null, redirected: bool}
     */
    public function read(array $values): array
    {
        $type = $this->contact()->exists ? $this->contact()->type : $values['type'] ?? null;
        $type = is_numeric($type) ? (int) $type : throw new LogicException('The form asks for the kind.');
        $value = $values[match ($type) {
            Contact::PHONE => 'phone', Contact::EMAIL => 'email', default => 'value'
        }] ?? null;
        $country = $values['phone_country_id'] ?? null;
        $comment = $values['comment'] ?? null;

        return [
            'type' => $type,
            'value' => is_scalar($value) ? (string) $value : '',
            'country' => $type === Contact::PHONE && is_numeric($country) ? (int) $country : null,
            'comment' => is_string($comment) ? $comment : null,
            'redirected' => $type === Contact::EMAIL
                && (array_key_exists('mail_redirection', $values) ? $values['mail_redirection'] === true : $this->redirected()),
        ];
    }

    protected function schema(): array
    {
        return [
            Group::make('contact')->fields(...$this->contact()->exists ? $this->ofKind() : $this->ofAnyKind(), ...[$this->note()]),
        ];
    }

    /** @return list<Field> */
    private function ofAnyKind(): array
    {
        $types = App::make(ContactTypes::class)->all(App::getLocale());

        if (! Gate::allows('createEmail', $this->owner())) {
            unset($types[Contact::EMAIL]);
        }

        $is = static fn (int $type): When => When::field('type')->equals($type);
        $redirection = $this->redirection();

        return [
            Field::select('type')->options($types)->default(Contact::PHONE)->span(Span::Full)
                ->rules(['required', 'in:'.implode(',', array_keys($types))]),
            ...array_map(static fn (Field $field): Field => $field->visibleWhen($is(Contact::PHONE)), $this->phone(null)),
            $this->email()->visibleWhen($is(Contact::EMAIL)),
            ...$redirection instanceof Field ? [$redirection->visibleWhen($is(Contact::EMAIL))] : [],
            Field::text('value')->span(Span::Full)->visibleWhen(When::field('type')->notIn([Contact::PHONE, Contact::EMAIL]))
                ->rules(['required', 'string', 'max:255', new FreeContact('type')]),
        ];
    }

    /** @return list<Field> */
    private function ofKind(): array
    {
        $contact = $this->contact();
        $redirection = $this->redirection();

        return match ($contact->type) {
            Contact::PHONE => $this->phone($contact),
            Contact::EMAIL => [$this->email()->stored($contact->value), ...$redirection instanceof Field ? [$redirection] : []],
            default => [Field::text('value')->span(Span::Full)->rules(['required', 'string', 'max:255', new FreeContact($contact->type, current: $contact)])],
        };
    }

    /** @return list<Field> */
    private function phone(?Contact $contact): array
    {
        $rules = ['required', new FreeContact(Contact::PHONE, 'phone_country_id', $contact)];

        return ContactFields::phone($rules, $contact?->countries()->first()?->id, $contact instanceof Contact && is_string($contact->value) ? $contact->value : null);
    }

    private function email(): Field
    {
        $contact = $this->contact();

        return Field::email('email')->span(Span::Full)
            ->rules(['required', 'string', 'max:255', 'email:rfc,filter', new FreeContact(Contact::EMAIL, current: $contact->exists ? $contact : null)]);
    }

    private function redirection(): ?Field
    {
        return App::make(Modules::class)->enabled(Module::Email)
            ? Field::checkbox('mail_redirection')->span(Span::Full)->stored($this->redirected())->rules(['boolean'])
            : null;
    }

    private function note(): Field
    {
        $comment = $this->pivot()?->getAttribute('comment');

        return Field::textarea('comment')->stored(is_string($comment) ? $comment : null)->rules(['nullable', 'string', 'max:255']);
    }

    private function redirected(): bool
    {
        return (bool) $this->pivot()?->getAttribute('mail_redirection');
    }

    private function pivot(): ?Pivot
    {
        $pivot = $this->contact()->getRelationValue('pivot');

        return $pivot instanceof Pivot ? $pivot : null;
    }

    private function contact(): Contact
    {
        return $this->model instanceof Contact ? $this->model : throw new LogicException('The form is of a contact.');
    }

    private function owner(): User
    {
        return $this->contact()->users->first() ?? throw new LogicException('A contact is changed with the user who has it.');
    }
}
