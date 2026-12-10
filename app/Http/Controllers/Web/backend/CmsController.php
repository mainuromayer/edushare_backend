<?php

namespace App\Http\Controllers\Web\backend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\FAQ;
use App\Models\LandingCarouselSlide;
use App\Models\LandingFeature;
use App\Models\LandingPageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CmsController extends Controller
{
    private function respondSuccess(Request $request, string $message)
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }
        return redirect()->back()->with('success', $message);
    }

    /* =========================================================================
     * 1. HERO SECTION
     * ========================================================================= */
    public function hero()
    {
        $hero = LandingPageContent::getSection('hero', [
            'badge' => 'Trusted University Courseware & Study Hub',
            'title' => 'Learn smarter with',
            'highlight_title' => 'verified faculty resources.',
            'subtitle' => 'Explore lecture notes, slide decks, lab code, and recorded classes organized cleanly by course and department.',
            'search_placeholder' => 'Search courses (e.g. CSE 311), topics, or instructors...',
            'search_button_text' => 'Explore',
        ]);

        return view('backend.layout.cms.hero', compact('hero'));
    }

    public function updateHero(Request $request)
    {
        $validated = $request->validate([
            'badge' => 'required|string|max:150',
            'title' => 'required|string|max:150',
            'highlight_title' => 'required|string|max:150',
            'subtitle' => 'required|string|max:2000',
            'search_placeholder' => 'required|string|max:200',
            'search_button_text' => 'required|string|max:50',
        ]);

        LandingPageContent::updateOrCreate(
            ['section' => 'hero'],
            ['data' => $validated]
        );

        ActivityLog::record('CMS_HERO_UPDATED', 'Updated landing page Hero section content');

        return $this->respondSuccess($request, 'Hero section updated successfully.');
    }

    /* =========================================================================
     * 2. CAROUSEL SLIDES (Yajra DataTables CRUD)
     * ========================================================================= */
    public function carousel(Request $request)
    {
        if ($request->ajax()) {
            $query = LandingCarouselSlide::orderBy('sort_order')->latest();

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($s) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $s->id . '"></div>')
                ->addColumn('preview_img', function ($s) {
                    $src = asset($s->image);
                    return '<img src="' . e($src) . '" alt="' . e($s->title) . '" style="width: 72px; height: 44px; object-fit: cover; border-radius: 6px;">';
                })
                ->editColumn('title', fn ($s) => Str::limit($s->title, 40))
                ->addColumn('status_switch', function ($s) {
                    $checked = $s->is_active ? 'checked' : '';
                    return '<div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" ' . $checked . ' onchange="toggleSlideStatus(' . $s->id . ')">
                            </div>';
                })
                ->addColumn('action', function ($s) {
                    $detail = htmlspecialchars(json_encode([
                        'badge' => $s->badge,
                        'title' => $s->title,
                        'subtitle' => trim(strip_tags($s->subtitle ?? '')) ?: '-',
                        'order' => $s->sort_order,
                        'status' => $s->is_active ? 'Active' : 'Hidden',
                        'image' => $s->image,
                    ]), ENT_QUOTES, 'UTF-8');

                    $payload = htmlspecialchars(json_encode([
                        'id' => $s->id,
                        'badge' => $s->badge,
                        'title' => $s->title,
                        'subtitle' => $s->subtitle,
                        'sort_order' => $s->sort_order,
                        'image_url' => asset($s->image),
                    ]), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>'
                        . '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditSlideModal(this)" data-slide="' . $payload . '"><i class="fa-solid fa-pen"></i></button>'
                        . '<button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteSlide(' . $s->id . ')"><i class="fa-solid fa-trash"></i></button>';
                })
                ->rawColumns(['checkbox', 'preview_img', 'status_switch', 'action'])
                ->make(true);
        }

        return view('backend.layout.cms.carousel');
    }

    public function storeCarousel(Request $request)
    {
        $validated = $request->validate([
            'badge' => 'required|string|max:100',
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $path = $this->saveImage($request->file('image'));

        $slide = LandingCarouselSlide::create([
            'badge' => $validated['badge'],
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'sort_order' => $validated['sort_order'] ?? 0,
            'image' => $path,
            'is_active' => true,
        ]);

        ActivityLog::record('CMS_SLIDE_CREATED', "Added carousel slide \"{$slide->title}\"");

        return $this->respondSuccess($request, 'Carousel slide added.');
    }

    public function updateCarousel(Request $request, $id)
    {
        $slide = LandingCarouselSlide::findOrFail($id);

        $validated = $request->validate([
            'badge' => 'required|string|max:100',
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $data = [
            'badge' => $validated['badge'],
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'sort_order' => $validated['sort_order'] ?? $slide->sort_order,
        ];

        if ($request->hasFile('image')) {
            $oldPath = public_path($slide->image);
            if (File::exists($oldPath) && !str_contains($slide->image, 'slide-1.jpg') && !str_contains($slide->image, 'slide-2.jpg') && !str_contains($slide->image, 'slide-3.jpg')) {
                File::delete($oldPath);
            }
            $data['image'] = $this->saveImage($request->file('image'));
        }

        $slide->update($data);
        ActivityLog::record('CMS_SLIDE_UPDATED', "Updated carousel slide \"{$slide->title}\"");

        return $this->respondSuccess($request, 'Carousel slide updated.');
    }

    public function toggleCarousel(Request $request, $id)
    {
        $slide = LandingCarouselSlide::findOrFail($id);
        $slide->update(['is_active' => !$slide->is_active]);

        return $this->respondSuccess($request, 'Slide visibility updated.');
    }

    public function destroyCarousel(Request $request, $id)
    {
        $slide = LandingCarouselSlide::findOrFail($id);
        $title = $slide->title;
        $oldPath = public_path($slide->image);
        if (File::exists($oldPath) && !str_contains($slide->image, 'slide-1.jpg') && !str_contains($slide->image, 'slide-2.jpg') && !str_contains($slide->image, 'slide-3.jpg')) {
            File::delete($oldPath);
        }
        $slide->delete();

        ActivityLog::record('CMS_SLIDE_DELETED', "Deleted carousel slide \"{$title}\"");

        return $this->respondSuccess($request, 'Carousel slide deleted.');
    }

    public function bulkDestroyCarousel(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $slides = LandingCarouselSlide::whereIn('id', $ids)->get();
        foreach ($slides as $slide) {
            $oldPath = public_path($slide->image);
            if (File::exists($oldPath) && !str_contains($slide->image, 'slide-1.jpg') && !str_contains($slide->image, 'slide-2.jpg') && !str_contains($slide->image, 'slide-3.jpg')) {
                File::delete($oldPath);
            }
            $slide->delete();
        }
        ActivityLog::record('CMS_SLIDE_BULK_DELETED', 'Bulk deleted ' . $slides->count() . ' carousel slide(s)');
        return $this->respondSuccess($request, $slides->count() . ' slide(s) deleted.');
    }

    private function saveImage($file): string
    {
        $dir = public_path('uploads/cms/carousel');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        $name = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $name);
        return 'uploads/cms/carousel/' . $name;
    }

    /* =========================================================================
     * 3. HOW IT WORKS SECTION & FEATURE CARDS
     * ========================================================================= */
    public function howItWorks(Request $request)
    {
        if ($request->ajax()) {
            $query = LandingFeature::orderBy('sort_order')->latest();

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($f) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $f->id . '"></div>')
                ->editColumn('description', fn ($f) => Str::limit(trim(strip_tags($f->description)), 52))
                ->addColumn('badge_color', fn ($f) => '<span class="badge bg-primary">' . e(ucfirst($f->color)) . '</span>')
                ->addColumn('status_switch', function ($f) {
                    $checked = $f->is_active ? 'checked' : '';
                    return '<div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" ' . $checked . ' onchange="toggleFeatureStatus(' . $f->id . ')">
                            </div>';
                })
                ->addColumn('action', function ($f) {
                    $detail = htmlspecialchars(json_encode([
                        'title' => $f->title,
                        'description' => trim(strip_tags($f->description ?? '')) ?: '-',
                        'icon' => $f->icon,
                        'color' => ucfirst($f->color),
                        'order' => $f->sort_order,
                        'status' => $f->is_active ? 'Active' : 'Hidden',
                    ]), ENT_QUOTES, 'UTF-8');

                    $payload = htmlspecialchars(json_encode([
                        'id' => $f->id,
                        'title' => $f->title,
                        'description' => $f->description,
                        'icon' => $f->icon,
                        'color' => $f->color,
                        'sort_order' => $f->sort_order,
                    ]), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>'
                        . '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditFeatureModal(this)" data-feature="' . $payload . '"><i class="fa-solid fa-pen"></i></button>'
                        . '<button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteFeature(' . $f->id . ')"><i class="fa-solid fa-trash"></i></button>';
                })
                ->rawColumns(['checkbox', 'badge_color', 'status_switch', 'action'])
                ->make(true);
        }

        $header = LandingPageContent::getSection('how_it_works_header', [
            'title' => 'Built for students and faculty',
            'subtitle' => 'A straightforward workflow to share, request, and study academic materials securely.',
        ]);

        return view('backend.layout.cms.how-it-works', compact('header'));
    }

    public function updateHowItWorksHeader(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'subtitle' => 'required|string|max:400',
        ]);

        LandingPageContent::updateOrCreate(
            ['section' => 'how_it_works_header'],
            ['data' => $validated]
        );

        ActivityLog::record('CMS_HOW_IT_WORKS_UPDATED', 'Updated How It Works section header');

        return $this->respondSuccess($request, 'Section header updated.');
    }

    public function storeFeature(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:2000',
            'icon' => ['required', Rule::in(['book-open', 'layers', 'users', 'shield', 'sparkles', 'graduation-cap'])],
            'color' => ['required', Rule::in(['blue', 'indigo', 'emerald', 'amber', 'violet', 'rose'])],
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $feature = LandingFeature::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'icon' => $validated['icon'],
            'color' => $validated['color'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        ActivityLog::record('CMS_FEATURE_CREATED', "Added landing feature card \"{$feature->title}\"");

        return $this->respondSuccess($request, 'Feature card added.');
    }

    public function updateFeature(Request $request, $id)
    {
        $feature = LandingFeature::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:2000',
            'icon' => ['required', Rule::in(['book-open', 'layers', 'users', 'shield', 'sparkles', 'graduation-cap'])],
            'color' => ['required', Rule::in(['blue', 'indigo', 'emerald', 'amber', 'violet', 'rose'])],
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $feature->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'icon' => $validated['icon'],
            'color' => $validated['color'],
            'sort_order' => $validated['sort_order'] ?? $feature->sort_order,
        ]);

        ActivityLog::record('CMS_FEATURE_UPDATED', "Updated landing feature card \"{$feature->title}\"");

        return $this->respondSuccess($request, 'Feature card updated.');
    }

    public function toggleFeature(Request $request, $id)
    {
        $feature = LandingFeature::findOrFail($id);
        $feature->update(['is_active' => !$feature->is_active]);

        return $this->respondSuccess($request, 'Feature status updated.');
    }

    public function destroyFeature(Request $request, $id)
    {
        $feature = LandingFeature::findOrFail($id);
        $title = $feature->title;
        $feature->delete();

        ActivityLog::record('CMS_FEATURE_DELETED', "Deleted landing feature card \"{$title}\"");

        return $this->respondSuccess($request, 'Feature card deleted.');
    }

    public function bulkDestroyFeatures(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $count = LandingFeature::whereIn('id', $ids)->delete();
        ActivityLog::record('CMS_FEATURE_BULK_DELETED', "Bulk deleted {$count} landing feature card(s)");
        return $this->respondSuccess($request, "{$count} feature card(s) deleted.");
    }

    /* =========================================================================
     * 4. PAGE SECTIONS, BANNER & FOOTER
     * ========================================================================= */
    public function sections()
    {
        $sections = LandingPageContent::getSection('sections', [
            'popular_courses_title' => 'Popular Courses',
            'popular_courses_link' => 'Browse all',
            'explore_title' => 'Explore Academic Resources',
            'explore_subtitle' => 'Filter by department to preview notes, slides, and recorded lectures.',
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

        return view('backend.layout.cms.sections', compact('sections', 'banner', 'footer'));
    }

    public function updateSections(Request $request)
    {
        $validated = $request->validate([
            'popular_courses_title' => 'required|string|max:150',
            'popular_courses_link' => 'required|string|max:80',
            'explore_title' => 'required|string|max:180',
            'explore_subtitle' => 'required|string|max:400',
            'banner_title' => 'required|string|max:200',
            'banner_subtitle' => 'required|string|max:2000',
            'banner_badge_1' => 'required|string|max:80',
            'banner_badge_2' => 'required|string|max:80',
            'footer_tagline' => 'required|string|max:150',
            'footer_copyright' => 'required|string|max:150',
        ]);

        LandingPageContent::updateOrCreate(
            ['section' => 'sections'],
            ['data' => [
                'popular_courses_title' => $validated['popular_courses_title'],
                'popular_courses_link' => $validated['popular_courses_link'],
                'explore_title' => $validated['explore_title'],
                'explore_subtitle' => $validated['explore_subtitle'],
            ]]
        );

        LandingPageContent::updateOrCreate(
            ['section' => 'banner'],
            ['data' => [
                'title' => $validated['banner_title'],
                'subtitle' => $validated['banner_subtitle'],
                'badge_1' => $validated['banner_badge_1'],
                'badge_2' => $validated['banner_badge_2'],
            ]]
        );

        LandingPageContent::updateOrCreate(
            ['section' => 'footer'],
            ['data' => [
                'tagline' => $validated['footer_tagline'],
                'copyright_text' => $validated['footer_copyright'],
            ]]
        );

        ActivityLog::record('CMS_SECTIONS_UPDATED', 'Updated landing page sections, banner, and footer');

        return $this->respondSuccess($request, 'Landing page sections & footer updated.');
    }

    /* =========================================================================
     * 5. FAQ MANAGEMENT (Yajra DataTables CRUD + Section Header)
     * ========================================================================= */
    public function faq(Request $request)
    {
        if ($request->ajax()) {
            $query = FAQ::orderByDesc('id');

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($f) => '<div class="form-check mb-0"><input class="form-check-input bulk-row-cb" type="checkbox" value="' . $f->id . '"></div>')
                ->editColumn('que', fn ($f) => Str::limit(strip_tags($f->que), 60))
                ->addColumn('ans_preview', fn ($f) => Str::limit(trim(strip_tags($f->ans)), 85))
                ->addColumn('status_switch', function ($f) {
                    $checked = $f->status === 'active' ? 'checked' : '';
                    return '<div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" ' . $checked . ' onchange="toggleFaqStatus(' . $f->id . ')">
                            </div>';
                })
                ->addColumn('action', function ($f) {
                    $detail = htmlspecialchars(json_encode([
                        'question' => $f->que,
                        'answer' => trim(strip_tags($f->ans ?? '')) ?: '-',
                        'status' => ucfirst($f->status),
                    ]), ENT_QUOTES, 'UTF-8');

                    $payload = htmlspecialchars(json_encode([
                        'id' => $f->id,
                        'que' => $f->que,
                        'ans' => $f->ans,
                        'status' => $f->status,
                    ]), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" class="btn btn-sm btn-primary me-1" title="Details" onclick="showDetailsModal(this)" data-details="' . $detail . '"><i class="fa-solid fa-eye"></i></button>'
                        . '<button type="button" class="btn btn-sm btn-info me-1" title="Edit" onclick="openEditFaqModal(this)" data-faq="' . $payload . '"><i class="fa-solid fa-pen"></i></button>'
                        . '<button type="button" class="btn btn-sm btn-danger" title="Delete" onclick="deleteFaq(' . $f->id . ')"><i class="fa-solid fa-trash"></i></button>';
                })
                ->rawColumns(['checkbox', 'status_switch', 'action'])
                ->make(true);
        }

        $header = LandingPageContent::getSection('faq_header', [
            'title' => 'Frequently Asked Questions',
            'subtitle' => 'Quick answers about course materials, faculty approvals, and AI study tools.',
        ]);

        return view('backend.layout.cms.faq', compact('header'));
    }

    public function updateFaqHeader(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'subtitle' => 'required|string|max:400',
        ]);

        LandingPageContent::updateOrCreate(
            ['section' => 'faq_header'],
            ['data' => $validated]
        );

        ActivityLog::record('CMS_FAQ_HEADER_UPDATED', 'Updated landing page FAQ section header');

        return $this->respondSuccess($request, 'FAQ section header updated.');
    }

    public function storeFaq(Request $request)
    {
        $validated = $request->validate([
            'que' => 'required|string|max:255',
            'ans' => 'required|string|min:5|max:4000',
        ]);

        $faq = FAQ::create([
            'que' => trim($validated['que']),
            'ans' => $validated['ans'],
            'status' => 'active',
        ]);

        ActivityLog::record('CMS_FAQ_CREATED', "Added FAQ \"{$faq->que}\"");

        return $this->respondSuccess($request, 'FAQ item added.');
    }

    public function updateFaq(Request $request, $id)
    {
        $faq = FAQ::findOrFail($id);

        $validated = $request->validate([
            'que' => 'required|string|max:255',
            'ans' => 'required|string|min:5|max:4000',
        ]);

        $faq->update([
            'que' => trim($validated['que']),
            'ans' => $validated['ans'],
        ]);

        ActivityLog::record('CMS_FAQ_UPDATED', "Updated FAQ \"{$faq->que}\"");

        return $this->respondSuccess($request, 'FAQ item updated.');
    }

    public function toggleFaq(Request $request, $id)
    {
        $faq = FAQ::findOrFail($id);
        $faq->update(['status' => $faq->status === 'active' ? 'inactive' : 'active']);

        return $this->respondSuccess($request, 'FAQ visibility updated.');
    }

    public function destroyFaq(Request $request, $id)
    {
        $faq = FAQ::findOrFail($id);
        $que = $faq->que;
        $faq->delete();

        ActivityLog::record('CMS_FAQ_DELETED', "Deleted FAQ \"{$que}\"");

        return $this->respondSuccess($request, 'FAQ item deleted.');
    }

    public function bulkDestroyFaq(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer'])['ids'];
        $count = FAQ::whereIn('id', $ids)->delete();
        ActivityLog::record('CMS_FAQ_BULK_DELETED', "Bulk deleted {$count} FAQ item(s)");
        return $this->respondSuccess($request, "{$count} FAQ item(s) deleted.");
    }
}
