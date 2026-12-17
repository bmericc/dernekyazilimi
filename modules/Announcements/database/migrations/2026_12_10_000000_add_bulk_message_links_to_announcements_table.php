<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links an announcement to the bulk message (App\Models\BulkMessage) that
 * sent it to members, so a saved announcement is never re-sent on a later
 * edit.
 */
class AddBulkMessageLinksToAnnouncementsTable extends Migration
{
    public function up()
    {
        Schema::table('announcements', function (Blueprint $table) {
            if (! Schema::hasColumn('announcements', 'member_bulk_message_id')) {
                $table->unsignedBigInteger('member_bulk_message_id')->nullable()->after('send_mailing');
            }
        });
    }

    public function down()
    {
        //
    }
}
