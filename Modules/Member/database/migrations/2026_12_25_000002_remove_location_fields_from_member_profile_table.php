<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes location, city, state and country from the member profile. The stored values are
 * lost: back up `member_profile` first if they are needed. `down()` restores empty columns only.
 */
return new class extends Migration
{
    private const FIELDS = ['location', 'city', 'state_code', 'country_code'];

    public function up(): void
    {
        $this->forgetInChangeRequests();
        $this->forgetGridColumn();

        Schema::table('member_profile', function (Blueprint $table) {
            $table->dropIndex(['city']);
            $table->dropColumn(self::FIELDS);
        });
    }

    public function down(): void
    {
        Schema::table('member_profile', function (Blueprint $table) {
            $table->string('location', 150)->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('state_code', 10)->nullable();
            $table->string('country_code', 3)->default('IN');
        });
    }

    /**
     * Requests still list the removed fields, which no longer have a label or a column.
     */
    private function forgetInChangeRequests(): void
    {
        foreach (DB::table('member_change_request')->orderBy('id')->lazy() as $request) {
            $payload = json_decode((string) $request->payload, true) ?: [];
            $changed = json_decode((string) $request->changed_fields, true) ?: [];
            if (array_intersect(self::FIELDS, $changed) === []) {
                continue;
            }

            $payload['profile'] = array_diff_key($payload['profile'] ?? [], array_flip(self::FIELDS));
            if ($payload['profile'] === []) {
                unset($payload['profile']);
            }

            DB::table('member_change_request')->where('id', $request->id)->update([
                'payload' => json_encode($payload),
                'changed_fields' => json_encode(array_values(array_diff($changed, self::FIELDS))),
            ]);
        }
    }

    private function forgetGridColumn(): void
    {
        $menuId = DB::table('menu')->where('link', 'admin.member.index')->value('id');
        if ($menuId) {
            DB::table('columns')->where('menu_id', $menuId)->where('code', 'city')->delete();
        }
    }
};
