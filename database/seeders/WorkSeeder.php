<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ApprovalTemplate;
use App\Models\ApprovalTemplateItem;
use App\Models\ApprovalType;
use App\Models\CommentsThread;
use App\Models\Enums\ApprovalState;
use App\Models\Enums\JobReportState;
use App\Models\Enums\RequestKind;
use App\Models\Enums\TicketState;
use App\Models\Enums\VoteChoice;
use App\Models\Enums\VotedKind;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\JobReportMaterial;
use App\Models\Material;
use App\Models\Member;
use App\Models\Request;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;

/**
 * Works, their reports and the approval above them: a report belongs to a ticket and to the user who did the work.
 */
class WorkSeeder extends Seeder
{
    /** @var list<array{string, string, float, int}> material, units, unit price, how much of it a job took */
    private const array MATERIALS = [
        ['Kabel UTP Cat5e venkovní', 'm', 9.5, 25],
        ['Konektor RJ45', 'ks', 3.0, 4],
        ['Napájecí adaptér PoE 24 V', 'ks', 190.0, 1],
        ['Router MikroTik hAP ac²', 'ks', 1490.0, 1],
    ];

    /** @var list<array{string, float, int}> what was done, hours and kilometres, in the order of the tickets that are done */
    private const array JOBS = [
        ['Výměna zkorodovaného konektoru u antény, přeměření signálu', 1.5, 12],
        ['Demontáž antény, montáž na nové adrese a zaměření signálu', 3.0, 8],
        ['Změna tarifu a úprava omezení rychlosti na AP', 0.5, 0],
    ];

    public function run(): void
    {
        $technician = User::query()->where('member_id', Member::ASSOCIATION)->firstOrFail();
        $template = ApprovalTemplate::factory()->createOne(['name' => 'Běžná práce', 'state' => 1]);

        foreach (ApprovalType::query()->orderBy('id')->get() as $index => $type) {
            ApprovalTemplateItem::factory()->createOne([
                'approval_template_id' => $template->id,
                'approval_type_id' => $type->id,
                'priority' => $index + 1,
            ]);
        }

        $materials = [];

        foreach (self::MATERIALS as [$name, $units, $price]) {
            $materials[] = Material::factory()->createOne(['name' => $name, 'default_units' => $units, 'default_unit_price' => $price]);
        }

        $done = Ticket::query()->where('state', TicketState::Done)->orderBy('id')->limit(count(self::JOBS))->get();

        foreach ($done as $index => $ticket) {
            $this->work($ticket, $technician, $template, $materials[$index % count($materials)], $index);
        }

        $this->request($technician, $template);
    }

    private function work(Ticket $ticket, User $technician, ApprovalTemplate $template, Material $material, int $index): void
    {
        $report = JobReport::factory()->createOne([
            'user_id' => $technician->id,
            'ticket_id' => $ticket->id,
            'added_by_id' => $technician->id,
            'approval_template_id' => $template->id,
            'description' => 'Tiket '.$ticket->id.': '.$ticket->title,
            'state' => $index === 0 ? JobReportState::Closed : JobReportState::New,
            'price_per_hour' => 200,
            'price_per_km' => 6,
        ]);

        $this->used($report, $material, $technician, self::MATERIALS[$index % count(self::MATERIALS)][3]);

        [$description, $hours, $km] = self::JOBS[$index % count(self::JOBS)];

        $job = Job::factory()->createOne([
            'job_report_id' => $report->id,
            'ticket_id' => $ticket->id,
            'user_id' => $technician->id,
            'added_by_id' => $technician->id,
            'approval_template_id' => $template->id,
            'description' => $description,
            'date' => $ticket->done_date?->toDateString() ?? now()->toDateString(),
            'create_date' => $ticket->done_date ?? now(),
            'hours' => $hours,
            'km' => $km,
            'suggest_amount' => (int) (200 * $hours + 6 * $km),
            'state' => $index === 0 ? ApprovalState::Approved : ApprovalState::Open,
            'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'job'])->id,
        ]);

        $this->vote($technician, VotedKind::Work, $job->id, 'Odpovídá odvedené práci.');
    }

    private function used(JobReport $report, Material $material, User $technician, int $quantity): void
    {
        JobReportMaterial::factory()->createOne([
            'job_report_id' => $report->id,
            'material_id' => $material->id,
            'added_by_id' => $technician->id,
            'quantity' => $quantity,
            'units' => $material->default_units,
            'unit_price' => $material->default_unit_price,
        ]);
    }

    private function vote(User $voter, VotedKind $kind, int $subject, string $comment): void
    {
        Vote::factory()->createOne([
            'user_id' => $voter->id,
            'type' => $kind,
            'fk_id' => $subject,
            'vote' => VoteChoice::Agree,
            'priority' => 1,
            'comment' => $comment,
        ]);
    }

    private function request(User $technician, ApprovalTemplate $template): void
    {
        foreach ([
            [RequestKind::Proposal, 'Nákup dvou antén pro spoj na vodojem', 7800, ApprovalState::Open],
            [RequestKind::Support, 'Příspěvek na pronájem střechy sokolovny', 3000, ApprovalState::Approved],
        ] as $index => [$kind, $description, $amount, $state]) {
            $request = Request::factory()->createOne([
                'user_id' => $technician->id,
                'approval_template_id' => $template->id,
                'type' => $kind,
                'description' => $description,
                'suggest_amount' => $amount,
                'date' => now()->subWeeks(1 + 2 * $index)->toDateString(),
                'state' => $state,
                'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'request'])->id,
            ]);

            $this->vote($technician, VotedKind::Request, $request->id, 'Souhlasím.');
        }
    }
}
