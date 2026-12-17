<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\IpAddress;
use App\Models\Message;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * The redirection of an address can be cancelled and looked at only where
 * there is one, and the policy reads that from what the listing loaded.
 */
class IpAddressPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([Module::Networks, Module::Notification, Module::Redirection] as $module) {
            app(Settings::class)->set($module->setting(), true);
        }
    }

    #[DataProvider('rights')]
    public function test_a_redirected_address_asks_for_the_right(string $ability, string $permission): void
    {
        $address = $this->address(redirected: true)->load('messages');

        $this->assertTrue($this->userWith($permission)->can($ability, $address));
        $this->assertFalse($this->userWith('members.view')->can($ability, $address));
    }

    #[DataProvider('rights')]
    public function test_an_address_that_is_not_redirected_offers_nothing(string $ability, string $permission): void
    {
        $address = $this->address(redirected: false)->load('messages');

        $answer = Gate::forUser($this->userWith($permission))->inspect($ability, $address);

        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** Asking a row must cost no query, so messages nobody loaded count as none. */
    #[DataProvider('rights')]
    public function test_it_reads_only_the_messages_that_were_loaded(string $ability, string $permission): void
    {
        $address = $this->address(redirected: true);
        $reader = $this->userWith($permission);

        // The reader's permissions are read once, before the counting starts.
        $this->assertFalse($reader->can($ability, $address));

        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $this->assertFalse($reader->can($ability, $address));
        $this->assertSame(0, $queries, 'Asking about a row asked the database.');
        $this->assertTrue($reader->can($ability, $address->load('messages')));
    }

    /** Redirection stands on networks and notifications, so it is off while either of them is. */
    #[DataProvider('rightsAndModules')]
    public function test_a_reader_with_the_right_is_told_there_is_no_redirection_while_the_module_is_off(
        string $ability,
        string $permission,
        Module $module,
    ): void {
        $address = $this->address(redirected: true)->load('messages');
        app(Settings::class)->set($module->setting(), false);

        $answer = Gate::forUser($this->userWith($permission))->inspect($ability, $address);
        $this->assertFalse($answer->allowed());
        $this->assertSame(404, $answer->status());

        $answer = Gate::forUser($this->userWith('members.view'))->inspect($ability, $address);
        $this->assertFalse($answer->allowed());
        $this->assertNull($answer->status());
    }

    /** @return array<string, array{string, string}> */
    public static function rights(): array
    {
        return [
            'cancelRedirection' => ['cancelRedirection', 'redirect.delete'],
            'previewRedirection' => ['previewRedirection', 'messages.member.view'],
        ];
    }

    /** @return array<string, array{string, string, Module}> */
    public static function rightsAndModules(): array
    {
        $cases = [];

        foreach (self::rights() as $name => [$ability, $permission]) {
            foreach ([Module::Redirection, Module::Networks, Module::Notification] as $module) {
                $cases["{$name}, {$module->value} off"] = [$ability, $permission, $module];
            }
        }

        return $cases;
    }

    private function address(bool $redirected): IpAddress
    {
        $address = IpAddress::factory()->createOne(['ip_address' => '10.0.0.1']);

        if ($redirected) {
            DB::table('messages_ip_addresses')->insert([
                'message_id' => Message::factory()->createOne()->id,
                'ip_address_id' => $address->id,
                'datetime' => now(),
            ]);
        }

        return $address;
    }
}
