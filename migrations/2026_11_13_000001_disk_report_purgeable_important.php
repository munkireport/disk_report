<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class DiskReportPurgeableImportant extends Migration
{
    private $tableName = 'diskreport';

    public function up()
    {
        $capsule = new Capsule();

        if (! $capsule::schema()->hasColumn($this->tableName, 'freespace_important')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->bigInteger('freespace_important')->nullable();
                $table->index('freespace_important', 'diskreport_freespace_important');
            });
        }

        if (! $capsule::schema()->hasColumn($this->tableName, 'purgeable')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->bigInteger('purgeable')->nullable();
                $table->index('purgeable', 'diskreport_purgeable');
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();

        if ($capsule::schema()->hasColumn($this->tableName, 'freespace_important')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex('diskreport_freespace_important');
                $table->dropColumn('freespace_important');
            });
        }

        if ($capsule::schema()->hasColumn($this->tableName, 'purgeable')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropIndex('diskreport_purgeable');
                $table->dropColumn('purgeable');
            });
        }
    }
}
