<?php

namespace Tests\Feature\Isolation;

use App\Models\ExamSessionQuestion;
use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\CertificateFixtures;
use Tests\TestCase;

class QuestionBankIsolationTest extends TestCase
{
    use CertificateFixtures, RefreshDatabase;

    public function test_operator_creates_and_manages_own_banks(): void
    {
        $a = $this->makeOrganization('A');
        Sanctum::actingAs($this->makeUser('operator', $a));

        $bankId = $this->postJson('/api/question-banks', ['name' => 'Elektr'])->assertCreated()->json('id');
        $this->assertSame($a->id, QuestionBank::find($bankId)->organization_id);

        $questionId = $this->postJson('/api/questions', $this->questionPayload($bankId))->assertCreated()->json('id');
        $this->post('/api/questions/import', ['question_bank_id' => $bankId, 'file' => $this->xlsx()], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('imported', 1);
        $this->getJson('/api/questions/template')->assertOk();

        $this->putJson("/api/questions/{$questionId}", $this->questionPayload($bankId, 'Tahrirlangan?'))->assertOk();
        $this->deleteJson("/api/questions/{$questionId}")->assertOk();
        $this->putJson("/api/question-banks/{$bankId}", ['name' => 'Elektr 2'])->assertOk();
        $this->deleteJson("/api/question-banks/{$bankId}")->assertOk();
    }

    public function test_other_org_banks_are_invisible_and_forbidden(): void
    {
        $a = $this->makeOrganization('A');
        $own = $this->makeBank('A bazasi', 1, 1, $a);
        $other = $this->makeBank('B bazasi', 1, 1, $this->makeOrganization('B'));
        $otherQuestion = $other->questions()->first();
        Sanctum::actingAs($this->makeUser('operator', $a));

        $this->assertSame(['A bazasi'], collect($this->getJson('/api/question-banks')->assertOk()->json())->pluck('name')->all());
        $this->assertSame([], $this->getJson("/api/question-banks?organization_id={$other->organization_id}")->assertOk()->json());

        $this->getJson("/api/question-banks/{$other->id}")->assertForbidden();
        $this->putJson("/api/question-banks/{$other->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/question-banks/{$other->id}")->assertForbidden();
        $this->getJson("/api/questions?question_bank_id={$other->id}")->assertForbidden();
        $this->postJson('/api/questions', $this->questionPayload($other->id))->assertForbidden();
        $this->post('/api/questions/import', ['question_bank_id' => $other->id, 'file' => $this->xlsx()], ['Accept' => 'application/json'])->assertForbidden();
        $this->putJson("/api/questions/{$otherQuestion->id}", $this->questionPayload($other->id))->assertForbidden();
        $this->deleteJson("/api/questions/{$otherQuestion->id}")->assertForbidden();
        // O'z savolini begona bazaga ko'chirish ham taqiqlangan
        $this->putJson('/api/questions/'.$own->questions()->first()->id, $this->questionPayload($other->id))->assertForbidden();

        $this->assertSame('B bazasi', $other->fresh()->name);
        $this->assertSame(1, $other->questions()->count());
        $this->assertSame($own->id, $own->questions()->first()->question_bank_id);
    }

    public function test_bank_names_unique_per_org(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/question-banks', ['name' => 'Elektr', 'organization_id' => $a->id])->assertCreated();
        $this->postJson('/api/question-banks', ['name' => 'Elektr', 'organization_id' => $a->id])
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'Bu nomdagi baza allaqachon mavjud');
        $this->postJson('/api/question-banks', ['name' => 'Elektr', 'organization_id' => $b->id])->assertCreated();

        $second = QuestionBank::create(['organization_id' => $a->id, 'name' => 'Yong\'in']);
        $this->putJson("/api/question-banks/{$second->id}", ['name' => 'Elektr'])
            ->assertStatus(422)->assertJsonPath('errors.name.0', 'Bu nomdagi baza allaqachon mavjud');
    }

    public function test_question_used_in_history_cannot_be_deleted(): void
    {
        $exam = $this->makeExam();
        $bank = $this->makeBank(null, 2, 1, $exam->organization);
        [$used, $unused] = $bank->questions()->orderBy('id')->get()->all();
        $this->useInHistory($exam, $used);
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->deleteJson("/api/questions/{$used->id}")
            ->assertStatus(422)->assertJsonPath('message', "Bu savol o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi");
        $this->putJson("/api/questions/{$used->id}", $this->questionPayload($bank->id, 'Tuzatilgan?'))->assertOk();
        $this->deleteJson("/api/questions/{$unused->id}")->assertOk();
        $this->assertNotNull($used->fresh());
    }

    public function test_bank_with_history_cannot_be_deleted(): void
    {
        $exam = $this->makeExam();
        $bank = $this->makeBank(null, 1, 1, $exam->organization);
        $this->useInHistory($exam, $bank->questions()->first());
        Sanctum::actingAs($this->makeUser('operator', $exam->organization));

        $this->deleteJson("/api/question-banks/{$bank->id}")
            ->assertStatus(422)->assertJsonPath('message', "Bazadagi savollar o'tgan testlarda ishlatilgan — o'chirib bo'lmaydi");
        $this->assertNotNull($bank->fresh());
    }

    public function test_admin_must_choose_org_for_bank(): void
    {
        $a = $this->makeOrganization('A');
        $b = $this->makeOrganization('B');
        $this->makeBank('A bazasi', 0, 1, $a);
        $this->makeBank('B bazasi', 0, 1, $b);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/question-banks', ['name' => 'Yangi'])
            ->assertStatus(422)->assertJsonPath('errors.organization_id.0', 'Tashkilotni tanlang');

        $rows = $this->getJson("/api/question-banks?organization_id={$b->id}")->assertOk()->json();
        $this->assertSame(['B bazasi'], collect($rows)->pluck('name')->all());
        $this->assertSame('B', $rows[0]['organization']['code'] ?? null);
        $this->assertCount(2, $this->getJson('/api/question-banks')->json());
    }

    private function useInHistory($exam, Question $question): void
    {
        $session = $this->makeSession($exam, $this->makeEmployee($exam));
        ExamSessionQuestion::create([
            'exam_session_id'  => $session->id,
            'question_id'      => $question->id,
            'question_order'   => 1,
            'shuffled_options' => $question->options,
        ]);
    }

    private function questionPayload(int $bankId, string $text = 'Yangi savol?'): array
    {
        return [
            'question_bank_id' => $bankId,
            'question_text'    => $text,
            'options'          => [['key' => 'A', 'text' => 'Ha'], ['key' => 'B', 'text' => "Yo'q"]],
            'correct_option'   => 'A',
        ];
    }

    private function xlsx(): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['savol', 'variant_a', 'variant_b', 'variant_c', 'variant_d', 'togri_javob', 'ball'],
            ['Import savol?', 'Ha', "Yo'q", null, null, 'A', 1],
        ], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'q').'.xlsx';
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);

        return new UploadedFile($path, 'savollar.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
