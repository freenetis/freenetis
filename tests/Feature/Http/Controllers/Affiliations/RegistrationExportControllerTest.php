<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Affiliations;

use App\Models\Affiliation;
use App\Models\BankAccount;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Device;
use App\Models\DeviceEngineer;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Subnet;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VariableSymbol;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\MakesAddresses;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** `GET /app/v1/affiliations/{affiliation}/registration-export`, the application for membership to be printed. */
class RegistrationExportControllerTest extends TestCase
{
    use MakesAddresses;
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    private const string JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gMzAK/9sAQwAbEhQXFBEbFxYXHhwbIChCKyglJShROj0wQmBVZWRfVV1baniZgWpxkHNbXYW1hpCeo6utq2eAvMm6pseZqKuk/9sAQwEcHh4oIyhOKytOpG5dbqSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSkpKSk/8AAEQgABAAIAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A5miiigD/2Q==';

    private const string RIGHT = 'members.registration_export.view';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('files');
        app(Settings::class)->set(Module::Finance->setting(), true);
        app(Settings::class)->set(Module::Networks->setting(), true);
    }

    public function test_it_is_read_by_who_has_the_right_to_it(): void
    {
        $affiliation = $this->affiliationOf($this->member());

        $this->getJson($this->address($affiliation))->assertUnauthorized();
        $this->export($affiliation, reader: $this->userWith('members.view'))->assertForbidden();
        $this->export($affiliation)->assertOk();
        $this->export($affiliation, reader: $this->grant(User::factory()->createOne(['member_id' => $affiliation->member_id]), self::RIGHT.'.own'))->assertOk();
        $this->export($affiliation, reader: $this->userWith(self::RIGHT.'.own'))->assertForbidden();
    }

    public function test_an_applicant_and_a_former_member_have_one_and_a_customer_does_not(): void
    {
        $this->export($this->affiliate(Member::factory()->createOne(), ['type' => Affiliation::APPLICANT]))->assertOk();
        $this->export($this->affiliate(Member::factory()->createOne(), ['type' => Affiliation::FORMER, 'leaving_date' => '2020-01-01']))->assertOk();
        $this->export($this->affiliate(Member::factory()->createOne(), ['kind' => AffiliationKind::Customer, 'type' => null]))->assertForbidden();
    }

    public function test_an_archived_member_has_none(): void
    {
        $member = $this->member();
        $affiliation = $this->affiliationOf($member);
        $member->delete();

        $this->export($affiliation)->assertNotFound();
    }

    #[DataProvider('formats')]
    public function test_the_format_is_one_of_two(string $query): void
    {
        $affiliation = $this->affiliationOf($this->member());

        $this->actingAs($this->userWith(self::RIGHT))
            ->getJson("/app/v1/affiliations/{$affiliation->id}/registration-export{$query}")
            ->assertUnprocessable()->assertJsonValidationErrors('format');
    }

    /** @return array<string, array{string}> */
    public static function formats(): array
    {
        return ['none' => [''], 'another' => ['?format=docx'], 'a list' => ['?format[]=pdf']];
    }

    public function test_it_is_a_file_shown_by_the_browser_and_kept_by_nobody(): void
    {
        $affiliation = $this->affiliationOf($this->member(['name' => 'Žaneta "Nová" / Řehoř']));

        $pdf = $this->export($affiliation, 'pdf')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="prihlaska-zaneta-nova-rehor.pdf"')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('%PDF-', (string) $pdf->getContent());
        $this->assertStringContainsString('no-store', (string) $pdf->headers->get('Cache-Control'));

        $html = $this->export($affiliation)->assertOk()->assertHeader('Content-Disposition', 'inline; filename="prihlaska-zaneta-nova-rehor.html"');
        $this->assertStringContainsString("default-src 'none'", (string) $html->headers->get('Content-Security-Policy'));
        $html->assertSee('Žaneta &quot;Nová&quot; / Řehoř', false);
    }

    public function test_the_member_is_described_by_the_main_user(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);
        $affiliation = $this->affiliationOf($member);
        $affiliation->update(['entrance_date' => '2020-02-01']);
        EnumTypeName::factory()->createOne(['id' => EnumTypeName::CONTACT_TYPES]);
        foreach ([Contact::JABBER => 'Jabber', Contact::SKYPE => 'Skype'] as $id => $name) {
            EnumType::factory()->createOne(['id' => $id, 'type_id' => EnumTypeName::CONTACT_TYPES, 'value' => $name]);
        }
        $user = $this->mainUserOf($member, ['birthday' => '1980-05-07']);
        $this->contact($user, Contact::EMAIL, 'prvni@example.org');
        $this->contact($user, Contact::EMAIL, 'a-druhy@example.org');
        $this->contact($user, Contact::PHONE, '777111222', '420');
        $this->contact($user, Contact::PHONE, '608333444');
        $this->contact($user, Contact::JABBER, 'jan@jabber.example');
        $this->contact($user, Contact::SKYPE, 'jan.skype');
        $this->contact(User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::Other]), Contact::PHONE, '999888777');

        $page = $this->text($this->export($affiliation));

        $this->assertStringContainsString("ID člena (podle freenetisu) {$member->id}", $page);
        $this->assertStringContainsString('Horní náměstí 367/5 Slavičín-Slavičín 76321', $page);
        $this->assertStringContainsString('E-mail prvni@example.org Datum narození 7. 5. 1980', $page);
        $this->assertStringContainsString('Telefon 608333444 420777111222', $page);
        $this->assertStringContainsString('Jabber: jan@jabber.example Skype: jan.skype', $page);
        $this->assertStringContainsString('Datum vstupu 1. 2. 2020', $page);
        $this->assertStringNotContainsString('999888777', $page);
        $this->assertStringNotContainsString('a-druhy', $page);
    }

    public function test_a_member_nobody_is_the_main_user_of_leaves_the_places_empty(): void
    {
        $affiliation = $this->affiliationOf($this->member(['address_point_id' => $this->point(null, street: null)->id, 'user_id' => null]));
        $this->contact(User::factory()->createOne(), Contact::EMAIL, 'cizi@example.org');
        $this->subnetOf(User::factory()->createOne(), 'Cizí síť');

        $page = $this->text($this->export($affiliation));

        $this->assertStringContainsString('E-mail Datum narození Telefon Variabilní symbol ICQ, Jabber, Skype, apod. Podsíť Technik Datum vstupu', $page);
        $this->export($affiliation, 'pdf')->assertOk();
    }

    public function test_every_subnet_and_engineer_of_the_devices_is_listed_once(): void
    {
        $member = $this->member();
        $user = $this->mainUserOf($member);
        $first = $this->subnetOf($user, 'Beta');
        $this->subnetOf($user, 'Alfa');
        IpAddress::factory()->createOne(['iface_id' => $first->ifaces()->firstOrFail()->id, 'subnet_id' => Subnet::query()->where('name', 'Beta')->firstOrFail()->id]);
        foreach (['Zeman', 'Bureš'] as $surname) {
            DeviceEngineer::factory()->createOne(['device_id' => $first->id, 'user_id' => User::factory()->createOne(['surname' => $surname])->id]);
        }

        $this->assertStringContainsString('Podsíť Alfa Beta Technik Bureš, Zeman', $this->text($this->export($this->affiliationOf($member))));
    }

    public function test_without_an_engineer_it_names_who_added_the_member(): void
    {
        $member = $this->member(['user_id' => User::factory()->createOne(['surname' => 'Zakládal'])->id]);
        $this->subnetOf($this->mainUserOf($member), 'Alfa');

        $this->assertStringContainsString('Podsíť Alfa Technik Zakládal', $this->text($this->export($this->affiliationOf($member))));
        $member->user()->firstOrFail()->delete();
        $this->assertStringContainsString('Podsíť Alfa Technik Zakládal', $this->text($this->export($this->affiliationOf($member))));
    }

    public function test_the_header_and_the_symbols_are_of_the_operator_the_application_is_for(): void
    {
        $member = $this->member();
        $firm = Operator::factory()->createOne();
        $firm->member()->firstOrFail()->update(['name' => 'Firma s.r.o.', 'organization_identifier' => '26612345', 'vat_organization_identifier' => null, 'address_point_id' => $this->point()->id]);
        $second = $this->affiliate($member, of: $firm);
        VariableSymbol::factory()->createOne(['account_id' => $this->creditAccountOf($member)->id, 'variable_symbol' => '111']);
        $account = $this->creditAccountOf($second);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '222']);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '333']);
        BankAccount::factory()->createOne(['operator_id' => $this->affiliationOf($member)->operator_id, 'account_nr' => '50', 'bank_nr' => '0050']);
        $chosen = BankAccount::factory()->createOne(['operator_id' => $this->affiliationOf($member)->operator_id, 'account_nr' => '100', 'bank_nr' => '0100']);
        BankAccount::factory()->createOne(['operator_id' => $firm->id, 'account_nr' => '200', 'bank_nr' => '0200']);
        BankAccount::factory()->createOne(['operator_id' => $firm->id, 'account_nr' => '300', 'bank_nr' => '0300']);
        app(Settings::class)->set('export_header_bank_account', (string) $chosen->id);

        $page = $this->text($this->export($second));

        $this->assertStringContainsString('Firma s.r.o. IČ: 26612345 Číslo účtu: 200/0200 Horní náměstí 367/5 76321 Slavičín Žádost', $page);
        $this->assertStringContainsString('Variabilní symbol 222 333', $page);
        $this->assertStringNotContainsString('DIČ', $page);
        $this->assertStringContainsString('Číslo účtu: 100/0100', $this->text($this->export($this->affiliationOf($member))));
    }

    public function test_an_operator_without_an_account_has_the_row_empty_as_the_old_version(): void
    {
        $affiliation = $this->affiliationOf($this->member());
        $this->association()->update(['vat_organization_identifier' => 'CZ26612345']);

        $html = (string) $this->export($affiliation)->assertOk()->getContent();

        $this->assertStringContainsString('<td>Číslo účtu:</td><td><b></b></td>', $html);
        $this->assertStringContainsString('<td>DIČ:</td><td><b>CZ26612345</b></td>', $html);
    }

    public function test_a_module_that_is_off_takes_its_rows_with_it(): void
    {
        app(Settings::class)->set(Module::Finance->setting(), false);
        app(Settings::class)->set(Module::Networks->setting(), false);

        $page = $this->text($this->export($this->affiliationOf($this->member())));

        foreach (['Číslo účtu', 'Variabilní symbol', 'Podsíť', 'Technik'] as $row) {
            $this->assertStringNotContainsString($row, $page);
        }
        $this->assertStringContainsString('ICQ, Jabber', $page);
    }

    public function test_the_texts_of_the_settings_run_nothing_and_load_nothing(): void
    {
        app(Settings::class)->set('registration_info', '<p onclick="x()">Žádám <b>o přijetí</b></p><script>alert(1)</script><img src="http://10.0.0.1/a.png">');
        app(Settings::class)->set('registration_license', '<p style="text-align: center; background-image: url(http://10.0.0.1/b)">Souhlasím</p><iframe src="http://10.0.0.1/c"></iframe><style>@import "http://10.0.0.1/d";</style>');

        $html = (string) $this->export($this->affiliationOf($this->member()))->getContent();

        $this->assertStringContainsString('<p>Žádám <b>o přijetí</b></p>', $html);
        $this->assertStringContainsString('<p style="text-align:center;">Souhlasím</p>', $html);
        foreach (['10.0.0.1', 'script', 'onclick', '<img', 'iframe'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html);
        }
    }

    public function test_the_logo_is_drawn_from_the_store_of_the_tenant(): void
    {
        $affiliation = $this->affiliationOf($this->member());
        $own = $this->tenant().'/settings/logo.jpg';
        Storage::disk('files')->put($own, $this->jpeg());
        Storage::disk('files')->put('0/settings/logo.jpg', $this->jpeg());
        Storage::disk('files')->put($this->tenant().'/settings/text.jpg', 'no image');
        Storage::disk('files')->put($this->tenant().'/settings/broken.jpg', substr($this->jpeg(), 0, 40));

        app(Settings::class)->set('registration_logo', $own);
        $this->assertStringContainsString('src="data:image/jpeg;base64,', (string) $this->export($affiliation)->getContent());
        $this->export($affiliation, 'pdf')->assertOk();

        foreach (['0/settings/logo.jpg', $this->tenant().'/../0/settings/logo.jpg', $this->tenant().'/settings/text.jpg', $this->tenant().'/settings/broken.jpg', 'upload/registration_logo.jpg', '/etc/hosts'] as $other) {
            app(Settings::class)->set('registration_logo', $other);
            $this->assertStringNotContainsString('<img', (string) $this->export($affiliation)->assertOk()->getContent(), $other);
        }
    }

    public function test_every_page_of_the_attachment_follows_the_application_in_the_pdf(): void
    {
        $affiliation = $this->affiliationOf($this->member());
        $this->assertSame(['P'], $this->pages($this->export($affiliation, 'pdf')));

        $this->attach($this->attachment('P', 'L'));

        $this->assertSame(['P', 'P', 'L'], $this->pages($this->export($affiliation, 'pdf')));
        $this->export($affiliation)->assertOk();
    }

    /** A document without the attachment it should have would be signed incomplete. */
    #[DataProvider('unreadable')]
    public function test_an_attachment_that_cannot_be_read_refuses_the_pdf(string $key, ?string $content): void
    {
        if ($content !== null) {
            Storage::disk('files')->put($this->tenant().'/settings/stanovy.pdf', $content);
        }
        app(Settings::class)->set('registration_document', str_replace('{tenant}', (string) $this->tenant(), $key));
        $affiliation = $this->affiliationOf($this->member());

        $this->export($affiliation, 'pdf')->assertConflict()->assertJsonPath('message', __('registration.unreadable_attachment'));
        $this->export($affiliation)->assertOk();
    }

    /** @return array<string, array{string, string|null}> */
    public static function unreadable(): array
    {
        return [
            'gone' => ['{tenant}/settings/stanovy.pdf', null],
            'of the old version' => ['upload/registration_document.pdf', null],
            'of another tenant' => ['0/settings/stanovy.pdf', null],
            'empty' => ['{tenant}/settings/stanovy.pdf', ''],
            'no PDF' => ['{tenant}/settings/stanovy.pdf', 'nothing like it'],
            'damaged' => ['{tenant}/settings/stanovy.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nstartxref\n5\n%%EOF"],
        ];
    }

    public function test_it_is_written_in_the_language_of_the_reader(): void
    {
        $affiliation = $this->affiliationOf($this->member());

        $answer = $this->actingAs($this->userWith(self::RIGHT))
            ->get($this->address($affiliation), ['Accept-Language' => 'en'])->assertOk();

        $answer->assertSee('Request for membership')->assertSee('<html lang="en">', false);
    }

    public function test_a_member_of_another_organization_is_not_there(): void
    {
        $other = app(Tenancy::class)->within(
            Tenant::factory()->createOne(),
            fn (): Affiliation => $this->affiliate(Member::factory()->createOne(), of: Operator::factory()->createOne()),
        );

        $this->export($other)->assertNotFound();
    }

    /** The pages are read, and only the picture on one of them turns out to be cut. */
    public function test_an_attachment_damaged_inside_refuses_the_pdf_too(): void
    {
        $pdf = new Fpdi;
        $pdf->AddPage();
        $file = (string) tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($file, $this->jpeg());
        $pdf->Image($file, 10, 10, 20, 10, 'JPG');
        unlink($file);
        $written = $pdf->Output('S');
        $this->assertIsString($written);
        [$pages, $picture] = explode('/Subtype /Image', $written, 2);
        $this->attach($pages.'/Subtype /Image'.str_replace('endstream', 'endstrxxx', (string) preg_replace('/Length \d/', 'Length 0', $picture)));

        $this->export($this->affiliationOf($this->member()), 'pdf')->assertConflict();
    }

    /** With no organization chosen it takes the settings and the files of the one the member is in. */
    public function test_the_settings_are_of_the_organization_of_the_member(): void
    {
        $affiliation = $this->affiliationOf($this->member());
        $reader = $this->userWith(self::RIGHT);
        app(Settings::class)->set('registration_info', '<p>Naše sdružení</p>');
        $this->attach($this->attachment('L'));
        app(Tenancy::class)->within(Tenant::factory()->createOne(), function () use ($reader): void {
            $this->grant($reader, self::RIGHT);
            app(Settings::class)->set('registration_info', '<p>Jiná organizace</p>');
            app(Settings::class)->set('registration_document', 'nikde.pdf');
        });

        $this->export($affiliation, reader: $reader)->assertOk()->assertSee('Naše sdružení')->assertDontSee('Jiná organizace');
        $this->assertSame(['P', 'L'], $this->pages($this->export($affiliation, 'pdf', $reader)));
    }

    /** @return TestResponse<Response> */
    private function export(Affiliation $affiliation, string $format = 'html', ?User $reader = null): TestResponse
    {
        return $this->actingAs($reader ?? $this->userWith(self::RIGHT))->getJson($this->address($affiliation, $format), ['Accept-Language' => 'cs']);
    }

    private function address(Affiliation $affiliation, string $format = 'html'): string
    {
        return "/app/v1/affiliations/{$affiliation->id}/registration-export?format={$format}";
    }

    /** @param  TestResponse<Response>  $page */
    private function text(TestResponse $page): string
    {
        $body = strstr((string) $page->assertOk()->getContent(), '<body>') ?: '';

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</td>', '<br>'], ['</td> ', ' '], $body)))));
    }

    /** @param  array<string, mixed>  $attributes */
    private function mainUserOf(Member $member, array $attributes = []): User
    {
        return User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser, ...$attributes]);
    }

    private function contact(User $user, int $type, string $value, ?string $countryCode = null): void
    {
        $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);
        DB::table('users_contacts')->insert(['user_id' => $user->id, 'contact_id' => $contact->id, 'mail_redirection' => false]);

        if ($countryCode !== null) {
            DB::table('contacts_countries')->insert(['contact_id' => $contact->id, 'country_id' => Country::factory()->createOne(['country_code' => $countryCode])->id]);
        }
    }

    private function subnetOf(User $user, string $name): Device
    {
        $device = Device::factory()->createOne(['user_id' => $user->id]);
        IpAddress::factory()->createOne([
            'iface_id' => Iface::factory()->createOne(['device_id' => $device->id])->id,
            'subnet_id' => Subnet::factory()->createOne(['name' => $name])->id,
        ]);

        return $device;
    }

    private function tenant(): int
    {
        return (int) app(Tenancy::class)->current();
    }

    private function attach(string $pdf): void
    {
        $key = $this->tenant().'/settings/stanovy.pdf';
        Storage::disk('files')->put($key, $pdf);
        app(Settings::class)->set('registration_document', $key);
    }

    private function attachment(string ...$orientations): string
    {
        $pdf = new Fpdi;
        $pdf->SetFont('Helvetica', '', 12);

        foreach ($orientations as $orientation) {
            $pdf->AddPage($orientation);
            $pdf->Cell(0, 10, 'Stanovy');
        }

        $written = $pdf->Output('S');
        $this->assertIsString($written);

        return $written;
    }

    /** The CI has no encoder of JPEG to draw one with. */
    private function jpeg(): string
    {
        return (string) base64_decode(self::JPEG, true);
    }

    /**
     * @param  TestResponse<Response>  $answer
     * @return list<mixed> the orientation of each page
     */
    private function pages(TestResponse $answer): array
    {
        $pdf = new Fpdi;
        $count = $pdf->setSourceFile(StreamReader::createByString((string) $answer->assertOk()->getContent()));
        $orientations = [];

        for ($page = 1; $page <= $count; $page++) {
            $size = $pdf->getTemplateSize($pdf->importPage($page));
            $orientations[] = is_array($size) ? $size['orientation'] : null;
        }

        return $orientations;
    }
}
