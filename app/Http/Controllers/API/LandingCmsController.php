<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AcademicResource;
use App\Models\Course;
use App\Models\Department;
use App\Models\FAQ;
use App\Models\LandingCarouselSlide;
use App\Models\LandingFeature;
use App\Models\LandingPageContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LandingCmsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $hero = LandingPageContent::getSection('hero', [
            'badge' => 'Trusted University Courseware & Study Hub',
            'title' => 'Learn smarter with',
            'highlight_title' => 'verified faculty resources.',
            'subtitle' => 'Explore lecture notes, slide decks, lab code, and recorded classes organized cleanly by course and department.',
            'search_placeholder' => 'Search courses (e.g. CSE 311), topics, or instructors...',
            'search_button_text' => 'Explore',
        ]);

        $sections = LandingPageContent::getSection('sections', [
            'popular_courses_title' => 'Popular Courses',
            'popular_courses_link' => 'Browse all',
            'explore_title' => 'Explore Academic Resources',
            'explore_subtitle' => 'Filter by department to preview notes, slides, and recorded lectures.',
        ]);

        $howItWorksHeader = LandingPageContent::getSection('how_it_works_header', [
            'title' => 'Built for students and faculty',
            'subtitle' => 'A straightforward workflow to share, request, and study academic materials securely.',
        ]);

        $faqHeader = LandingPageContent::getSection('faq_header', [
            'title' => 'Frequently Asked Questions',
            'subtitle' => 'Quick answers about course materials, faculty approvals, and AI study tools.',
        ]);

        $faqs = FAQ::where('status', 'active')
            ->orderBy('id')
            ->get()
            ->map(fn ($f) => [
                'id' => $f->id,
                'question' => $f->que,
                'answer' => $f->ans,
            ]);

        $banner = LandingPageContent::getSection('banner', [
            'title' => 'Everything your semester needs, in one hub.',
            'subtitle' => 'Seamless collaboration between students and verified university faculty across every department.',
            'badge_1' => 'Verified Faculty',
            'badge_2' => 'Course Organized',
        ]);

        $footer = LandingPageContent::getSection('footer', [
            'tagline' => 'Academic Resource Platform',
            'copyright_text' => '© ' . date('Y') . ' EduShare',
        ]);

        $baseUrl = $request->getSchemeAndHttpHost();

        $slides = LandingCarouselSlide::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'badge' => $s->badge,
                'title' => $s->title,
                'subtitle' => $s->subtitle,
                'image' => '/' . ltrim($s->image, '/'),
                'image_url' => $baseUrl . '/' . ltrim($s->image, '/'),
            ]);

        $features = LandingFeature::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($f) => [
                'id' => $f->id,
                'title' => $f->title,
                'description' => $f->description,
                'icon' => $f->icon,
                'color' => $f->color,
            ]);

        $departments = Department::withCount('courses')
            ->orderBy('code')
            ->get()
            ->map(fn ($d) => [
                'id' => (string) $d->id,
                'name' => $d->name,
                'code' => $d->code,
                'coursesCount' => $d->courses_count,
            ]);

        $courses = Course::orderBy('code')
            ->get()
            ->map(fn ($c) => [
                'id' => (string) $c->id,
                'departmentId' => (string) $c->department_id,
                'code' => $c->code,
                'name' => $c->name,
                'semester' => $c->semester,
                'credits' => $c->credits,
            ]);

        $resources = AcademicResource::with(['faculty', 'department'])
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id' => (string) $r->id,
                'title' => $r->title,
                'description' => $r->description ?? '',
                'facultyId' => (string) $r->faculty_id,
                'facultyName' => $r->faculty?->name ?? 'Faculty',
                'facultyDesignation' => $r->faculty?->designation ?? 'Instructor',
                'facultyAvatar' => $r->faculty?->avatar ?? '',
                'departmentId' => (string) $r->department_id,
                'departmentName' => $r->department?->name ?? '',
                'courseId' => (string) $r->course_id,
                'courseCode' => $r->course_code,
                'courseName' => $r->course_name,
                'semester' => $r->semester ?? '',
                'topic' => $r->topic,
                'resourceType' => $r->resource_type,
                'visibility' => $r->visibility,
                'fileUrl' => $r->file_url ?? '',
                'fileName' => $r->file_name ?? '',
                'fileSize' => $r->file_size ?? '',
                'duration' => $r->duration,
                'previewContent' => $r->preview_content,
                'slideCount' => $r->slide_count,
                'tags' => $r->tags ?? [],
                'viewsCount' => $r->views_count,
                'downloadsCount' => $r->downloads_count,
                'createdAt' => $r->created_at?->toDateString() ?? '',
                'updatedAt' => $r->updated_at?->toDateString() ?? '',
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'hero' => $hero,
                'slides' => $slides,
                'sections' => $sections,
                'how_it_works' => [
                    'header' => $howItWorksHeader,
                    'items' => $features,
                ],
                'faq' => [
                    'header' => $faqHeader,
                    'items' => $faqs,
                ],
                'banner' => $banner,
                'footer' => $footer,
                'departments' => $departments,
                'courses' => $courses,
                'resources' => $resources,
            ],
        ]);
    }
}
