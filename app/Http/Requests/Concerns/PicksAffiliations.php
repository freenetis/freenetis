<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Exceptions\Conflict;
use App\Models\Affiliation;
use App\Models\Operator;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * A request over the rows picked in a listing (`Action::ofSelected()`): `?affiliations=1,2`. No route parameter names
 * a record, so what is asked and written runs in the tenant of the picked by {@see inTheirTenant()}.
 */
trait PicksAffiliations
{
    public const int MOST_PICKED = 200;

    private ?Operator $picked = null;

    private int $gone = 0;

    /** The operator of the picked affiliations, which it has loaded with their members in the order of the ids. */
    public function picked(): Operator
    {
        if ($this->picked instanceof Operator) {
            return $this->picked;
        }

        $asked = $this->query('affiliations');
        $ids = array_values(array_unique(explode(',', is_string($asked) ? $asked : '')));
        abort_if(! array_all($ids, static fn (string $id): bool => preg_match('/^[0-9]{1,18}$/', $id) === 1), 404);

        if (count($ids) > self::MOST_PICKED) {
            throw new Conflict((string) __('memberships.messages.too_many', ['most' => self::MOST_PICKED]));
        }

        $affiliations = Affiliation::query()->whereKey($ids)->whereHas('member')->with(['member', 'operator'])->orderBy('id')->get();
        abort_if($affiliations->isEmpty(), 404);
        $this->gone = count($ids) - $affiliations->count();

        if ($affiliations->unique('operator_id')->count() > 1) {
            throw new Conflict((string) __('memberships.messages.several_operators'));
        }

        $operator = $affiliations->first()->operator ?? abort(404);

        return $this->picked = $operator->setRelation('affiliations', $affiliations);
    }

    /** @return list<string> what to tell of the picked that somebody deleted or archived meanwhile */
    public function goneMeanwhile(): array
    {
        $this->picked();

        return $this->gone === 0 ? [] : [trans_choice('memberships.bulk.missing', $this->gone)];
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function inTheirTenant(Closure $callback): mixed
    {
        return app(Tenancy::class)->within($this->picked()->tenant_id, $callback);
    }

    public function validateResolved(): void
    {
        $this->inTheirTenant(function (): void {
            parent::validateResolved();
        });
    }

    private function mayApprove(): Response
    {
        $may = Gate::inspect('approveSeveral', Affiliation::class);

        return $may->denied() ? $may : $this->mayAll('approveAmongOthers', static fn (Affiliation $affiliation): bool => $affiliation->isApplicant());
    }

    /** @param  (Closure(Affiliation): bool)|null  $about  which of them are asked about; all where it is not given */
    private function mayAll(string $ability, ?Closure $about = null): Response
    {
        foreach ($this->picked()->affiliations as $affiliation) {
            $answer = ! $about instanceof Closure || $about($affiliation) ? Gate::inspect($ability, $affiliation) : Response::allow();

            if ($answer->denied()) {
                return $answer;
            }
        }

        return Response::allow();
    }
}
