<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Resources;

use App\Http\Resources\WriteAnswer;
use App\Models\Affiliation;
use App\Models\Vlan;
use Illuminate\Http\Request;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/** The one answer of every write, held to the schemas the frontend reads it with. */
class WriteAnswerTest extends TestCase
{
    public function test_a_written_record_is_named_by_its_id(): void
    {
        $answer = WriteAnswer::of((new Vlan)->forceFill(['id' => 7]), 'Uloženo.')->created()->warnings(['Jen zčásti.'])->toResponse(new Request);

        ContractSchema::assertMatches('app/written', (string) $answer->getContent());
        $this->assertSame(201, $answer->getStatusCode());
        $this->assertSame(['data' => ['id' => 7], 'meta' => ['message' => 'Uloženo.', 'warnings' => ['Jen zčásti.']]], $answer->getData(true));
        $this->assertFalse($answer->headers->hasCacheControlDirective('no-store'));
    }

    public function test_a_membership_is_answered_with_its_member(): void
    {
        $answer = WriteAnswer::ofMember((new Affiliation)->forceFill(['id' => 9, 'member_id' => 3]), 'Přijat.')->warnings([])->toResponse(new Request);

        $this->assertSame(['data' => ['id' => 3], 'meta' => ['message' => 'Přijat.']], $answer->getData(true));
    }

    public function test_an_answer_of_no_record_has_only_the_message(): void
    {
        $answer = WriteAnswer::withoutRecord('Smazáno.')->toResponse(new Request);

        ContractSchema::assertMatches('app/writtenWithoutRecord', (string) $answer->getContent());
        $this->assertSame(['meta' => ['message' => 'Smazáno.']], $answer->getData(true));
    }

    public function test_an_answer_that_may_tell_a_password_is_kept_by_nobody(): void
    {
        $record = (new Vlan)->forceFill(['id' => 7]);
        $told = WriteAnswer::of($record, 'Přidán.')->oneTimePassword('jednorazove')->toResponse(new Request);
        $none = WriteAnswer::of($record, 'Přidán.')->oneTimePassword(null)->toResponse(new Request);

        ContractSchema::assertMatches('app/createdWithPassword', (string) $told->getContent());
        ContractSchema::assertMatches('app/written', (string) $none->getContent());
        $this->assertTrue($told->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($none->headers->hasCacheControlDirective('no-store'));
    }
}
