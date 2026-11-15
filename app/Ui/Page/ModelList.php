<?php

declare(strict_types=1);

namespace App\Ui\Page;

use App\Ui\Envelope\UiPayload;

/**
 * Seznam záznamů v obálce `_instance`, jak ho stará verze posílá
 * u detailu (`{_instance: "Cloud_Model_Iterator", data: [...]}`).
 *
 * Ručně psané stránky frontendu si obsah vyzvedávají pod `data`, takže
 * holé pole by na nich zmizelo beze slova — výpis variabilních symbolů
 * člena přesně takhle mlčel. Jméno v obálce nikdo nečte, ale drží se
 * konvence staré verze, aby bylo poznat, co uvnitř je.
 */
final readonly class ModelList implements UiPayload
{
    /** @param list<array<string, mixed>> $records */
    public function __construct(
        private string $instance,
        private array $records,
    ) {}

    /** @return array{_instance: string, data: list<array<string, mixed>>} */
    public function toUiArray(): array
    {
        return ['_instance' => $this->instance, 'data' => $this->records];
    }
}
