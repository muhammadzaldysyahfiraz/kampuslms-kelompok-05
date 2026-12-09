<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubmissionSeeder extends Seeder
{
    /**
     * Jalankan seeder pengumpulan tugas (submission) dan penilaian (grade).
     *
     * Hanya membuat submission pada tugas berstatus 'published' agar tidak ada
     * mahasiswa yang memiliki submission/nilai pada tugas berstatus draft.
     */
    public function run(): void
    {
        $dosenDemo = User::where('email', 'dosen@kampuslms.test')->firstOrFail();
        $mahasiswaDemo = User::where('email', 'mahasiswa@kampuslms.test')->firstOrFail();

        $courses = Course::orderBy('id')->get();
        $assignments = Assignment::where('status', 'published')->orderBy('id')->get();

        // Peta assignment_id => lecturer_id untuk grading bebas lazy-loading
        $assignmentLecturerMap = [];
        foreach ($courses as $course) {
            foreach ($assignments->where('course_id', $course->id) as $assignment) {
                $assignmentLecturerMap[$assignment->id] = $course->lecturer_id;
            }
        }

        $submissions = collect();
        $submissionMap = [];
        $stubPdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>endobj\n4 0 obj<< /Length 46 >>stream\nBT /F1 12 Tf 72 720 Td (KampusLMS Submission) Tj ET\nendstream endobj\nxref\n0 5\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000202 00000 n \ntrailer<< /Size 5 /Root 1 0 R >>\nstartxref\n298\n%%EOF\n";
        $writeFiles = ! app()->runningUnitTests();

        /*
        |--------------------------------------------------------------------------
        | SUBMISSION 1: Wajib milik $mahasiswaDemo pada MK 1 Tugas 1 (published)
        |--------------------------------------------------------------------------
        */
        $firstAssignment = $assignments->first();
        $demoFilePath = 'submissions/demo-mahasiswa-tugas-1-'.Str::uuid().'.pdf';
        if ($writeFiles) {
            Storage::disk('local')->put($demoFilePath, $stubPdf);
        }

        $submDemo = new Submission;
        $submDemo->assignment_id = $firstAssignment->id;
        $submDemo->user_id = $mahasiswaDemo->id;
        $submDemo->file_path = $demoFilePath;
        $submDemo->original_name = 'Laporan_Tugas1_Web_10241000.pdf';
        $submDemo->file_size = strlen($stubPdf);
        $submDemo->submitted_at = now()->subDays(11);
        $submDemo->is_late = false;
        $submDemo->note = 'Tugas 1 Pemrograman Web telah selesai diimplementasikan sesuai seluruh kriteria.';
        $submDemo->save();

        $submissions->push($submDemo);
        $submissionMap["{$firstAssignment->id}_{$mahasiswaDemo->id}"] = true;

        /*
        |--------------------------------------------------------------------------
        | GENERASI SISA 124 SUBMISSION (TOTAL 125 SUBMISSION PADA TUGAS PUBLISHED)
        |--------------------------------------------------------------------------
        */
        $sampleNotes = [
            'Berikut laporan tugas telah diselesaikan dan diuji pada lingkungan lokal.',
            'Pengumpulan berkas penugasan tepat waktu, seluruh requirement terpenuhi.',
            'Tugas telah direview dan seluruh unit testing lulus tanpa error.',
            'Mohon feedback dan masukan untuk pengembangan tugas berikutnya, Pak.',
            'Kode sumber dan dokumentasi telah diunggah sesuai format.',
        ];

        foreach ($courses as $courseIndex => $course) {
            $courseAssignments = $assignments->where('course_id', $course->id)->values();
            $targetCount = ($courseIndex === 0) ? 24 : 25;

            $enrolledStudents = $course->students()->get();
            // Pada MK 3, 4, dan 5 ($courseIndex >= 2), kecualikan $mahasiswaDemo
            // agar Submission ID 79 dipastikan bukan milik $mahasiswaDemo (untuk uji IDOR).
            $candidateStudents = $courseIndex >= 2
                ? $enrolledStudents->where('id', '!=', $mahasiswaDemo->id)->values()
                : $enrolledStudents;

            $candidatePairs = [];
            foreach ($courseAssignments as $assignment) {
                foreach ($candidateStudents as $student) {
                    $mapKey = "{$assignment->id}_{$student->id}";
                    if (! isset($submissionMap[$mapKey])) {
                        $candidatePairs[] = [$assignment, $student];
                    }
                }
            }

            shuffle($candidatePairs);
            $selectedPairs = array_slice($candidatePairs, 0, $targetCount);

            foreach ($selectedPairs as [$assignment, $student]) {
                $mapKey = "{$assignment->id}_{$student->id}";
                $isLate = (random_int(1, 100) <= 20);
                $submittedAt = $isLate
                    ? (clone $assignment->due_at)->addHours(random_int(2, 48))
                    : (clone $assignment->due_at)->subHours(random_int(2, 72));

                $filePath = 'submissions/'.Str::uuid().'.pdf';
                if ($writeFiles) {
                    Storage::disk('local')->put($filePath, $stubPdf);
                }

                $subm = new Submission;
                $subm->assignment_id = $assignment->id;
                $subm->user_id = $student->id;
                $subm->file_path = $filePath;
                $subm->original_name = "Tugas_{$assignment->id}_{$student->nim_nip}.pdf";
                $subm->file_size = strlen($stubPdf);
                $subm->submitted_at = $submittedAt;
                $subm->is_late = $isLate;
                $subm->note = $sampleNotes[array_rand($sampleNotes)];
                $subm->save();

                $submissions->push($subm);
                $submissionMap[$mapKey] = true;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PENILAIAN (GRADE) ±60% SUBMISSION (>= 70 GRADES)
        |--------------------------------------------------------------------------
        */
        $sampleFeedbacks = [
            'Struktur kode sangat rapi, pemisahan concern arsitektur terjaga dengan baik.',
            'Implementasi sudah memenuhi spesifikasi, pertahankan konsistensi dokumentasi.',
            'Hasil pengujian memuaskan, seluruh validasi masukan ditangani dengan benar.',
            'Pekerjaan luar biasa! Solusi yang diterapkan sangat elegan dan efisien.',
            'Secara umum bagus, perhatikan kembali optimasi query pada relasi bersarang.',
        ];

        $numberOfGrades = (int) floor($submissions->count() * 0.60);
        $submissionsToGrade = $submissions->shuffle()->take($numberOfGrades);

        if (! $submissionsToGrade->contains('id', $submDemo->id)) {
            $submissionsToGrade->push($submDemo);
        }

        foreach ($submissionsToGrade as $submission) {
            $graderId = $assignmentLecturerMap[$submission->assignment_id] ?? $dosenDemo->id;

            $grade = new Grade;
            $grade->submission_id = $submission->id;
            $grade->graded_by = $graderId;
            $grade->score = random_int(80, 100);
            $grade->feedback = $sampleFeedbacks[array_rand($sampleFeedbacks)];
            $grade->graded_at = now()->subDays(random_int(1, 5));
            $grade->save();
        }
    }
}
