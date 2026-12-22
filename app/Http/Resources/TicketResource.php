<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsMoments;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Ticket;
use App\Support\Html\PlainText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

/**
 * A ticket as a listing shows it.
 *
 * @mixin Ticket
 *
 * @property Ticket $resource
 */
final class TicketResource extends JsonResource
{
    use FormatsMoments;
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'state' => $this->state,
            'type' => $this->type,
            'type_name' => $this->whenLoaded(
                'ticketType',
                fn (): ?string => $this->ticketType?->translatedIn(App::getLocale()),
            ),
            'title' => $this->title,
            'comment' => PlainText::of($this->comment),
            'priority' => $this->priority,
            'create_date' => $this->moment($this->create_date),
            'actions' => $this->actions(),
        ];
    }
}
