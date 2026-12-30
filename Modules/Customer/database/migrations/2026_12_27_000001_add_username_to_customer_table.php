<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Customer\Support\LoginIdentifier;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('email');
        });

        DB::table('customer')->orderBy('id')->select(['id', 'contact_number'])->each(function (object $customer) {
            DB::table('customer')->where('id', $customer->id)
                ->update(['username' => LoginIdentifier::usernameFor($customer->id, $customer->contact_number)]);
        });
    }

    public function down(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
