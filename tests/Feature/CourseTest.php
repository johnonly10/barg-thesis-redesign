<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    private College $college;

    protected function setUp(): void
    {
        parent::setUp();

        $this->college = College::create(['name' => 'Information Technology', 'code' => 'CIT']);
        $this->actingAs($this->admin());
    }

    private function save(array $courses)
    {
        return $this->postJson(route('admin.courses.store'), ['college_id' => $this->college->id, 'courses' => $courses]);
    }

    public function test_every_course_of_the_list_is_saved(): void
    {
        $this->save([['name' => 'Info Tech', 'code' => 'bsit'], ['name' => 'Info Systems', 'code' => 'BSIS'], ['name' => 'Data Science', 'code' => 'BSDS']])
            ->assertRedirect(route('admin.courses.index'))
            ->assertSessionHas('success', '3 courses created successfully: BSIT, BSIS, BSDS.');

        $this->assertSame(['BSIT', 'BSIS', 'BSDS'], Course::where('college_id', $this->college->id)->orderBy('id')->pluck('code')->all());
    }

    public function test_nothing_is_saved_when_one_course_is_wrong(): void
    {
        Course::create(['name' => 'Info Tech', 'code' => 'BSIT', 'college_id' => $this->college->id]);
        $count = Course::count();

        $this->save([['name' => 'Data Science', 'code' => 'BSDS'], ['name' => 'Again', 'code' => 'BSIT']])->assertJsonValidationErrors('courses.1.code');
        $this->save([['name' => 'One', 'code' => 'BSA'], ['name' => 'Two', 'code' => 'bsa']])->assertJsonValidationErrors('courses.0.code');
        $this->save([['name' => 'One', 'code' => 'BSA'], ['name' => '', 'code' => 'BSB']])->assertJsonValidationErrors('courses.1.name');

        $this->assertSame($count, Course::count());
    }

    public function test_the_page_for_one_course_still_works(): void
    {
        $this->post(route('admin.courses.store'), ['name' => 'Info Tech', 'code' => 'BSIT', 'college_id' => $this->college->id])
            ->assertSessionHas('success', 'Course created successfully.');

        $this->assertDatabaseHas('courses', ['code' => 'BSIT', 'college_id' => $this->college->id]);
    }
}
