<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ApprovalTemplate;
use App\Models\ApprovalTemplateItem;
use App\Models\ApprovalType;
use App\Models\CommentsThread;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\JobReportMaterial;
use App\Models\Material;
use App\Models\Request;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;

/**
 * Práce, výkazy a schvalování.
 *
 * Výkaz patří k tiketu a k uživateli, který ho odvedl; nad ním stojí
 * schvalovací šablona a hlasy, podle kterých se rozhoduje.
 */
class WorkSeeder extends Seeder
{
    public function run(): void
    {
        $template = ApprovalTemplate::factory()->createOne(['name' => 'Běžná práce']);

        foreach (ApprovalType::query()->get() as $index => $type) {
            ApprovalTemplateItem::factory()->createOne([
                'approval_template_id' => $template->id,
                'approval_type_id' => $type->id,
                'priority' => $index + 1,
            ]);
        }

        $material = Material::factory()->createOne(['name' => 'Kabel UTP']);

        foreach (Ticket::query()->whereNotNull('user_id')->orderBy('id')->limit(4)->get() as $ticket) {
            $report = JobReport::factory()->createOne([
                'user_id' => $ticket->user_id,
                'ticket_id' => $ticket->id,
                'added_by_id' => $ticket->user_id,
                'approval_template_id' => $template->id,
                'description' => 'Výkaz k tiketu '.$ticket->id,
            ]);

            JobReportMaterial::factory()->createOne([
                'job_report_id' => $report->id,
                'material_id' => $material->id,
                'added_by_id' => $ticket->user_id,
            ]);

            Job::factory()->createOne([
                'job_report_id' => $report->id,
                'ticket_id' => $ticket->id,
                'user_id' => $ticket->user_id,
                'added_by_id' => $ticket->user_id,
                'approval_template_id' => $template->id,
                'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'job'])->id,
            ]);
        }

        $request = Request::factory()->createOne([
            'user_id' => User::query()->value('id'),
            'approval_template_id' => $template->id,
            'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'request'])->id,
        ]);

        Vote::factory()->createOne([
            'user_id' => User::query()->value('id'),
            'fk_id' => $request->id,
        ]);
    }
}
