<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Tables\Fixtures;

use App\Http\Tables\Schema\Table;
use App\Models\IpAddress;
use App\Models\Ticket;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Asks a table for a page the way an address would, without a route.
 */
trait AsksTables
{
    protected function tearDown(): void
    {
        TicketProbeTable::forget();
        AddressProbeTable::forget();

        parent::tearDown();
    }

    /**
     * The values of one attribute down the page the address asks for.
     *
     * @template TModel of Model
     *
     * @param  Table<Model|null>  $table
     * @param  Builder<TModel>  $source
     * @param  array<string, mixed>  $address
     * @return list<mixed>
     */
    protected function ask(Table $table, Builder $source, array $address, string $attribute): array
    {
        $rows = $table->rows($source, Request::create('/app/v1/probe', 'GET', $address));

        return array_values(array_map(
            static fn (Model $row): mixed => $row->getAttribute($attribute),
            $rows->items(),
        ));
    }

    /**
     * @param  mixed  $described  a list of columns, filters or actions of a description
     * @return list<string>
     */
    protected function namesOf(mixed $described): array
    {
        $names = [];

        foreach (is_array($described) ? $described : [] as $one) {
            $names[] = is_array($one) && is_string($one['name'] ?? null) ? $one['name'] : '';
        }

        return $names;
    }

    /**
     * The status the address would answer with.
     *
     * @template TModel of Model
     *
     * @param  Table<Model|null>  $table
     * @param  Builder<TModel>  $source
     * @param  array<string, mixed>  $address
     */
    protected function statusOf(Table $table, Builder $source, array $address): int
    {
        try {
            $table->rows($source, Request::create('/app/v1/probe', 'GET', $address));
        } catch (HttpExceptionInterface $refusal) {
            return $refusal->getStatusCode();
        }

        return 200;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function ticket(array $attributes = []): Ticket
    {
        return Ticket::factory()->createOne(['priority' => 2, 'create_date' => '2025-06-01 12:00:00', ...$attributes]);
    }

    /**
     * Tickets by their titles, in the order given.
     *
     * @param  array<string, array<string, mixed>>  $tickets
     */
    protected function tickets(array $tickets): void
    {
        foreach ($tickets as $title => $attributes) {
            $this->ticket(['title' => $title, ...$attributes]);
        }
    }

    protected function address(string $address, bool $dhcp = false): IpAddress
    {
        return IpAddress::factory()->createOne(['ip_address' => $address, 'dhcp' => $dhcp]);
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $ask
     * @return TReturn
     */
    protected function in(string $language, Closure $ask): mixed
    {
        $before = app()->getLocale();
        app()->setLocale($language);

        try {
            return $ask();
        } finally {
            app()->setLocale($before);
        }
    }
}
