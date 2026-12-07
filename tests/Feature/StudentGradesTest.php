<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentGradesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regression: a teacher soft-deleting an assignment must not 500 the
     * student's grade recap page.
     */
    public function test_grades_page_renders_when_assignment_is_soft_deleted(): void
    {
        [$user, $student, $teacher, $class, $subject] = $this->makeStudent();

        $assignment = Assignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'type' => 'external',
            'title' => 'Tugas Yang Dihapus',
            'description' => 'x',
            'due_at' => now()->addDay(),
        ]);

        AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'submitted_at' => now(),
            'score' => 88,
        ]);

        $assignment->delete();

        $response = $this->actingAs($user)->get(route('siswa.grades.index'));

        $response->assertStatus(200);
        $response->assertSee('Tugas Yang Dihapus');
        $response->assertSee('Dihapus');
        $response->assertSee('88');
    }

    public function test_grades_page_renders_with_active_assignment(): void
    {
        [$user, $student, $teacher, $class, $subject] = $this->makeStudent();

        $assignment = Assignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'type' => 'external',
            'title' => 'Tugas Aktif',
            'description' => 'x',
            'due_at' => now()->addDay(),
        ]);

        AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'submitted_at' => now(),
            'score' => 75,
        ]);

        $response = $this->actingAs($user)->get(route('siswa.grades.index'));

        $response->assertStatus(200);
        $response->assertSee('Tugas Aktif');
        $response->assertSee('75');
        $response->assertDontSee('Dihapus');
    }

    public function test_grades_page_without_student_record_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($user)->get(route('siswa.grades.index'))->assertStatus(403);
    }

    private function makeStudent(): array
    {
        $user = User::factory()->create(['role' => 'siswa']);
        $class = SchoolClass::create(['name' => 'X IPA 1']);
        $student = Student::create([
            'user_id' => $user->id,
            'class_id' => $class->id,
            'nisn' => '12345',
        ]);

        $guruUser = User::factory()->create(['role' => 'guru']);
        $teacher = Teacher::create([
            'user_id' => $guruUser->id,
            'nip' => '999',
            'phone' => '0812',
        ]);
        $subject = Subject::create(['name' => 'Matematika']);

        return [$user, $student, $teacher, $class, $subject];
    }
}
