<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('anonymous_name')->nullable()->unique()->after('name');
        });

        $used = [];

        DB::table('users')->orderBy('id')->pluck('id')->each(function (int $id) use (&$used) {
            do {
                $name = 'Anonim'.random_int(1000, 9999);
            } while (isset($used[$name]));

            $used[$name] = true;

            DB::table('users')->where('id', $id)->update(['anonymous_name' => $name]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['anonymous_name']);
            $table->dropColumn('anonymous_name');
        });
    }
};
