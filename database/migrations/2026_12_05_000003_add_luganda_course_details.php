<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Luganda versions of the course page sections. Title and summary already have Luganda columns. */
return new class extends Migration {
    private array $columns = ['description_lg', 'outcomes_lg', 'audience_lg', 'requirements_lg'];

    public function up(): void
    {
        Schema::table('courses', function (Blueprint $t) {
            foreach ($this->columns as $column) {
                if (!Schema::hasColumn('courses', $column)) {
                    $t->text($column)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        $drop = array_values(array_filter($this->columns, fn (string $c) => Schema::hasColumn('courses', $c)));
        if ($drop) {
            Schema::table('courses', fn (Blueprint $t) => $t->dropColumn($drop));
        }
    }
};
