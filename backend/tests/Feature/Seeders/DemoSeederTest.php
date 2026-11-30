<?php

namespace Tests\Feature\Seeders;

use App\Enums\Emotion;
use App\Enums\Moment;
use App\Models\CheckIn\CheckIn;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\LmsActivity\LmsActivity;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private function lucas(): Student
    {
        return Student::where('display_name', 'Lucas')->firstOrFail();
    }

    public function test_it_creates_the_class_of_the_local_moodle(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(16, Student::count());
        $this->assertSame(4, User::count());
        $this->assertSame(['Ana', 'Pedro'], $this->lucas()->trustedAdults->pluck('name')->all());
    }

    public function test_lucas_feels_bad_after_the_break_four_of_the_last_five_days(): void
    {
        $this->seed(DemoSeeder::class);

        $lastFive = CheckIn::where('student_id', $this->lucas()->id)
            ->where('moment', Moment::AfterBreak)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $negative = $lastFive->filter(fn (CheckIn $checkIn): bool => in_array($checkIn->emotion, [Emotion::Sad, Emotion::Scared], true));

        $this->assertCount(4, $negative);
    }

    public function test_lucas_has_recent_help_history_and_an_open_demo_request(): void
    {
        $this->seed(DemoSeeder::class);

        $recent = HelpRequest::where('student_id', $this->lucas()->id)->where('created_at', '>=', now()->subDays(7))->count();

        $this->assertGreaterThanOrEqual(3, $recent);
        $this->assertGreaterThan(0, HelpRequest::whereIn('status', ['sent', 'seen', 'on_the_way'])->count());
    }

    public function test_demo_seeding_is_repeatable_and_leaves_unpaired_students_without_checkins(): void
    {
        $this->seed(DemoSeeder::class);
        $checkInCount = CheckIn::count();
        $activityCount = LmsActivity::count();
        $helpRequestCount = HelpRequest::count();
        $this->seed(DemoSeeder::class);

        $this->assertSame(16, Student::count());
        $this->assertSame($checkInCount, CheckIn::count());
        $this->assertSame($activityCount, LmsActivity::count());
        $this->assertSame($helpRequestCount, HelpRequest::count());
        $this->assertSame(10, Student::has('devices')->count());
        $this->assertSame(6, Student::doesntHave('devices')->count());
        $this->assertSame(0, Student::doesntHave('devices')->whereHas('checkIns')->count());
        $this->assertSame(0, Student::doesntHave('devices')->whereHas('helpRequests', fn ($query) => $query->where('source', 'button'))->count());
        $this->assertSame(2, Student::query()->distinct('group')->count('group'));
        $this->assertSame(25, Incident::count());
        $this->assertSame(12, WitnessReport::count());
        $this->assertSame(35, HelpRequest::count());
        $this->assertSame(441, LmsActivity::count());
        $this->assertSame(540, CheckIn::count());
    }

    public function test_demo_seed_does_not_add_an_active_request_if_one_already_exists(): void
    {
        $lucas = Student::factory()->create(['display_name' => 'Lucas']);
        $lucas->helpRequests()->create([
            'level' => 'urgent',
            'status' => 'on_the_way',
            'source' => 'button',
        ]);

        $this->seed(DemoSeeder::class);

        $this->assertSame(1, $lucas->helpRequests()->whereIn('status', ['sent', 'seen', 'on_the_way'])->count());
    }

    public function test_lucas_stopped_handing_in_tasks_in_aules(): void
    {
        $this->seed(DemoSeeder::class);

        $last = LmsActivity::where('student_id', $this->lucas()->id)->orderByDesc('day')->first();

        $this->assertGreaterThanOrEqual(3, $last->assignments_due - $last->assignments_submitted);
        $this->assertTrue($last->last_access_at->lt(now()->subDays(6)));
    }

    public function test_the_bracelet_simulator_can_pair_with_the_demo_code_many_times(): void
    {
        config(['pairing.allow_reusable' => true]);
        $this->seed(DemoSeeder::class);

        foreach (['Jurado 1', 'Jurado 2'] as $device) {
            $this->postJson('/api/v1/devices/pair', ['pairing_code' => config('demo.pairing_code'), 'device_name' => $device])
                ->assertCreated()
                ->assertJsonPath('data.student.display_name', 'Lucas');
        }
    }
}
