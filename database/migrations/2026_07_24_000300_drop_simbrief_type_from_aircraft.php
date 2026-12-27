<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Does nothing: phpvms 7 sites keep their per-aircraft `simbrief_type` values.
 * The file stays so that an update over an old copy replaces the drop.
 */
return new class() extends Migration {};
