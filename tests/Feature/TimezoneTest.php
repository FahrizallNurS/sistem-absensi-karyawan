<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class TimezoneTest extends TestCase
{
    public function test_application_runs_in_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', now()->getTimezone()->getName());
        $this->assertSame('+07:00', now()->format('P'));
    }

    public function test_database_session_runs_in_wib(): void
    {
        $timezone = DB::selectOne('select @@session.time_zone as timezone')->timezone;

        $this->assertSame('+07:00', $timezone);
    }
}
