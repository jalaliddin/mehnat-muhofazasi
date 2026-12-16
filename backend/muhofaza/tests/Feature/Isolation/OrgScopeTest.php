<?php

namespace Tests\Feature\Isolation;

use App\Support\OrgScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class OrgScopeTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_org_id_rules(): void
    {
        $org = $this->makeOrganization();

        $this->assertNull(OrgScope::orgId($this->makeUser('admin')));
        $this->assertSame($org->id, OrgScope::orgId($this->makeUser('operator', $org)));
        $this->assertSame(0, OrgScope::orgId($this->makeUser('operator')));
        $this->assertSame($org->id, OrgScope::orgId($this->makeUser('auditor', $org)));
        $this->assertNull(OrgScope::orgId($this->makeUser('auditor')));
    }

    public function test_resolve_for_create_requires_org_for_admin(): void
    {
        try {
            OrgScope::resolveForCreate($this->makeUser('admin'), null);
            $this->fail('ValidationException kutilgan edi');
        } catch (ValidationException $e) {
            $this->assertSame(['Tashkilotni tanlang'], $e->errors()['organization_id']);
        }

        $org = $this->makeOrganization();
        $this->assertSame($org->id, OrgScope::resolveForCreate($this->makeUser('admin'), $org->id));
    }

    public function test_resolve_for_create_for_operator(): void
    {
        $own = $this->makeOrganization();
        $other = $this->makeOrganization();
        $operator = $this->makeUser('operator', $own);

        $this->assertSame($own->id, OrgScope::resolveForCreate($operator, null));
        $this->assertSame($own->id, OrgScope::resolveForCreate($operator, $own->id));

        try {
            OrgScope::resolveForCreate($operator, $other->id);
            $this->fail('403 kutilgan edi');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_authorize_and_assert_same_organization(): void
    {
        $own = $this->makeOrganization();
        $other = $this->makeOrganization();

        OrgScope::authorize($this->makeUser('admin'), $other->id);
        OrgScope::authorize($this->makeUser('operator', $own), $own->id);

        try {
            OrgScope::authorize($this->makeUser('operator', $own), $other->id);
            $this->fail('403 kutilgan edi');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        try {
            OrgScope::assertSameOrganization('department_id', $other->id, $own->id, "Bo'lim xodim tashkilotiga tegishli emas");
            $this->fail('ValidationException kutilgan edi');
        } catch (ValidationException $e) {
            $this->assertSame(["Bo'lim xodim tashkilotiga tegishli emas"], $e->errors()['department_id']);
        }
    }
}
