<?php

use App\Models\Subject;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// No more accounts: each timeline lives at a private link /t/{code}, and anyone with it can edit.
// Existing timelines get a code here; slugs and users go.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->string('code', 16)->nullable()->after('id');
        });
        foreach (DB::table('subjects')->pluck('id') as $id) {
            // Its own generator: Subject::newCode() also checks columns added by later migrations.
            DB::table('subjects')->where('id', $id)->update(['code' => (new \Random\Randomizer)->getBytesFromString(Subject::ALPHABET, Subject::CODE_LENGTH)]);
        }
        Schema::table('subjects', function (Blueprint $table) {
            $table->unique('code');
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
        Schema::dropIfExists('users');
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->string('slug')->nullable();
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('login_token', 64)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }
};
