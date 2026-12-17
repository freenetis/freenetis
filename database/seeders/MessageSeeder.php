<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ApiAccount;
use App\Models\ApiAccountLog;
use App\Models\CommentsThread;
use App\Models\ConnectionRequest;
use App\Models\Contact;
use App\Models\EmailQueue;
use App\Models\Enums\ConnectionRequestState;
use App\Models\Enums\EmailState;
use App\Models\Enums\SelfCancel;
use App\Models\Enums\SmsDirection;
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
use Database\Factories\EmailQueueFactory;
use Database\Factories\MailMessageFactory;
use Database\Factories\SmsMessageFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The messages members are sent and redirected to, and the traces sending leaves.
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
            ['Upomínka dluhu', Message::DEBTOR, SelfCancel::Disabled, 'Evidujeme u Vás nedoplatek na členských příspěvcích. Uhraďte jej prosím, jinak bude připojení omezeno.'],
            ['Upozornění na platbu', Message::PAYMENT_NOTICE, SelfCancel::Member, 'Stav Vašeho kreditu nestačí na příspěvek za příští měsíc. Prosíme o včasnou úhradu.'],
            ['Přerušené členství', Message::INTERRUPTED_MEMBERSHIP, SelfCancel::Disabled, 'Vaše členství je přerušeno. Pro obnovení připojení kontaktujte kancelář sdružení.'],
            ['Odstávka sítě', Message::USER, SelfCancel::IpAddress, 'Ve čtvrtek mezi 8. a 12. hodinou proběhne plánovaná odstávka z důvodu výměny zařízení.'],
        ] as [$name, $type, $selfCancel, $text]) {
            $message = Message::factory()->createOne([
                'name' => $name,
                'type' => $type,
                'self_cancel' => $selfCancel,
                'ignore_whitelist' => false,
                'text' => '<p>'.$text.'</p>',
                'email_text' => '<p>'.$text.'</p>',
                'sms_text' => $text,
            ]);

            MessagesAutomaticalActivation::factory()->createOne(['message_id' => $message->id, 'email_enabled' => true]);

            $messages[] = $message;
        }

        return $messages;
    }

    /** @param  list<Message>  $messages */
    private function redirect(array $messages): void
    {
        // Redirection lands on what members connect from, not on the gateways.
        $addresses = IpAddress::query()->where('dhcp', true)->orderBy('id')->limit(6)->get();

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

        foreach (MailMessageFactory::MAILS as $index => [$subject, $body]) {
            MailMessage::factory()->createOne([
                'from_id' => $users[$index % 2],
                'to_id' => $users[($index + 1) % 2] ?? $users[0],
                'subject' => $subject,
                'body' => $body,
                'readed' => $index > 1,
            ]);
        }

        $this->queues(User::query()->orderBy('id')->firstOrFail());

        LogQueue::factory()->createOne([
            'closed_by_user_id' => $users[0],
            'closed_at' => now()->subDay(),
            'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'log_queue'])->id,
        ]);

        Log::factory()->createOne([
            'user_id' => $users[0],
            'table_name' => 'members',
            'object_id' => Member::ASSOCIATION,
        ]);
    }

    /** What the office sent out: e-mails and text messages to the members' own contacts. */
    private function queues(User $sender): void
    {
        $emails = $this->contacts(Contact::EMAIL);
        $phones = $this->contacts(Contact::PHONE);

        foreach (EmailQueueFactory::MAILS as $index => [$subject, $body]) {
            EmailQueue::factory()->createOne([
                'to' => $emails[$index] ?? 'kancelar@spolek.example',
                'subject' => $subject,
                'body' => '<p>'.$body.'</p>',
                'body_plain_text' => $body,
                'state' => $index === 0 ? EmailState::New : EmailState::Sent,
            ]);
        }

        foreach (SmsMessageFactory::TEXTS as $index => $text) {
            SmsMessage::factory()->createOne([
                'user_id' => $sender->id,
                'text' => $text,
                'sender' => '420774100200',
                'receiver' => '420'.($phones[$index] ?? '777000111'),
                'type' => SmsDirection::Sent,
                'state' => $index === 3 ? 2 : 0,
            ]);
        }
    }

    /** @return list<string> */
    private function contacts(int $type): array
    {
        $values = [];

        foreach (Contact::query()->where('type', $type)->orderBy('id')->limit(10)->pluck('value') as $value) {
            if (is_string($value)) {
                $values[] = $value;
            }
        }

        return $values;
    }

    private function requests(): void
    {
        $office = User::query()->where('member_id', Member::ASSOCIATION)->value('id');
        $members = Member::query()->where('type', 2)->where('id', '!=', Member::ASSOCIATION)->orderBy('id')->limit(3)->get();

        foreach ([
            [ConnectionRequestState::Undecided, 'Nový notebook dcery.'],
            [ConnectionRequestState::Approved, 'Vyměnil jsem router za nový, prosím o zapsání.'],
            [ConnectionRequestState::Rejected, 'Televize v obýváku.'],
        ] as $index => [$state, $comment]) {
            $decided = $state !== ConnectionRequestState::Undecided;

            ConnectionRequest::factory()->createOne([
                'member_id' => $members[$index]->id ?? Member::ASSOCIATION,
                'added_user_id' => User::query()->where('member_id', $members[$index]->id ?? Member::ASSOCIATION)->value('id'),
                'state' => $state,
                'created_at' => now()->subDays(2 + 3 * $index),
                'decided_user_id' => $decided ? $office : null,
                'decided_at' => $decided ? now()->subDays(1 + 3 * $index) : null,
                'subnet_id' => Subnet::query()->orderBy('id')->value('id'),
                'ip_address' => '10.10.0.'.(200 + $index),
                'comment' => $comment,
                'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'connection_request'])->id,
            ]);
        }
    }

    private function api(): void
    {
        $account = ApiAccount::factory()->createOne(['username' => 'monitoring', 'user_id' => User::query()->value('id')]);
        ApiAccountLog::factory()->createOne([
            'api_account_id' => $account->id,
            'responsible_user_id' => User::query()->value('id'),
            'description' => 'GET /members',
        ]);
    }
}
