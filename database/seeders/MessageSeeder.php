<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ApiAccount;
use App\Models\ApiAccountLog;
use App\Models\CommentsThread;
use App\Models\ConnectionRequest;
use App\Models\EmailQueue;
use App\Models\IpAddress;
use App\Models\Log;
use App\Models\LogQueue;
use App\Models\MailMessage;
use App\Models\Member;
use App\Models\Message;
use App\Models\MessagesAutomaticalActivation;
use App\Models\SmsMessage;
use App\Models\Subnet;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Zprávy, které se členům posílají a staví na jejich adresy.
 *
 * Přesměrování je zpráva pověšená na IP adresu — bez toho je výpis adres
 * na detailu člena sloupec plný „žádné přesměrování".
 */
class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $messages = $this->messages();
        $this->redirect($messages);
        $this->mail();
        $this->requests();
        $this->api();
    }

    /** @return list<Message> */
    private function messages(): array
    {
        $messages = [];

        foreach ([
            ['Upomínka dluhu', 2, false],
            ['Zrušení přesměrování', 3, true],
            ['Přerušené členství', 4, false],
        ] as [$name, $type, $selfCancel]) {
            $message = Message::factory()->createOne([
                'name' => $name,
                'type' => $type,
                'self_cancel' => $selfCancel,
                'ignore_whitelist' => false,
            ]);

            MessagesAutomaticalActivation::factory()->createOne(['message_id' => $message->id]);

            $messages[] = $message;
        }

        return $messages;
    }

    /** @param  list<Message>  $messages */
    private function redirect(array $messages): void
    {
        $addresses = IpAddress::query()->orderBy('id')->limit(6)->get();

        foreach ($addresses as $index => $address) {
            DB::table('messages_ip_addresses')->insertOrIgnore([
                'message_id' => $messages[$index % count($messages)]->id,
                'ip_address_id' => $address->id,
                'user_id' => User::query()->value('id'),
                'datetime' => now()->subDays($index)->toDateTimeString(),
                'comment' => null,
            ]);
        }
    }

    private function mail(): void
    {
        $users = User::query()->orderBy('id')->limit(2)->pluck('id')->all();

        MailMessage::factory()->createOne([
            'from_id' => $users[0],
            'to_id' => $users[1] ?? $users[0],
        ]);

        EmailQueue::factory()->createOne(['message_id' => Message::query()->value('id')]);
        SmsMessage::factory()->createOne(['user_id' => $users[0]]);

        LogQueue::factory()->createOne([
            'closed_by_user_id' => $users[0],
            'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'log'])->id,
        ]);

        Log::factory()->createOne([
            'user_id' => $users[0],
            'table_name' => 'members',
            'object_id' => Member::ASSOCIATION,
        ]);
    }

    private function requests(): void
    {
        foreach (Member::query()->orderBy('id')->limit(3)->get() as $index => $member) {
            ConnectionRequest::factory()->createOne([
                'member_id' => $member->id,
                'added_user_id' => User::query()->value('id'),
                'subnet_id' => Subnet::query()->value('id'),
                'ip_address' => '10.10.9.'.(10 + $index),
                'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'connection_request'])->id,
            ]);
        }
    }

    private function api(): void
    {
        $account = ApiAccount::factory()->createOne(['user_id' => User::query()->value('id')]);
        ApiAccountLog::factory()->createOne([
            'api_account_id' => $account->id,
            'responsible_user_id' => User::query()->value('id'),
        ]);
    }
}
