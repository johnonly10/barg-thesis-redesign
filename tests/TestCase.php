<?php

namespace Tests;

use App\Models\College;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * The tests empty the database, so they may only ever run on the one in memory.
     */
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']['database.default'];

        if ($app['config']["database.connections.$connection.database"] !== ':memory:') {
            throw new RuntimeException('The tests need the in-memory database. Run "php artisan config:clear" and use phpunit.xml.');
        }

        return $app;
    }

    protected function customer(array $attributes = []): User
    {
        $college = College::firstOrCreate(['name' => 'College of Engineering'], ['code' => 'CEIT']);
        $course = Course::firstOrCreate(['name' => 'Computer Science'], ['code' => 'BSCS', 'college_id' => $college->id]);

        return User::factory()->create($attributes + [
            'utype' => 'USR',
            'role' => 'student',
            'sex' => 'male',
            'phone_number' => '9123456789',
            'year_level' => '1st Year',
            'college_id' => $college->id,
            'course_id' => $course->id,
            'password_set' => true,
        ]);
    }

    protected function admin(string $type = 'ADM'): User
    {
        return $this->customer(['utype' => $type, 'role' => 'employee']);
    }
}
