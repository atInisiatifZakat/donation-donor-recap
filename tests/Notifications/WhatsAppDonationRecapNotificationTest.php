<?php

declare(strict_types=1);

namespace Inisiatif\DonationRecap\Tests\Notifications;

use Mockery;
use GuzzleHttp\Psr7\Response;
use Inisiatif\DonationRecap\Tests\TestCase;
use Inisiatif\DonationRecap\Models\DonationRecap;
use Inisiatif\DonationRecap\Jobs\SendingRecapPerDonor;
use Inisiatif\DonationRecap\Models\DonationRecapDonor;
use Inisiatif\WhatsappQontakPhp\Illuminate\QontakChannel;
use Inisiatif\WhatsappQontakPhp\Exceptions\RateLimitException;
use Inisiatif\WhatsappQontakPhp\Illuminate\ReleaseOnRateLimit;
use Inisiatif\DonationRecap\Notifications\WhatsAppDonationRecapNotification;

final class WhatsAppDonationRecapNotificationTest extends TestCase
{
    public function test_queued_notification_releases_on_429_instead_of_failing(): void
    {
        $notification = new WhatsAppDonationRecapNotification(new DonationRecap, new DonationRecapDonor);

        $middleware = $notification->middleware(null, QontakChannel::class);

        $this->assertCount(1, $middleware);
        $this->assertSame([], $notification->middleware(null, 'mail'), 'only the WhatsApp job is throttled');
        $this->assertInstanceOf(ReleaseOnRateLimit::class, $middleware[0]);
        $this->assertFalse(\property_exists($notification, 'tries'), 'a released job counts as an attempt');
        $this->assertSame(1, $notification->maxExceptions);
        $this->assertGreaterThan(\now()->addMinutes(59), $notification->retryUntil());
        $this->assertTrue($middleware[0]->isBulk(), 'recap only uses the bulk share of the WhatsApp budget');

        $job = Mockery::mock(\stdClass::class);
        $job->shouldReceive('release')->once()->with(Mockery::on(fn (int $d): bool => $d >= 32 && $d <= 37));

        $middleware[0]->handle($job, fn () => throw RateLimitException::fromResponse(new Response(429, [], '{}')));
    }

    public function test_subject_is_the_recap_donor(): void
    {
        $recapDonor = new DonationRecapDonor;

        $notification = new WhatsAppDonationRecapNotification(new DonationRecap, $recapDonor);

        $this->assertSame($recapDonor, $notification->getQontakSubject());
    }

    public function test_sending_job_outlives_a_large_recap_but_never_repeats_after_an_error(): void
    {
        $job = new SendingRecapPerDonor(new DonationRecap, new DonationRecapDonor);

        $this->assertSame(1, $job->maxExceptions);
        $this->assertGreaterThan(\now()->addHours(5), $job->retryUntil());
    }
}
