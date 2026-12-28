<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Class Migration
 */
abstract class Migration extends \Illuminate\Database\Migrations\Migration
{
    /**
     * @return void
     */
    abstract public function up(); // @pest-ignore-type

    /**
     * @return void
     */
    public function down() {} // @pest-ignore-type
}
