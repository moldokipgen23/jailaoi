<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AccountDeletion
{
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            // The authenticated session owns this operation, never a client user_id.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            // Remove private media before dropping the owning records. A storage
            // failure aborts deletion so it can be retried rather than silently orphaning files.
            if (!empty($user->image)) $this->removeFile('public', 'images/user/'.basename($user->image));
            if (Schema::hasTable('tbl_artist_kyc')) {
                foreach (DB::table('tbl_artist_kyc')->where('user_id', $user->id)->get() as $kyc) {
                    foreach (['id_front_img', 'id_back_img'] as $column) {
                        if (!empty($kyc->$column)) $this->removeFile('public', 'kyc/'.basename($kyc->$column));
                    }
                }
            }
            if (Schema::hasTable('idol_applications')) {
                $applications = DB::table('idol_applications')->where('user_id', $user->id)->get();
                foreach ($applications as $application) {
                    if (!empty($application->photo_path)) $this->removeFile('idol_private', $application->photo_path);
                    if (Schema::hasTable('idol_submissions')) {
                        foreach (DB::table('idol_submissions')->where('application_id', $application->id)->get() as $submission) {
                            foreach (['private_path', 'playback_path', 'thumbnail_path'] as $column) {
                                if (!empty($submission->$column)) $this->removeFile('idol_private', $submission->$column);
                            }
                        }
                        $changes = ['status'=>'withdrawn', 'private_path'=>'', 'song_title'=>'Deleted performance'];
                        foreach (['playback_path', 'thumbnail_path'] as $column) {
                            if (Schema::hasColumn('idol_submissions', $column)) $changes[$column] = null;
                        }
                        if (Schema::hasColumn('idol_submissions', 'is_public')) $changes['is_public'] = false;
                        DB::table('idol_submissions')->where('application_id', $application->id)->update($changes);
                    }
                    if (Schema::hasTable('idol_guardian_consents')) {
                        DB::table('idol_guardian_consents')->where('application_id', $application->id)->delete();
                    }
                }
            }
            foreach (['tbl_comment', 'tbl_content_like', 'tbl_history', 'tbl_play',
                'tbl_favorite', 'tbl_follow', 'tbl_interests', 'tbl_watch_later',
                'tbl_read_notification', 'tbl_user_notification_tracking', 'tbl_play_error',
                'tbl_block_channel', 'tbl_content_report', 'tbl_notification',
                'tbl_user_badges_bonus', 'tbl_artist_kyc', 'tbl_monetization_applications',
                'tbl_feed_comment', 'tbl_feed_like', 'tbl_feed_report',
                'tbl_event_join_user', 'tbl_live_history', 'tbl_live_user',
                'tbl_content_view', 'tbl_user_action', 'tbl_user_summary',
                'tbl_playlist_content', 'tbl_listener_playlists', 'listener_playlists',
                'tbl_artist_requests', 'tbl_support_ticket', 'idol_updates',
                'idol_voter_verifications', 'idol_votes'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                    DB::table($table)->where('user_id', $user->id)->delete();
                }
            }
            if (Schema::hasTable('tbl_subscriber')) {
                DB::table('tbl_subscriber')->where('user_id', $user->id)->delete();
            }
            if (Schema::hasTable('idol_viewer_blocks')) {
                DB::table('idol_viewer_blocks')->where('viewer_user_id', $user->id)
                    ->orWhere('blocked_user_id', $user->id)->delete();
            }
            // Keep transaction/competition audit records, but erase account identity.
            // A unique tombstone avoids unique-key collisions between deleted owners.
            foreach (['store_subscriptions', 'tbl_transaction', 'tbl_cashfree_subscriptions', 'tbl_cashfree_orders',
                'tbl_coin_transaction', 'tbl_rent_transaction', 'tbl_gift_transaction',
                'tbl_artist_earnings', 'tbl_withdrawal_requests', 'tbl_withdrawal_request',
                'tbl_artist', 'idol_applications'] as $table) {
                if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'user_id')) continue;
                $updates = ['user_id' => $table === 'idol_applications' ? PHP_INT_MAX - $user->id : 0];
                if ($table === 'idol_applications') {
                    $updates += ['status' => 'withdrawn', 'legal_name' => 'Deleted account',
                        'stage_name' => 'Deleted account', 'email' => '', 'phone' => '',
                        'date_of_birth' => '1900-01-01', 'region' => '', 'language' => '',
                        'introduction' => null, 'media_consent' => false];
                    foreach (['custom_answers', 'form_snapshot', 'photo_path'] as $column) {
                        if (Schema::hasColumn($table, $column)) $updates[$column] = null;
                    }
                }
                // Use nullable artist linkage defined by its existing FK.
                if ($table === 'tbl_artist') $updates['user_id'] = null;
                DB::table($table)->where('user_id', $user->id)->update($updates);
            }
            if (Schema::hasTable('idol_certificates')) {
                foreach (DB::table('idol_certificates')->where('owner_user_id', $user->id)->get() as $certificate) {
                    if (!empty($certificate->pdf_path)) $this->removeFile('local', $certificate->pdf_path);
                }
                DB::table('idol_certificates')->where('owner_user_id', $user->id)
                    ->update(['owner_user_id' => null, 'recipient_name' => 'Deleted account',
                        'public_verification' => false, 'pdf_path' => null, 'template_snapshot' => '[]']);
            }
            $user->tokens()->delete();
            $user->delete();
        });
    }

    private function removeFile(string $disk, string $path): void
    {
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '://')) return;
        $storage = Storage::disk($disk);
        if ($storage->exists($path) && !$storage->delete($path)) {
            throw new \RuntimeException('Personal files could not be removed. Please retry deletion.');
        }
    }
}
