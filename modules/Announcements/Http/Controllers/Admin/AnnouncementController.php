<?php

namespace Modules\Announcements\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Mail;

use Modules\Announcements\Models\Announcements;

use Carbon\Carbon;

use App\Mail\AnnouncementMailing;
use App\Models\AffiliationType;
use App\Models\BulkMessage;
use App\Models\BulkMessageRecipient;
use App\Support\BulkMessaging;
use App\Support\HtmlSanitizer;
use Throwable;

class AnnouncementController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {

            $this->middleware('auth');

            if(!Auth::check() ) {
                return redirect('/login')->with('redirect', URL::full() );
            }

            if(! Auth::user()->isOwner())  {
                return redirect('/login')->with('redirect', URL::full() );
            }

            return $next($request);
        });
    }

    public function getCreate() {

        $announcement = new Announcements();
        $announcement->status = 1;
        return view('announcements::admin.form', ["announcement" => $announcement]);
    }

    public function postCreate(Request $request, BulkMessaging $bulk) {

       if (! Auth::user()->isOwner()) {
            return Redirect::to(secure_url('/home'))->with("danger-status", trans("panel.unauthorized_process"));
        }

        $validator = $request->validate([
            'subject' => 'required',
            'detail' => 'required',
            'started_at' => 'required',
            'finished_at' => 'required',
        ]);

        $announcement = new Announcements();
        $announcement->subject = $request->input("subject");
        $announcement->detail = app(HtmlSanitizer::class)->sanitize($request->input('detail'));
        $announcement->started_at = Carbon::parse($request->get("started_at"))->format("Y-m-d H:i:s");
        $announcement->finished_at = Carbon::parse($request->get("finished_at"))->format("Y-m-d H:i:s");
        $announcement->status = $request->input("status");
        $announcement->created_by = Auth::id();
        $announcement->updated_by = Auth::id();
        $announcement->save();

        $notes = array_filter([
            $this->sendToVolunteers($announcement, $request),
            $this->sendToMembers($announcement, $request, $bulk),
        ]);

        $status = trim(trans("panel.save_announcement_success").' '.implode(' ', $notes));

        return Redirect::route('admin.announcements')->with("success-status", $status);
    }

    public function getList() {

        if (! Auth::user()->isOwner()) {
            return Redirect::to(secure_url('/home'))->with("danger-status", trans("panel.unauthorized_process"));
        }

        $announcements = Announcements::where("status", 1)->get();

        return view('announcements::admin.index', ["announcements" => $announcements]);

    }

    public function getEdit($id) {

        $announcement = Announcements::where("id", $id)->first();
        return view('announcements::admin.form', ["announcement" => $announcement]);
    }

    public function postEdit(Request $request, $id, BulkMessaging $bulk) {

       if (! Auth::user()->isOwner()) {
            return Redirect::to(secure_url('/home'))->with("danger-status", trans("panel.unauthorized_process"));
        }

        $validator = $request->validate([
            'subject' => 'required',
            'detail' => 'required',
            'started_at' => 'required',
            'finished_at' => 'required',
        ]);

        $announcement = Announcements::where("id", $id)->first();
        $announcement->subject = $request->input("subject");
        $announcement->detail = app(HtmlSanitizer::class)->sanitize($request->input('detail'));
        $announcement->started_at = Carbon::parse($request->get("started_at"))->format("Y-m-d H:i:s");
        $announcement->finished_at = Carbon::parse($request->get("finished_at"))->format("Y-m-d H:i:s");
        $announcement->status = $request->input("status");
        $announcement->updated_by = Auth::id();
        $announcement->save();

        $notes = array_filter([
            $this->sendToVolunteers($announcement, $request),
            $this->sendToMembers($announcement, $request, $bulk),
        ]);

        $status = trim(trans("panel.save_announcement_success").' '.implode(' ', $notes));

        return Redirect::route('admin.announcements')->with("success-status", $status);
    }

    /**
     * Mailgun volunteer list, or its test list; only once per announcement.
     * The claim (`send_mailing` 0/null → 1) runs through the query builder,
     * not $announcement->update(), because the model has no $fillable —
     * and it doubles as the guard against a double-submit sending twice.
     *
     * @return ?string  a note for the save confirmation
     */
    private function sendToVolunteers(Announcements $announcement, Request $request): ?string
    {
        $tomail = null;
        if ($request->has("is_send_email")) {
            $tomail = config('announcements.mailing_list');
        } elseif ($request->has("is_send_test_email")) {
            $tomail = config('announcements.test_mailing_list');
        } else {
            return null;
        }

        if (! $tomail) {
            return null;
        }

        if ($request->has("is_send_email")) {
            $claimed = Announcements::whereKey($announcement->id)
                ->where(fn ($q) => $q->whereNull('send_mailing')->orWhere('send_mailing', 0))
                ->update(['send_mailing' => 1]);

            if (! $claimed) {
                return null; // already sent on an earlier save
            }
            $announcement->send_mailing = 1;
        }

        try {
            Mail::to($tomail)->send(new AnnouncementMailing((object) [
                "subject" => $announcement->subject,
                "content" => $announcement->detail,
            ]));
        } catch (Throwable $e) {
            report($e);

            return trans("panel.send_email_failed");
        }

        return $request->has("is_send_email") ? trans("panel.sent_to_volunteers") : null;
    }

    /**
     * Members who consented to e-mail (App\Support\BulkMessaging, criterion
     * affiliation=member). The bulk message id is claimed through the query
     * builder before start() runs, so a double-submit can start it at most
     * once and a later edit never re-sends it. "Test" sends once to the
     * signed-in manager instead, outside any BulkMessage row.
     *
     * @return ?string  a note for the save confirmation
     */
    private function sendToMembers(Announcements $announcement, Request $request, BulkMessaging $bulk): ?string
    {
        $note = $request->has("is_send_test_member_email") ? $this->testToMember($announcement, $bulk) : null;

        if (! $request->has("is_send_member_email") || $announcement->member_bulk_message_id) {
            return $note;
        }

        if (! AffiliationType::where('key', 'member')->exists()) {
            // No "member" affiliation type: the Membership module isn't on, so
            // the audience query below would resolve to every contact instead.
            return trans("panel.send_member_email_unavailable");
        }

        $message = BulkMessage::create([
            'channels' => ['email'],
            'criteria' => ['affiliation' => ['member']],
            'informational' => true,
            'subject' => $announcement->subject,
            'body' => $announcement->detail,
            'created_by' => Auth::id(),
        ]);

        $claimed = Announcements::whereKey($announcement->id)->whereNull('member_bulk_message_id')
            ->update(['member_bulk_message_id' => $message->id]);

        if (! $claimed) {
            $message->delete(); // already sent on an earlier save

            return $note;
        }

        $count = $bulk->start($message, Auth::id());
        $this->set_log('other', "Duyuru üyelere gönderildi: {$announcement->subject} (bulk mesaj #{$message->id}, {$count} alıcı)");

        return trans('panel.sent_to_members_count', ['count' => $count]);
    }

    private function testToMember(Announcements $announcement, BulkMessaging $bulk): ?string
    {
        $user = Auth::user();

        $message = new BulkMessage([
            'subject' => $announcement->subject,
            'body' => $announcement->detail,
            'informational' => true,
        ]);

        $recipient = new BulkMessageRecipient(['email' => $user->email]);
        $recipient->setRelation('contact', $user->contact);
        $recipient->email_status = BulkMessageRecipient::PENDING;

        try {
            $bulk->deliver($message, $recipient);
        } catch (Throwable $e) {
            return trans("panel.send_test_member_email_failed", ['message' => $e->getMessage()]);
        }

        return trans("panel.send_test_member_email_success");
    }
}
