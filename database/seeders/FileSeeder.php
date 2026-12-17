<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Contact;
use App\Models\Enums\FileCategoryKind;
use App\Models\File;
use App\Models\FileCategory;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Files and what they are pinned to; who may read them is a matter of roles, not of rows here.
 */
class FileSeeder extends Seeder
{
    /** @var list<array{FileCategoryKind, string, string, int, string|null}> category, name, MIME type, size, comment */
    private const array FILES = [
        [FileCategoryKind::Contract, 'smlouva-o-pripojeni-novak.pdf', 'application/pdf', 184_320, 'Smlouva o připojení'],
        [FileCategoryKind::Contract, 'smlouva-o-pripojeni-dvorak.pdf', 'application/pdf', 181_112, null],
        [FileCategoryKind::ContractScans, 'prihlaska-clena-svobodova.pdf', 'application/pdf', 912_004, 'Podepsaná přihláška'],
        [FileCategoryKind::DevicePhotos, 'ap-sokolovna-stozar.jpg', 'image/jpeg', 2_415_870, 'Stav po výměně antény'],
        [FileCategoryKind::DevicePhotos, 'rozvadec-mladoticka.jpg', 'image/jpeg', 1_980_233, null],
        [FileCategoryKind::TicketAttachments, 'poskozeny-kabel.jpg', 'image/jpeg', 1_204_518, 'Fotka od člena'],
    ];

    public function run(): void
    {
        $author = User::query()->where('member_id', Member::ASSOCIATION)->value('id');
        $place = AddressPoint::query()->orderBy('id')->value('id');

        foreach (self::FILES as [$kind, $name, $mime, $size, $comment]) {
            $file = File::factory()->createOne([
                'name' => $name,
                'mime' => $mime,
                'size' => $size,
                'comment' => $comment,
                'file_category_id' => FileCategory::query()->where('type', $kind)->value('id'),
                'creator_id' => $author,
            ]);

            if ($kind === FileCategoryKind::DevicePhotos) {
                DB::table('address_points_files')->insertOrIgnore(['address_point_id' => $place, 'file_id' => $file->id]);
            }

            if ($kind === FileCategoryKind::TicketAttachments) {
                DB::table('tickets_files')->insertOrIgnore([
                    'ticket_id' => Ticket::query()->where('title', 'Poškozený kabel')->value('id') ?? Ticket::query()->value('id'),
                    'file_id' => $file->id,
                ]);
            }
        }

        // A contact can hang on a place too: that is how the legacy app keeps one where there is no member.
        $caretaker = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '577341208']);
        DB::table('address_points_contacts')->insertOrIgnore([
            'address_point_id' => $place,
            'contact_id' => $caretaker->id,
            'comment' => 'Správce sokolovny',
        ]);
    }
}
