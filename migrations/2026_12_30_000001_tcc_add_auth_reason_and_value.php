<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class TccAddAuthReasonAndValue extends Migration
{
    private $tableName = 'tcc';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->integer('auth_reason')->nullable();
            $table->index('auth_reason');
            // Apple TCC.db: 0 denied, 1 unknown, 2 allowed, 3 limited.
            // Module extension: 4 = MDM AllowStandardUserToSetSystemService (not a grant/deny).
            $table->integer('auth_value')->nullable();
            $table->index('auth_value');
        });

        $db = Capsule::connection();

        // Legacy rows predating auth_value: map boolean allowed → Apple-style auth_value.
        // Loses unknown/limited distinction for old data until the next client check-in.
        $db->table($this->tableName)
            ->whereNull('auth_value')
            ->where('allowed', 1)
            ->update(['auth_value' => 2]);

        $db->table($this->tableName)
            ->whereNull('auth_value')
            ->where('allowed', 0)
            ->update(['auth_value' => 0]);
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropColumn('auth_reason');
            $table->dropColumn('auth_value');
        });
        // Do not clear auth_value semantics beyond drop — irreversible backfill.
    }
}
