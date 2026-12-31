<?php

use App\Models\Assessment;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Role;
use App\Models\User;
use App\Support\HomeSections;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['admin', 'student'] as $name) {
        Role::query()->create(['name' => $name, 'display_name' => $name]);
    }
});

function homeUser(string $role): User
{
    $user = User::query()->create([
        'name' => $role,
        'email' => $role.'@example.com',
        'password' => 'password123',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
    $user->roles()->attach(Role::query()->where('name', $role)->firstOrFail());

    return $user;
}

/** @return list<int> */
function homeCourses(int $count, array $overrides = []): array
{
    return collect(range(1, $count))->map(fn (int $n) => (int) Course::query()->create(array_merge([
        'code' => 'H'.$n.uniqid(),
        'name' => 'คอร์ส '.$n,
        'slug' => 'home-'.$n.uniqid(),
        'price' => 100,
        'status' => 'published',
        'sort_order' => $n,
    ], $overrides))->id)->all();
}

function homeCatalogIds(string $type = 'course'): array
{
    return test()->withHeaders(['X-Api-Key' => 'test-storefront-key'])
        ->getJson('/api/v1/catalog?home=1&type='.$type)
        ->assertOk()
        ->json('data.*.id');
}

it('shows the selected items in the chosen order and skips unpublished ones', function () {
    $ids = homeCourses(5);
    HomeSections::save(['course' => [$ids[3], $ids[0], $ids[4]]]);

    expect(homeCatalogIds())->toBe([$ids[3], $ids[0], $ids[4]]);

    Course::query()->whereKey($ids[0])->update(['status' => 'draft']);
    expect(homeCatalogIds())->toBe([$ids[3], $ids[4]]);
});

it('picks at most six items automatically with featured ones first', function () {
    $ids = homeCourses(8);
    Course::query()->whereKey($ids[7])->update(['is_featured' => true]);

    expect(homeCatalogIds())->toBe([$ids[7], ...array_slice($ids, 0, 5)]);

    HomeSections::save(['course' => [$ids[6]]]);
    Course::query()->whereKey($ids[6])->update(['status' => 'draft']);
    expect(homeCatalogIds())->toBe([$ids[7], ...array_slice($ids, 0, 5)])
        ->and(homeCatalogIds('exam'))->toBe([]);
});

it('orders every requested type and leaves the normal catalog alone', function () {
    $ids = homeCourses(2);
    $exam = Assessment::query()->create([
        'title' => 'ข้อสอบ', 'slug' => 'home-exam', 'code' => 'HE1', 'type' => 'primary_exam',
        'status' => 'published', 'is_independent' => true, 'price' => 50,
    ]);
    HomeSections::save(['course' => [$ids[1]], 'exam' => [$exam->id]]);

    $this->withHeaders(['X-Api-Key' => 'test-storefront-key'])
        ->getJson('/api/v1/catalog?home=1&type=exam,course')
        ->assertOk()
        ->assertJsonPath('data.*.item_type', ['exam', 'course'])
        ->assertJsonPath('data.1.id', $ids[1]);

    $this->getJson('/api/v1/catalog?type=course')->assertOk()->assertJsonCount(2, 'data');
});

it('lets an admin save the selection and records it', function () {
    $this->withoutVite();
    $ids = homeCourses(3);

    $this->actingAs(homeUser('admin'))->get('/home-sections')->assertOk()->assertSee('จัดหน้าแรก');

    $this->put('/home-sections', ['sections' => ['course' => [$ids[2], $ids[0]]]])
        ->assertRedirect('/home-sections')
        ->assertSessionHasNoErrors();

    expect(HomeSections::selected('course'))->toBe([$ids[2], $ids[0]])
        ->and(AuditLog::query()->where('action', 'home_sections.updated')->count())->toBe(1);

    $this->put('/home-sections')->assertSessionHasNoErrors();
    expect(HomeSections::selected('course'))->toBe([]);
});

it('rejects more than six, duplicate and missing items', function () {
    $ids = homeCourses(7);
    $this->actingAs(homeUser('admin'));

    $this->put('/home-sections', ['sections' => ['course' => $ids]])->assertSessionHasErrors('sections.course');
    $this->put('/home-sections', ['sections' => ['course' => [$ids[0], $ids[0]]]])->assertSessionHasErrors('sections.course.0');
    $this->put('/home-sections', ['sections' => ['course' => [999999]]])->assertSessionHasErrors('sections.course');

    expect(HomeSections::selected('course'))->toBe([]);
});

it('keeps students out of the page', function () {
    $this->actingAs(homeUser('student'))->put('/home-sections', ['sections' => []])->assertRedirect('/login');
});
