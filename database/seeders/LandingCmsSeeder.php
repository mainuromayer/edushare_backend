<?php

namespace Database\Seeders;

use App\Models\FAQ;
use App\Models\LandingCarouselSlide;
use App\Models\LandingFeature;
use App\Models\LandingPageContent;
use Illuminate\Database\Seeder;

class LandingCmsSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            'hero' => [
                'badge' => 'Trusted University Courseware & Study Hub',
                'title' => 'Learn smarter with',
                'highlight_title' => 'verified faculty resources.',
                'subtitle' => 'Explore lecture notes, slide decks, lab code, and recorded classes organized cleanly by course and department.',
                'search_placeholder' => 'Search courses (e.g. CSE 311), topics, or instructors...',
                'search_button_text' => 'Explore',
            ],
            'sections' => [
                'popular_courses_title' => 'Popular Courses',
                'popular_courses_link' => 'Browse all',
                'explore_title' => 'Explore Academic Resources',
                'explore_subtitle' => 'Filter by department to preview notes, slides, and recorded lectures.',
            ],
            'how_it_works_header' => [
                'title' => 'Built for students and faculty',
                'subtitle' => 'A straightforward workflow to share, request, and study academic materials securely.',
            ],
            'faq_header' => [
                'title' => 'Frequently Asked Questions',
                'subtitle' => 'Quick answers about course materials, faculty approvals, and AI study tools.',
            ],
            'banner' => [
                'title' => 'Everything your semester needs, in one hub.',
                'subtitle' => 'Seamless collaboration between students and verified university faculty across every department.',
                'badge_1' => 'Verified Faculty',
                'badge_2' => 'Course Organized',
            ],
            'footer' => [
                'tagline' => 'Academic Resource Platform',
                'copyright_text' => '© ' . date('Y') . ' EduShare',
            ],
        ];

        foreach ($sections as $section => $data) {
            LandingPageContent::firstOrCreate(['section' => $section], ['data' => $data]);
        }

        if (LandingCarouselSlide::count() === 0) {
            LandingCarouselSlide::insert([
                [
                    'badge' => 'Collaborative Learning',
                    'title' => 'Curated Study Materials Across Departments',
                    'subtitle' => 'Verified lecture notes, lab sheets, and problem sets in one place.',
                    'image' => 'uploads/cms/carousel/slide-1.jpg',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'badge' => 'Faculty-Led Instruction',
                    'title' => 'Direct Access to Classroom Lectures & Slides',
                    'subtitle' => 'Learn complex concepts faster with structured instructor resources.',
                    'image' => 'uploads/cms/carousel/slide-2.jpg',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'badge' => 'Focused Study Workspace',
                    'title' => 'Code, Notes & Exam Prep — Always Organized',
                    'subtitle' => 'Search by course code, bookmark favorites, and track your subjects.',
                    'image' => 'uploads/cms/carousel/slide-3.jpg',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (LandingFeature::count() === 0) {
            LandingFeature::insert([
                [
                    'title' => 'Browse Open Courseware',
                    'description' => 'Find lecture notes, slides, and recorded classes organized cleanly by course code and semester.',
                    'icon' => 'book-open',
                    'color' => 'blue',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Request Restricted Access',
                    'description' => 'Students can request access to protected exam materials and get quick approval from instructors.',
                    'icon' => 'layers',
                    'color' => 'indigo',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Faculty Publishing Control',
                    'description' => 'Instructors upload materials, manage student permissions, and track views and downloads.',
                    'icon' => 'users',
                    'color' => 'emerald',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (FAQ::count() === 0) {
            FAQ::insert([
                [
                    'que' => 'How do I access restricted course materials?',
                    'ans' => 'Click the Request button on any protected note or lecture video and explain your course enrollment or exam need. Once the course instructor approves your request, the material unlocks immediately.',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'que' => 'Who can upload lecture notes, slides, and lab code?',
                    'ans' => 'Registered faculty members across university departments can upload PDFs, slide decks, recorded classes, and source code, and choose whether each material is open or requires approval.',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'que' => 'How does the AI Study Assistant work?',
                    'ans' => 'Inside any unlocked resource or your study workspace, the AI Assistant summarizes key concepts, generates quick practice quizzes, and answers questions strictly using materials you have access to.',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'que' => 'Is EduShare free for university students?',
                    'ans' => 'Yes. Open courseware and instructor-approved study materials are completely free for registered students.',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }
}
