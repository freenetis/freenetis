<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Contact;
use App\Models\File;
use App\Models\FileCategory;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Soubory a to, k čemu jsou připnuté.
 *
 * Práva k nim tu nejsou, protože nejsou kde: obě tabulky práv staré verze
 * zanikly a přístup k souborům drží role (F2b.4).
 */
class FileSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->value('id');

        foreach (FileCategory::query()->get() as $index => $category) {
            $file = File::factory()->createOne([
                'name' => 'Dokument '.($index + 1).'.pdf',
                'file_category_id' => $category->id,
                'creator_id' => $author,
                'mime' => 'application/pdf',
            ]);

            if ($index === 0) {
                DB::table('address_points_files')->insertOrIgnore([
                    'address_point_id' => AddressPoint::query()->value('id'),
                    'file_id' => $file->id,
                ]);
                DB::table('tickets_files')->insertOrIgnore([
                    'ticket_id' => Ticket::query()->value('id'),
                    'file_id' => $file->id,
                ]);
            }
        }

        // Kontakt visí i na přípojném místě, ne jen na uživateli — tak ho
        // stará verze eviduje u míst, kde není člen.
        DB::table('address_points_contacts')->insertOrIgnore([
            'address_point_id' => AddressPoint::query()->value('id'),
            'contact_id' => Contact::query()->value('id'),
            'comment' => 'Správce domu',
        ]);
    }
}
