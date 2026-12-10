<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AcademicResource;
use App\Models\User;
use App\Services\EduShareAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EduShareAiController extends Controller
{
    public function __construct(private readonly EduShareAiService $ai)
    {
    }

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|min:2|max:1000',
            'resource_id' => 'nullable|integer|exists:academic_resources,id',
            'course_id' => 'nullable|integer|exists:courses,id',
            'language' => ['nullable', Rule::in(['en', 'bn'])],
        ]);

        /** @var User $user */
        $user = auth('api')->user();
        $language = $validated['language'] ?? 'en';

        if (!empty($validated['resource_id'])) {
            $resource = AcademicResource::findOrFail($validated['resource_id']);
            if (!$this->ai->userCanAccessResource($user, $resource)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to query this restricted resource.',
                ], 403);
            }
            $resources = collect([$resource]);
        } else {
            $resources = $this->ai->getAuthorizedResources(
                $user,
                !empty($validated['course_id']) ? (int) $validated['course_id'] : null
            );
        }

        if ($resources->isEmpty()) {
            return response()->json([
                'success' => true,
                'answer' => $language === 'bn'
                    ? 'আপনার জন্য এখনো কোনো উন্মুক্ত বা অনুমোদিত কোর্স উপকরণ পাওয়া যায়নি।'
                    : 'No authorized course materials are available for your account yet.',
                'citations' => [],
                'mode' => 'grounded_rag',
            ]);
        }

        $result = $this->ai->answerQuestion($resources, trim($validated['question']), $language);

        return response()->json([
            'success' => true,
            'answer' => $result['answer'],
            'citations' => $result['citations'],
            'mode' => $result['mode'],
        ]);
    }

    public function summarize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'resource_id' => 'required|integer|exists:academic_resources,id',
            'language' => ['nullable', Rule::in(['en', 'bn'])],
        ]);

        /** @var User $user */
        $user = auth('api')->user();
        $resource = AcademicResource::findOrFail($validated['resource_id']);

        if (!$this->ai->userCanAccessResource($user, $resource)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to summarize this restricted resource.',
            ], 403);
        }

        $result = $this->ai->summarizeResource($resource, $validated['language'] ?? 'en');

        return response()->json([
            'success' => true,
            'resourceTitle' => $resource->title,
            'courseCode' => $resource->course_code,
            'summary' => $result['summary'],
            'keyPoints' => $result['keyPoints'],
            'studyTip' => $result['studyTip'],
            'mode' => $result['mode'],
        ]);
    }

    public function quiz(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'resource_id' => 'required|integer|exists:academic_resources,id',
            'count' => 'nullable|integer|min:1|max:5',
            'language' => ['nullable', Rule::in(['en', 'bn'])],
        ]);

        /** @var User $user */
        $user = auth('api')->user();
        $resource = AcademicResource::findOrFail($validated['resource_id']);

        if (!$this->ai->userCanAccessResource($user, $resource)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to generate a quiz for this restricted resource.',
            ], 403);
        }

        $result = $this->ai->generateQuiz(
            $resource,
            $validated['language'] ?? 'en',
            (int) ($validated['count'] ?? 3)
        );

        return response()->json([
            'success' => true,
            'resourceTitle' => $resource->title,
            'courseCode' => $resource->course_code,
            'questions' => $result['questions'],
            'mode' => $result['mode'],
        ]);
    }
}
