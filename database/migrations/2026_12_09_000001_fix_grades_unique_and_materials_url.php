<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan kemungkinan duplikat submission_id (simpan record terbaru) sebelum menambahkan unique index.
        $duplicateSubmissionIds = DB::table('grades')
            ->select('submission_id')
            ->groupBy('submission_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('submission_id');

        foreach ($duplicateSubmissionIds as $submissionId) {
            $keepId = DB::table('grades')
                ->where('submission_id', $submissionId)
                ->orderByDesc('id')
                ->value('id');

            DB::table('grades')
                ->where('submission_id', $submissionId)
                ->where('id', '!=', $keepId)
                ->delete();
        }

        if (! Schema::hasIndex('grades', 'grades_submission_id_unique')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->unique('submission_id', 'grades_submission_id_unique');
            });
        }

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('materials', function (Blueprint $table) {
                $table->string('external_url', 2048)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('grades', 'grades_submission_id_unique')) {
            Schema::table('grades', function (Blueprint $table) {
                $table->dropUnique('grades_submission_id_unique');
            });
        }

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('materials', function (Blueprint $table) {
                $table->string('external_url', 255)->nullable()->change();
            });
        }
    }
};
