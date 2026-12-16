<?php

namespace Tests\Feature\Isolation;

use App\Models\ExamType;
use App\Models\QuestionBank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class OrganizationDeletionTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_deleting_organization_removes_its_exam_types_and_banks(): void
    {
        $org = $this->makeOrganization();
        $exam = $this->makeExam($org);
        $other = $this->makeExam();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson("/api/organizations/{$org->id}")->assertOk();

        $this->assertSame(0, ExamType::where('organization_id', $org->id)->count());
        $this->assertSame(0, QuestionBank::where('organization_id', $org->id)->count());
        $this->assertNotNull(ExamType::find($other->exam_type_id));
        $this->assertNull(ExamType::find($exam->exam_type_id));
    }
}
