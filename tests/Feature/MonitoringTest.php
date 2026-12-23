<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Support\LandingVisits;
use App\Support\Whatsapp\BotGuard;
use App\Support\Whatsapp\BotSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-12-23 10:00:00', 'Asia/Jakarta'));
        config(['whatsapp.bot.url' => 'https://bot.test/send', 'whatsapp.bot.key' => 'uji']);
        Http::preventStrayRequests();
    }

    public function test_global_gap_blocks_overlapping_requests_and_allows_next_after_cooldown(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            $this->assertTrue((new BotSender)->send('6281234567890', 'pesan lain')->deferred);
            return Http::response(['status' => 'success']);
        });

        $this->assertTrue((new BotSender)->send('6281234567890', 'satu')->ok);
        $this->assertTrue((new BotSender)->send('6281234567891', 'dua')->deferred);
        $this->travel(59)->seconds();
        $this->assertTrue((new BotSender)->send('6281234567891', 'dua')->deferred);
        $this->travel(1)->second();
        $this->assertTrue((new BotSender)->send('6281234567891', 'dua')->ok);
        $this->assertSame(2, $calls);
        $this->assertDatabaseCount('whatsapp_api_attempts', 2);
    }

    public function test_rolling_hour_and_day_cap_count_attempts_not_successes(): void
    {
        Http::fake();
        $sender = new BotSender;
        for ($i = 0; $i < 10; $i++) {
            $this->assertTrue($sender->send('6281234567890', 'uji')->ok);
            $this->travel(1)->minute();
        }
        $this->assertTrue($sender->send('6281234567890', 'uji')->deferred);
        $this->travel(50)->minutes();
        for ($h = 0; $h < 5; $h++) {
            for ($i = 0; $i < 10; $i++) {
                $this->assertTrue($sender->send('6281234567890', 'uji')->ok);
                $this->travel(1)->minute();
            }
            $this->travel(50)->minutes();
        }
        $this->assertTrue($sender->send('6281234567890', 'uji')->deferred);
        $this->assertDatabaseCount('whatsapp_api_attempts', 60);
        $this->travel(18)->hours();
        $this->assertTrue($sender->send('6281234567890', 'uji')->ok);
        Http::assertSentCount(61);
    }

    public function test_oversized_message_never_calls_api_and_rate_limit_pause_survives_cache_clear(): void
    {
        Http::fake(['*' => Http::response('limited', 429, ['Retry-After' => '7200'])]);
        $sender = new BotSender;
        $this->assertFalse($sender->send('6281234567890', str_repeat('😊', 151))->ok);
        Http::assertNothingSent();
        $this->assertDatabaseCount('whatsapp_api_attempts', 0);

        $this->assertFalse($sender->send('6281234567890', 'uji')->ok);
        Cache::flush();
        $this->travel(61)->minutes();
        $this->assertTrue(BotGuard::paused());
        $this->assertTrue($sender->send('6281234567890', 'uji')->deferred);
        $this->travel(59)->minutes();
        $this->assertFalse(BotGuard::paused());
        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_api_attempts', ['http_status' => 429, 'status' => 'failed']);
    }

    public function test_repeated_rate_limit_extends_the_pause_to_one_day(): void
    {
        Http::fake(['*' => Http::response('limited', 429)]);
        $sender = new BotSender;
        $this->assertFalse($sender->send('6281234567890', 'uji')->ok);
        $this->travel(1)->hour();
        $this->assertFalse($sender->send('6281234567890', 'uji')->ok);
        $this->travel(23)->hours();
        $this->assertTrue($sender->send('6281234567890', 'uji')->deferred);
        $this->travel(1)->hour();
        $this->assertFalse(BotGuard::paused());
        Http::assertSentCount(2);
    }

    public function test_read_only_check_does_not_call_api(): void
    {
        Http::fake();
        $this->artisan('sodentna:cek-wa')
            ->expectsOutputToContain('tidak mengirim pesan WhatsApp')
            ->expectsOutputToContain('Percobaan tercatat 24 jam: 0/60')
            ->assertExitCode(0);
        Http::assertNothingSent();
    }

    public function test_guard_missing_fails_closed_without_http(): void
    {
        Http::fake();
        DB::table('whatsapp_bot_guard')->delete();
        $this->assertTrue((new BotSender)->send('6281234567890', 'uji')->deferred);
        Http::assertNothingSent();
    }

    public function test_manual_test_and_credentials_share_the_guard_and_deferred_does_not_create_failure_logs(): void
    {
        Http::fake();
        $p = Property::create(['name' => 'Kos', 'slug' => 'kos']);
        $owner = User::create(['name' => 'Owner', 'phone' => '6281234567890', 'role' => 'owner', 'password' => 'password-test']);
        $owner->properties()->attach($p);
        $this->actingAs($owner)->post(route('owner.whatsapp.test'), ['phone' => '081234567890'])->assertSessionHas('ok');
        $this->post(route('owner.whatsapp.test'), ['phone' => '081234567890'])->assertSessionHas('err');
        $this->assertNull(app(\App\Support\Whatsapp\AutoMessenger::class)->credentialsFor($p->id, 1, '6281234567890', 'uji'));
        $this->assertDatabaseCount('message_logs', 1);
        Http::assertSentCount(1);
    }

    public function test_landing_counts_guest_session_once_daily_and_ignores_other_pages_bots_and_owner(): void
    {
        $p = Property::create(['name' => 'Kos', 'slug' => 'kos']);
        $other = Property::create(['name' => 'Lain', 'slug' => 'lain']);
        $ua = ['User-Agent' => 'Mozilla/5.0 Chrome/130.0'];
        $this->get('/', ['User-Agent' => 'Googlebot'])->assertOk();
        $this->get('/tentang-kos', $ua)->assertOk();
        $this->assertDatabaseCount('landing_visit_daily', 0);
        $this->get('/', $ua)->assertOk()->assertSessionHas('landing_visit_'.$p->id);
        $this->get('/', $ua)->assertOk();
        $this->assertSame(1, LandingVisits::summary($p->id)['today']);
        $this->travel(1)->day();
        $this->get('/', $ua)->assertOk();
        $this->assertSame(1, LandingVisits::summary($p->id)['today']);
        $this->assertSame(2, LandingVisits::summary($p->id)['week']);
        $this->assertSame(0, LandingVisits::summary($other->id)['month']);

        $owner = User::create(['name' => 'Owner', 'phone' => '6281234567890', 'role' => 'owner', 'password' => 'password-test']);
        $owner->properties()->attach($p);
        $this->actingAs($owner)->get('/', $ua)->assertOk();
        $this->assertSame(1, LandingVisits::summary($p->id)['today']);
        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Pengunjung website')->assertSee('Pantauan WhatsApp');
    }

    public function test_landing_and_dashboard_stat_reader_survive_missing_analytics_table(): void
    {
        $p = Property::create(['name' => 'Kos', 'slug' => 'kos']);
        Schema::drop('landing_visit_daily');
        $this->get('/', ['User-Agent' => 'Mozilla/5.0 Chrome/130.0'])->assertOk();
        $this->assertNull(LandingVisits::summary($p->id));
    }
}
