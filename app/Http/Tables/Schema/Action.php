<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Every action stands on a Policy method; the frontend only draws and performs it. */
final class Action
{
    public const string SCOPE_TABLE = 'table';

    public const string SCOPE_ROW = 'row';

    public const string SCOPE_RECORD = 'record';

    /** Over the rows picked in the listing. */
    public const string SCOPE_SELECTION = 'selection';

    private ?Icon $icon = null;

    private string $scope = self::SCOPE_ROW;

    private ?string $kind = null;

    /** @var array<string, mixed>|null */
    private ?array $to = null;

    private ?string $uri = null;

    private ?string $method = null;

    private string $target = 'page';

    private string $after = 'none';

    private bool $confirm = false;

    /** The key of the row a selection is sent by. */
    private ?string $selects = null;

    private ?string $tone = null;

    private ?ActionSection $section = null;

    private bool $prominent = false;

    private ?string $ability = null;

    private mixed $subject = null;

    private ?string $relation = null;

    /** @var list<Model> */
    private array $beside = [];

    private function __construct(public readonly string $name) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    /** A button above the listing that opens the form of a new record. */
    public static function create(string $uri): self
    {
        return self::make('create')->icon(Icon::Add)->scope(self::SCOPE_TABLE)
            ->form($uri)->target('dialog')->after('reload')->tone('primary');
    }

    public static function show(string $resource): self
    {
        return self::make('show')->icon(Icon::Show)->section(ActionSection::Record)->navigate($resource);
    }

    public static function edit(string $resource): self
    {
        return self::make('edit')->icon(Icon::Edit)->section(ActionSection::Record)
            ->form($resource.'/{id}/edit')->target('dialog')->after('reload');
    }

    /**
     * Archives the record in a dialog that confirms it and takes a note (`ArchiveForm`): it leaves the listing and
     * comes back by `restore`.
     */
    public static function archive(string $resource): self
    {
        return self::make('archive')->icon(Icon::Archive)->section(ActionSection::Archive)
            ->form($resource.'/{id}/archival/create')->target('dialog')->after('reload');
    }

    public static function restore(string $resource): self
    {
        return self::make('restore')->icon(Icon::Restore)->section(ActionSection::Archive)
            ->request('PUT', $resource.'/{id}/restoration')->confirm()->after('reload');
    }

    /** Deletes for good: a record of a model that archives is deleted from the archive only (docs/deleting.md). */
    public static function delete(string $resource, bool $archived = true): self
    {
        return self::make('delete')->icon(Icon::Delete)->section(ActionSection::Archive)
            ->request('DELETE', $resource.'/{id}'.($archived ? '/permanently' : ''))->confirm()->tone('danger')
            ->after('reload');
    }

    public function icon(Icon $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function scope(string $scope): self
    {
        $this->scope = $scope;

        return $this;
    }

    /**
     * Done with several rows at once: `{selected}` in the address holds what each of them has under the key. A row is
     * offered to be picked where its `actions` name the action, so `can` is asked of it.
     */
    public function ofSelected(string $key): self
    {
        $this->selects = $key;

        return $this->scope(self::SCOPE_SELECTION);
    }

    /**
     * Goes to a page: of one record, or of another listing with a filter.
     *
     * @param  array<string, string>  $query  parameters of the listing, `{key}` filled from the row
     */
    public function navigate(string $resource, ?string $id = '{id}', array $query = []): self
    {
        $this->kind = 'navigate';
        $this->to = $query === []
            ? ['resource' => $resource, 'id' => $id]
            : ['resource' => $resource, 'query' => $query];

        return $this;
    }

    public function form(string $uri): self
    {
        $this->kind = 'form';
        $this->uri = $uri;

        return $this;
    }

    public function request(string $method, string $uri): self
    {
        $this->kind = 'request';
        $this->method = $method;
        $this->uri = $uri;

        return $this;
    }

    public function download(string $uri): self
    {
        $this->kind = 'download';
        $this->uri = $uri;

        return $this;
    }

    /** `page`, `dialog` or `new_tab`. */
    public function target(string $target): self
    {
        $this->target = $target;

        return $this;
    }

    /**
     * `reload`, `none`, or where to go: `open_record` of the resource, its id taken from the answer of the write,
     * or `open_listing` of the resource.
     */
    public function after(string $after, ?string $resource = null): self
    {
        if (in_array($after, ['open_record', 'open_listing'], true) !== ($resource !== null)) {
            throw new LogicException("Action {$this->name}: only open_record and open_listing go to a resource, and they name it.");
        }

        if ($resource !== null && $this->kind === 'navigate') {
            throw new LogicException("Action {$this->name} already goes somewhere.");
        }

        $this->after = $after;
        $this->to = match ($after) {
            'open_record' => ['resource' => $resource, 'id' => '{id}'],
            'open_listing' => ['resource' => $resource],
            default => $this->kind === 'navigate' ? $this->to : null,
        };

        return $this;
    }

    public function confirm(): self
    {
        $this->confirm = true;

        return $this;
    }

    /** `primary` or `danger`. */
    public function tone(string $tone): self
    {
        $this->tone = $tone;

        return $this;
    }

    /** The heading a record's action stands under in the menu of its page; every one of them has one. */
    public function section(ActionSection $section): self
    {
        $this->section = $section;

        return $this;
    }

    /** Has a button beside the menu of the record's page too, where the page is wide enough for it. */
    public function prominent(): self
    {
        $this->prominent = true;

        return $this;
    }

    /** A row action asks the row unless a subject is given; any other action names its subject. */
    public function can(string $ability, mixed $subject = null): self
    {
        $this->ability = $ability;
        $this->subject = $subject;

        return $this;
    }

    /** What the Policy is asked about beside the row: whose the contact is that several people share. */
    public function beside(?Model ...$others): self
    {
        $this->beside = array_values(array_filter($others));

        return $this;
    }

    /** Asks the Policy of a record the row has loaded, not of the row itself. */
    public function on(string $relation): self
    {
        $this->relation = $relation;

        return $this;
    }

    /** Whether each row says if the action holds for it. */
    public function isAskedOfRows(): bool
    {
        return in_array($this->scope, [self::SCOPE_ROW, self::SCOPE_SELECTION], true);
    }

    public function isFor(string $scope): bool
    {
        return $this->scope === $scope;
    }

    public function allows(User $user, ?Model $row = null): bool
    {
        if ($this->ability === null) {
            throw new LogicException("Action {$this->name} stands on no Policy method.");
        }

        $subject = $this->subject ?? $this->subjectOf($row);

        return $subject !== null && $user->can($this->ability, $this->beside === [] ? $subject : [$subject, ...$this->beside]);
    }

    /** @return array<string, mixed> */
    public function toMeta(string $label, ?string $confirmation): array
    {
        if ($this->kind === null) {
            throw new LogicException("Action {$this->name} does not say what it does.");
        }

        return array_filter([
            'name' => $this->name,
            'label' => $label,
            'icon' => $this->icon?->value,
            'scope' => $this->scope,
            'selects' => $this->selects,
            'kind' => $this->kind,
            'to' => $this->to,
            'uri' => $this->uri,
            'method' => $this->method,
            'target' => $this->target,
            'after' => $this->after,
            'confirm' => $this->confirm ? $confirmation : null,
            'tone' => $this->tone,
            ...$this->scope === self::SCOPE_RECORD ? $this->placeInMenu() : [],
        ], static fn (mixed $value): bool => $value !== null);
    }

    /** @return array{section: array{name: string, label: string, order: int}, prominent: true|null} */
    private function placeInMenu(): array
    {
        if (! $this->section instanceof ActionSection) {
            throw new LogicException("Action {$this->name} of a record stands in no section.");
        }

        return [
            'section' => $this->section->toMeta(),
            'prominent' => $this->prominent ? true : null,
        ];
    }

    public function asksConfirmation(): bool
    {
        return $this->confirm;
    }

    private function subjectOf(?Model $row): ?Model
    {
        if (! $row instanceof Model || $this->relation === null) {
            return $row;
        }

        // Only what the listing loaded is asked, so a row never starts a query.
        $related = $row->relationLoaded($this->relation) ? $row->getRelation($this->relation) : null;

        return $related instanceof Model ? $related : null;
    }
}
