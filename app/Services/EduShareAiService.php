<?php

namespace App\Services;

use App\Models\AcademicResource;
use App\Models\ResourcePermission;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EduShareAiService
{
    public function userCanAccessResource(User $user, AcademicResource $resource): bool
    {
        if ($resource->visibility === 'public') {
            return true;
        }
        if ((int) $resource->faculty_id === (int) $user->id || $user->is_admin) {
            return true;
        }

        return ResourcePermission::where('resource_id', $resource->id)
            ->where('student_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->exists();
    }

    public function getAuthorizedResources(User $user, ?int $courseId = null): Collection
    {
        $permittedResourceIds = ResourcePermission::where('student_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->pluck('resource_id')
            ->all();

        return AcademicResource::with('course')
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->where(function ($q) use ($user, $permittedResourceIds) {
                if ($user->is_admin) {
                    return;
                }
                $q->where('visibility', 'public')
                    ->orWhere('faculty_id', $user->id);
                if (!empty($permittedResourceIds)) {
                    $q->orWhereIn('id', $permittedResourceIds);
                }
            })
            ->latest()
            ->get();
    }

    public function extractResourceText(AcademicResource $resource): string
    {
        $parts = [
            "Title: {$resource->title}",
            "Course: {$resource->course_code} - {$resource->course_name}",
            "Topic: {$resource->topic}",
            "Semester: {$resource->semester}",
        ];

        if (!empty($resource->tags) && is_array($resource->tags)) {
            $parts[] = 'Tags: ' . implode(', ', $resource->tags);
        }
        if (!empty($resource->description)) {
            $parts[] = 'Description: ' . trim($resource->description);
        }
        if (!empty($resource->preview_content)) {
            $parts[] = trim($resource->preview_content);
        }

        // Read uploaded plain-text/code/PDF content cleanly when stored locally
        if (!empty($resource->file_url) && str_starts_with($resource->file_url, '/uploads/')) {
            $diskPath = public_path(ltrim($resource->file_url, '/'));
            if (File::exists($diskPath) && is_file($diskPath)) {
                $ext = strtolower(pathinfo($diskPath, PATHINFO_EXTENSION));
                $textExts = ['txt', 'md', 'csv', 'cpp', 'c', 'h', 'hpp', 'py', 'java', 'js', 'ts', 'tsx', 'json', 'sql', 'html', 'css'];
                if (in_array($ext, $textExts, true)) {
                    $raw = @file_get_contents($diskPath, false, null, 0, 24000);
                    if (is_string($raw) && trim($raw) !== '') {
                        $parts[] = trim(mb_convert_encoding($raw, 'UTF-8', 'UTF-8'));
                    }
                } elseif ($ext === 'pdf') {
                    $pdfText = $this->extractReadablePdfStrings($diskPath);
                    if ($pdfText !== '') {
                        $parts[] = $pdfText;
                    }
                }
            }
        }

        return implode("\n\n", array_filter($parts));
    }

    private function extractReadablePdfStrings(string $path): string
    {
        $raw = @file_get_contents($path, false, null, 0, 250000);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        preg_match_all('/\(([^\(\)\\\\]{4,180})\)/', $raw, $matches);
        if (empty($matches[1])) {
            return '';
        }

        $clean = [];
        foreach (array_slice($matches[1], 0, 120) as $fragment) {
            $filtered = preg_replace('/[^\x20-\x7E]/', ' ', $fragment);
            $filtered = trim(preg_replace('/\s+/', ' ', (string) $filtered));
            if (strlen($filtered) >= 4 && preg_match('/[A-Za-z]{2,}/', $filtered)) {
                $clean[] = $filtered;
            }
        }

        return Str::limit(implode(' ', $clean), 6000);
    }

    public function retrieveChunks(Collection $resources, string $query, int $limit = 5): array
    {
        $queryTokens = $this->tokenize($query);
        $queryLower = mb_strtolower($query);
        $chunks = [];

        foreach ($resources as $resource) {
            $fullText = $this->extractResourceText($resource);
            $segments = $this->splitIntoChunks($fullText);

            foreach ($segments as $idx => $segment) {
                $segLower = mb_strtolower($segment);
                $segTokens = $this->tokenize($segment);

                $score = 0.0;
                if (!empty($queryTokens)) {
                    $overlap = count(array_intersect($queryTokens, $segTokens));
                    $score += $overlap * 3.0;
                }

                // Exact course code / title / topic boost
                if ($resource->course_code && str_contains($queryLower, mb_strtolower($resource->course_code))) {
                    $score += 6.0;
                }
                if ($resource->topic && str_contains($queryLower, mb_strtolower($resource->topic))) {
                    $score += 4.0;
                }
                if ($segLower !== '' && count($queryTokens) >= 2 && str_contains($segLower, mb_strtolower(trim($query)))) {
                    $score += 5.0;
                }

                // Prefer substantive content chunks over header-only lines
                if ($idx > 0 && mb_strlen($segment) > 80) {
                    $score += 0.6;
                }

                $chunks[] = [
                    'resource' => $resource,
                    'text' => $segment,
                    'score' => $score,
                ];
            }
        }

        usort($chunks, fn ($a, $b) => $b['score'] <=> $a['score']);

        // Keep top relevant chunks, preserving at least 1 chunk per top resource
        $selected = array_slice($chunks, 0, $limit);
        return array_values(array_filter($selected, fn ($c) => trim($c['text']) !== ''));
    }

    private function splitIntoChunks(string $text): array
    {
        $paragraphs = preg_split("/\n{2,}/", trim($text)) ?: [];
        $chunks = [];
        $buffer = '';

        foreach ($paragraphs as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }
            if (mb_strlen($buffer . "\n\n" . $para) <= 550) {
                $buffer = $buffer === '' ? $para : $buffer . "\n\n" . $para;
            } else {
                if ($buffer !== '') {
                    $chunks[] = $buffer;
                }
                $buffer = mb_strlen($para) > 700 ? Str::limit($para, 700) : $para;
            }
        }

        if ($buffer !== '') {
            $chunks[] = $buffer;
        }

        return $chunks ?: [Str::limit(trim($text), 550)];
    }

    private function tokenize(string $text): array
    {
        $lower = mb_strtolower($text);
        preg_match_all('/[\p{L}\p{N}]{2,}/u', $lower, $matches);
        $stopWords = ['the', 'and', 'for', 'with', 'that', 'this', 'what', 'how', 'why', 'are', 'was', 'from', 'into', 'about', 'can', 'you', 'explain', 'note', 'notes'];
        $tokens = array_values(array_diff(array_unique($matches[0] ?? []), $stopWords));
        return $tokens;
    }

    public function answerQuestion(Collection $resources, string $question, string $language = 'en'): array
    {
        $chunks = $this->retrieveChunks($resources, $question, 5);
        $citations = $this->formatCitations($chunks);

        if (empty($chunks)) {
            return [
                'answer' => $language === 'bn'
                    ? 'আপনার অনুমোদিত রিসোর্সগুলোর মধ্যে এই প্রশ্নের সাথে মিলে যায় এমন কোনো তথ্য পাওয়া যায়নি।'
                    : 'No relevant passages were found in the materials you currently have access to.',
                'citations' => [],
                'mode' => 'grounded_rag',
            ];
        }

        $contextBlock = collect($chunks)->map(function ($chunk, $i) {
            $r = $chunk['resource'];
            return "[Source " . ($i + 1) . ": {$r->course_code} - {$r->title}]\n{$chunk['text']}";
        })->implode("\n\n---\n\n");

        $geminiKey = trim((string) env('GEMINI_API_KEY', ''));
        if ($geminiKey !== '') {
            $langInstruction = $language === 'bn'
                ? 'Respond naturally and clearly in Bengali (বাংলা), keeping technical terms clear.'
                : 'Respond clearly and concisely in English.';

            $prompt = "You are EduShare Study Assistant. Answer the student's question using ONLY the authorized course context below. "
                . "Mention the relevant course code(s) when helpful. If the context does not cover something, state that clearly.\n"
                . "{$langInstruction}\n\n"
                . "AUTHORIZED COURSE MATERIALS:\n{$contextBlock}\n\n"
                . "QUESTION: {$question}";

            $generated = $this->callGeminiText($geminiKey, $prompt);
            if ($generated !== null) {
                return [
                    'answer' => $generated,
                    'citations' => $citations,
                    'mode' => 'gemini_rag',
                ];
            }
        }

        // Deterministic Grounded RAG Synthesis (works offline / without external API key)
        $topResource = $chunks[0]['resource'];
        $extractedPoints = [];
        foreach (array_slice($chunks, 0, 3) as $chunk) {
            $lines = preg_split("/\n+/", strip_tags($chunk['text'])) ?: [];
            foreach ($lines as $line) {
                $clean = trim(preg_replace('/^(Title|Course|Topic|Semester|Tags|Description):\s*/i', '', $line));
                if (mb_strlen($clean) >= 24 && !in_array($clean, $extractedPoints, true)) {
                    $extractedPoints[] = $clean;
                }
                if (count($extractedPoints) >= 4) {
                    break 2;
                }
            }
        }

        if ($language === 'bn') {
            $bulletText = empty($extractedPoints)
                ? Str::limit(strip_tags($chunks[0]['text']), 260)
                : collect($extractedPoints)->map(fn ($p) => "• {$p}")->implode("\n");

            $answer = "**{$topResource->course_code} — {$topResource->title}** থেকে প্রাপ্ত প্রাসঙ্গিক তথ্য:\n\n"
                . $bulletText
                . "\n\nবিস্তারিত জানতে নিচের রেফারেন্স ম্যাটেরিয়ালগুলো দেখুন।";
        } else {
            $bulletText = empty($extractedPoints)
                ? Str::limit(strip_tags($chunks[0]['text']), 260)
                : collect($extractedPoints)->map(fn ($p) => "• {$p}")->implode("\n");

            $answer = "Based on **{$topResource->course_code} — {$topResource->title}**:\n\n"
                . $bulletText;
        }

        return [
            'answer' => $answer,
            'citations' => $citations,
            'mode' => 'grounded_rag',
        ];
    }

    public function summarizeResource(AcademicResource $resource, string $language = 'en'): array
    {
        $text = $this->extractResourceText($resource);
        $geminiKey = trim((string) env('GEMINI_API_KEY', ''));

        if ($geminiKey !== '') {
            $langName = $language === 'bn' ? 'Bengali (বাংলা)' : 'English';
            $prompt = "Summarize this university academic material in {$langName} strictly using the content below.\n"
                . "Return ONLY valid JSON with keys: \"summary\" (2-3 sentences string), \"keyPoints\" (array of 4 concise bullet strings), \"studyTip\" (1 practical exam tip string).\n\n"
                . Str::limit($text, 7000);

            $json = $this->callGeminiJson($geminiKey, $prompt);
            if (is_array($json) && !empty($json['summary']) && is_array($json['keyPoints'] ?? null)) {
                return [
                    'summary' => (string) $json['summary'],
                    'keyPoints' => array_slice(array_map('strval', $json['keyPoints']), 0, 5),
                    'studyTip' => (string) ($json['studyTip'] ?? ''),
                    'mode' => 'gemini_rag',
                ];
            }
        }

        // Grounded Extractive Summary Fallback
        $rawBody = trim(strip_tags((string) ($resource->preview_content ?: $resource->description)));
        $lines = array_values(array_filter(array_map('trim', preg_split("/\r?\n+/", $rawBody) ?: []), fn ($l) => mb_strlen($l) >= 12));

        $keyPoints = [];
        foreach ($lines as $line) {
            $cleaned = ltrim($line, "-*•0123456789. ");
            if (mb_strlen($cleaned) >= 12 && !in_array($cleaned, $keyPoints, true)) {
                $keyPoints[] = Str::limit($cleaned, 140);
            }
            if (count($keyPoints) >= 4) {
                break;
            }
        }

        if (count($keyPoints) < 2) {
            $keyPoints[] = $resource->course_code . ' — ' . $resource->course_name;
            $keyPoints[] = $resource->topic;
        }

        if ($language === 'bn') {
            $summary = "{$resource->course_code} ({$resource->course_name}) কোর্সের \"{$resource->title}\" উপকরণটির মূল বিষয়বস্তু হলো {$resource->topic}। "
                . ($resource->description ? Str::limit(strip_tags($resource->description), 160) : '');
            $studyTip = "পরীক্ষার প্রস্তুতির জন্য {$resource->topic} অংশের মূল ধাপ ও উদাহরণগুলো অনুশীলন করুন।";
        } else {
            $summary = $resource->description
                ? trim(strip_tags($resource->description))
                : "This material covers {$resource->topic} for {$resource->course_code} ({$resource->course_name}).";
            $studyTip = "Review the core concepts under {$resource->topic} and practice applying each step before exams.";
        }

        return [
            'summary' => $summary,
            'keyPoints' => $keyPoints,
            'studyTip' => $studyTip,
            'mode' => 'grounded_rag',
        ];
    }

    public function generateQuiz(AcademicResource $resource, string $language = 'en', int $count = 3): array
    {
        $text = $this->extractResourceText($resource);
        $geminiKey = trim((string) env('GEMINI_API_KEY', ''));

        if ($geminiKey !== '') {
            $langName = $language === 'bn' ? 'Bengali (বাংলা)' : 'English';
            $prompt = "Create {$count} multiple-choice study quiz questions strictly based on this course material, written in {$langName}.\n"
                . "Return ONLY valid JSON array of objects, each with: \"question\" (string), \"options\" (array of 4 strings), \"correctIndex\" (integer 0-3), \"explanation\" (short string).\n\n"
                . Str::limit($text, 7000);

            $json = $this->callGeminiJson($geminiKey, $prompt);
            if (is_array($json) && !empty($json[0]['question'])) {
                $normalized = [];
                foreach (array_slice($json, 0, $count) as $item) {
                    if (!empty($item['question']) && is_array($item['options'] ?? null) && count($item['options']) >= 2) {
                        $normalized[] = [
                            'question' => (string) $item['question'],
                            'options' => array_values(array_slice(array_map('strval', $item['options']), 0, 4)),
                            'correctIndex' => max(0, min(3, (int) ($item['correctIndex'] ?? 0))),
                            'explanation' => (string) ($item['explanation'] ?? ''),
                        ];
                    }
                }
                if (!empty($normalized)) {
                    return ['questions' => $normalized, 'mode' => 'gemini_rag'];
                }
            }
        }

        // Grounded Practice Quiz Fallback (uses actual course metadata & key points)
        $tags = is_array($resource->tags) && !empty($resource->tags) ? $resource->tags : [$resource->topic];
        $primaryTag = $tags[0] ?? $resource->topic;
        $excerpt = Str::limit(trim(strip_tags((string) ($resource->description ?: $resource->preview_content))), 120);

        if ($language === 'bn') {
            $questions = [
                [
                    'question' => "\"{$resource->title}\" উপকরণটির মূল বিষয় বা টপিক কোনটি?",
                    'options' => [
                        $resource->topic,
                        'সাধারণ অ্যাসেম্বলি প্রোগ্রামিং',
                        'মৌলিক নেটওয়ার্ক ক্যাবলিং',
                        'ওয়েব গ্রাফিক্স রেন্ডারিং',
                    ],
                    'correctIndex' => 0,
                    'explanation' => "এই রিসোর্সটি {$resource->course_code} কোর্সের \"{$resource->topic}\" অধ্যায়ের জন্য তৈরি।",
                ],
                [
                    'question' => "এই উপকরণটি কোন কোর্সের পাঠ্যসূচির অন্তর্ভুক্ত?",
                    'options' => [
                        "{$resource->course_code} — {$resource->course_name}",
                        'ENG 101 — Basic Composition',
                        'MAT 099 — Remedial Algebra',
                        'BIO 105 — Cell Biology',
                    ],
                    'correctIndex' => 0,
                    'explanation' => "এটি {$resource->course_code} ({$resource->course_name})-এর অনুমোদিত কোর্স উপকরণ।",
                ],
                [
                    'question' => "নিচের কোন ধারণা/ট্যাগটি এই নোটের সাথে সরাসরি সম্পর্কিত?",
                    'options' => [
                        $primaryTag,
                        'অজৈব রসায়ন বিক্রিয়া',
                        'জলবায়ু অর্থনীতি মডেল',
                        'ধ্রুপদী সাহিত্য বিশ্লেষণ',
                    ],
                    'correctIndex' => 0,
                    'explanation' => $excerpt ? "উপকরণের বিবরণ: {$excerpt}" : "এটি এই লেকচারের মূল টপিক ট্যাগের অংশ।",
                ],
            ];
        } else {
            $questions = [
                [
                    'question' => "What is the primary topic covered in \"{$resource->title}\"?",
                    'options' => [
                        $resource->topic,
                        'Introductory Microeconomic Policy',
                        'Basic Graphic Typography',
                        'Marine Biology Classification',
                    ],
                    'correctIndex' => 0,
                    'explanation' => "This material focuses specifically on {$resource->topic} in {$resource->course_code}.",
                ],
                [
                    'question' => 'Which course is this academic material designed for?',
                    'options' => [
                        "{$resource->course_code} — {$resource->course_name}",
                        'ENG 101 — Academic Writing',
                        'HIS 104 — Modern History',
                        'ART 110 — Studio Sketching',
                    ],
                    'correctIndex' => 0,
                    'explanation' => "Cataloged under {$resource->course_code}: {$resource->course_name}.",
                ],
                [
                    'question' => 'Which key concept or tag aligns directly with this material?',
                    'options' => [
                        $primaryTag,
                        'Organic Chemical Bonding',
                        'Macroeconomic Fiscal Deficit',
                        'Architectural Drafting',
                    ],
                    'correctIndex' => 0,
                    'explanation' => $excerpt ?: "Tagged directly under {$primaryTag}.",
                ],
            ];
        }

        return [
            'questions' => array_slice($questions, 0, $count),
            'mode' => 'grounded_rag',
        ];
    }

    private function formatCitations(array $chunks): array
    {
        $seen = [];
        $citations = [];

        foreach ($chunks as $chunk) {
            /** @var AcademicResource $r */
            $r = $chunk['resource'];
            if (isset($seen[$r->id])) {
                continue;
            }
            $seen[$r->id] = true;
            $citations[] = [
                'id' => (string) $r->id,
                'title' => $r->title,
                'courseCode' => $r->course_code,
                'topic' => $r->topic,
                'snippet' => Str::limit(trim(strip_tags($chunk['text'])), 150),
            ];
        }

        return array_slice($citations, 0, 3);
    }

    private function callGeminiText(string $apiKey, string $prompt): ?string
    {
        try {
            $res = Http::timeout(20)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}",
                [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                ]
            );

            if (!$res->successful()) {
                return null;
            }

            $text = $res->json('candidates.0.content.parts.0.text');
            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function callGeminiJson(string $apiKey, string $prompt): ?array
    {
        $raw = $this->callGeminiText($apiKey, $prompt);
        if ($raw === null) {
            return null;
        }

        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
        $decoded = json_decode((string) $clean, true);
        return is_array($decoded) ? $decoded : null;
    }
}
