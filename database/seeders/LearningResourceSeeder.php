<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\LearningResource;
use Illuminate\Database\Seeder;

class LearningResourceSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Course::orderBy('id')->get();

        $blueprint = [
            0 => [
                [
                    'title' => 'Dokumentasi Resmi Laravel 12 — Routing & Authorization',
                    'url' => 'https://laravel.com/docs/12.x/authorization',
                    'category' => 'documentation',
                    'description' => 'Rujukan resmi implementasi Gate, Policy, dan Scoped Route Model Binding pada Laravel 12.',
                ],
                [
                    'title' => 'OWASP Top 10: Broken Access Control & Mitigasi IDOR',
                    'url' => 'https://owasp.org/Top10/A01_2021-Broken_Access_Control/',
                    'category' => 'article',
                    'description' => 'Panduan industri untuk mencegah kebocoran data lintas pengguna dan kegagalan otorisasi.',
                ],
                [
                    'title' => 'Tailwind CSS v4 — Responsive Design & Utility Classes',
                    'url' => 'https://tailwindcss.com/docs/responsive-design',
                    'category' => 'documentation',
                    'description' => 'Panduan penataan antarmuka adaptif untuk desktop dan perangkat mobile.',
                ],
            ],
            1 => [
                [
                    'title' => 'Use The Index, Luke — Panduan Praktis B-Tree Indexing SQL',
                    'url' => 'https://use-the-index-luke.com/',
                    'category' => 'article',
                    'description' => 'Penjelasan mendalam cara kerja indeks basis data dan pembacaan EXPLAIN plan.',
                ],
                [
                    'title' => 'MySQL 8.0 Reference Manual — Optimization & Indexes',
                    'url' => 'https://dev.mysql.com/doc/refman/8.0/en/optimization-indexes.html',
                    'category' => 'documentation',
                    'description' => 'Dokumentasi resmi optimasi indeks komposit dan foreign key constraint di MySQL.',
                ],
            ],
            2 => [
                [
                    'title' => 'Cloudflare Learning — Apa Itu Model OSI & TCP/IP?',
                    'url' => 'https://www.cloudflare.com/learning/ddos/glossary/open-systems-interconnection-model-osi/',
                    'category' => 'article',
                    'description' => 'Ringkasan visual 7 lapisan OSI beserta contoh protokol nyata di tiap lapisan.',
                ],
                [
                    'title' => 'RFC 9110 — HTTP Semantics Specification',
                    'url' => 'https://httpwg.org/specs/rfc9110.html',
                    'category' => 'documentation',
                    'description' => 'Spesifikasi standar method, kode status, dan header keamanan protokol HTTP.',
                ],
            ],
            3 => [
                [
                    'title' => 'Harvard Business Review — Value Chain & Competitive Advantage',
                    'url' => 'https://hbr.org/',
                    'category' => 'article',
                    'description' => 'Kajian peran strategis sistem informasi dalam rantai nilai organisasi modern.',
                ],
                [
                    'title' => 'MIT Sloan Management Review — Digital Transformation',
                    'url' => 'https://sloanreview.mit.edu/',
                    'category' => 'article',
                    'description' => 'Studi kasus adopsi sistem enterprise dan tata kelola TI di perusahaan.',
                ],
            ],
            4 => [
                [
                    'title' => 'UML Diagrams — Panduan Use Case, Activity, dan Sequence',
                    'url' => 'https://www.uml-diagrams.org/',
                    'category' => 'documentation',
                    'description' => 'Referensi notasi standar UML 2.5 untuk analisis dan perancangan perangkat lunak.',
                ],
                [
                    'title' => 'Refactoring.Guru — Design Patterns & Clean Architecture',
                    'url' => 'https://refactoring.guru/',
                    'category' => 'article',
                    'description' => 'Katalog pola desain dan teknik refactor untuk menjaga kualitas kode jangka panjang.',
                ],
            ],
        ];

        foreach ($courses as $index => $course) {
            foreach ($blueprint[$index] ?? [] as $item) {
                $resource = new LearningResource([
                    'title' => $item['title'],
                    'url' => $item['url'],
                    'category' => $item['category'],
                    'description' => $item['description'],
                ]);
                $resource->course_id = $course->id;
                $resource->created_by = $course->lecturer_id;
                $resource->save();
            }
        }
    }
}
