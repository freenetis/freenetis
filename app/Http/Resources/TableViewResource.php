<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Tables\Schema\ViewCheck;
use App\Models\TableView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

/**
 * A saved view as its listing will use it for the reader, with what it lost since it was saved.
 *
 * @property-read TableView $resource
 */
final class TableViewResource extends JsonResource
{
    private ?ViewCheck $check = null;

    public function checkedBy(ViewCheck $check): self
    {
        $this->check = $check;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $view = $this->resource;
        $reader = $request->user();

        if (! $reader instanceof User || ! $this->check instanceof ViewCheck) {
            throw new LogicException('A saved view is answered to a reader, checked against its listing.');
        }

        $checked = $this->check->prune($view->definition);

        return [
            'id' => $view->id,
            'name' => $view->name,
            'mine' => $view->isOwnedBy($reader),
            'is_public' => $view->is_public,
            'is_public_default' => $view->is_public_default,
            'definition' => $checked['definition'],
            'dropped' => $checked['dropped'],
            'actions' => array_values(array_filter(
                ['update', 'delete'],
                static fn (string $action): bool => $reader->can($action, $view),
            )),
        ];
    }
}
