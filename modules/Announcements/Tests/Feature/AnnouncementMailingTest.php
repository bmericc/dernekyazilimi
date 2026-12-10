<?php

namespace Modules\Announcements\Tests\Feature;

use App\Mail\AnnouncementMailing;
use App\Models\BulkMessage;
use App\Models\BulkMessageRecipient;
use App\Models\User;
use App\Support\Consents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Modules\Announcements\Models\Announcements;
use Modules\Membership\Support\MembershipService;
use Tests\TestCase;

class AnnouncementMailingTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 1]);
    }

    private function member(string $email): User
    {
        $member = User::factory()->create(['email' => $email]);
        app(MembershipService::class)->start($member->contact, null, Carbon::parse('2026-01-01'));
        app(Consents::class)->set($member->contact, ['email' => true], 'test');

        return $member;
    }

    private function form(array $over = []): array
    {
        return $over + [
            'subject' => 'Başlık',
            'detail' => '<p>İçerik</p>',
            'started_at' => '2026-01-01T00:00',
            'finished_at' => '2026-12-31T00:00',
            'status' => '1',
        ];
    }

    public function test_sending_to_members_creates_one_bulk_message_and_an_edit_does_not_resend(): void
    {
        $owner = $this->owner();
        $member = $this->member('uye@example.org');
        config(['announcements.mailing_list' => null]);

        $this->actingAs($owner)->post('/admin/announcements/create', $this->form(['is_send_member_email' => '1']))
            ->assertRedirect(route('admin.announcements'));

        $announcement = Announcements::first();
        $this->assertNotNull($announcement->member_bulk_message_id);

        $message = BulkMessage::find($announcement->member_bulk_message_id);
        $this->assertSame(['affiliation' => ['member']], $message->criteria);
        $this->assertSame(1, BulkMessageRecipient::where('bulk_message_id', $message->id)->where('email', $member->email)->count());

        $firstMessageId = $announcement->member_bulk_message_id;

        // Editing again with the box still ticked must not start a second send.
        $this->actingAs($owner)->post("/admin/announcements/{$announcement->id}/edit", $this->form(['is_send_member_email' => '1']))
            ->assertRedirect(route('admin.announcements'));

        $this->assertSame($firstMessageId, $announcement->refresh()->member_bulk_message_id);
        $this->assertSame(1, BulkMessage::withTrashed()->count());
    }

    public function test_sending_to_volunteers_mails_the_mailing_list_once(): void
    {
        Mail::fake();
        $owner = $this->owner();
        config(['announcements.mailing_list' => 'gonullu@example.org']);

        $this->actingAs($owner)->post('/admin/announcements/create', $this->form(['is_send_email' => '1']))
            ->assertRedirect(route('admin.announcements'));

        $announcement = Announcements::first();
        $this->assertSame(1, $announcement->send_mailing);

        $this->actingAs($owner)->post("/admin/announcements/{$announcement->id}/edit", $this->form(['is_send_email' => '1']))
            ->assertRedirect(route('admin.announcements'));

        // AnnouncementMailing implements ShouldQueue, so it is queued rather than sent synchronously.
        Mail::assertQueued(AnnouncementMailing::class, 1);
    }
}
