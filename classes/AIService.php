<?php
namespace Classes;

use Classes\Database;
use PDO;

class AIService {
    /**
     * Generate a unique Facebook post across three sizes (Short, Medium, Long) with emojis and hashtags
     */
    public static function generate(array $params): array {
        $provider = App::getSetting('ai_provider', 'mock');
        $style = $params['style'] ?? 'Professional';
        $language = $params['language'] ?? 'en';
        $title = $params['title'] ?? '';
        $description = $params['description'] ?? '';
        $content = $params['content'] ?? '';

        // Retrieve prompt template configurations
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM prompt_templates WHERE style = ? LIMIT 1");
        $stmt->execute([$style]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$template) {
            $template = [
                'system_prompt' => 'Write a natural and engaging Facebook post about the shared article.',
                'default_cta' => 'Read more at:',
                'default_hashtags' => '#Awesome #Marketing',
                'emoji_style' => 'rich'
            ];
        }

        $systemPrompt = $template['system_prompt'];
        $cta = $template['default_cta'];
        $defaultHashtags = $template['default_hashtags'];
        $emojiStyle = $template['emoji_style'];

        // Build User Prompt
        $userPrompt = "Article Title: {$title}\n";
        $userPrompt .= "Article Description: {$description}\n";
        $userPrompt .= "Article Body Extract: " . substr($content, 0, 1500) . "\n\n";
        $userPrompt .= "Instructions:\n";
        $userPrompt .= "1. Write in: " . ($language === 'bn' ? 'Bangla' : 'English') . " language.\n";
        $userPrompt .= "2. Emoji preference: " . $emojiStyle . ".\n";
        $userPrompt .= "3. Format the response as a valid JSON object containing exactly these three keys:\n";
        $userPrompt .= "   - \"short_version\": A concise 1-2 sentence snappy post.\n";
        $userPrompt .= "   - \"medium_version\": A well-spaced 3-5 sentence informative post.\n";
        $userPrompt .= "   - \"long_version\": A comprehensive, value-packed post with bullet points if applicable.\n";
        $userPrompt .= "   - \"hashtags\": A relevant collection of hashtags including '{$defaultHashtags}'.\n";
        $userPrompt .= "   - \"cta\": A compelling CTA sentence leading with '{$cta}'.\n";
        $userPrompt .= "Ensure the output is ONLY the raw JSON string, starting with '{' and ending with '}' with no markdown blocks.";

        // Track and increment API usage count
        $calls = (int)App::getSetting('total_api_calls', '0');
        App::updateSetting('total_api_calls', (string)($calls + 1));

        if ($provider === 'mock' || empty(self::getProviderApiKey($provider))) {
            return self::generateMockResponse($title, $description, $language, $style, $cta, $defaultHashtags);
        }

        try {
            return self::callRealApi($provider, $systemPrompt, $userPrompt);
        } catch (\Exception $e) {
            // Log & Fallback gracefully to high-quality mockup post structure
            return self::generateMockResponse($title, $description, $language, $style, $cta, $defaultHashtags . " #FallbackMode");
        }
    }

    private static function getProviderApiKey(string $provider): string {
        return match ($provider) {
            'openai' => App::getSetting('openai_api_key', ''),
            'gemini' => App::getSetting('gemini_api_key', ''),
            'openrouter' => App::getSetting('openrouter_api_key', ''),
            default => ''
        };
    }

    private static function callRealApi(string $provider, string $systemPrompt, string $userPrompt): array {
        if ($provider === 'openai') {
            $apiKey = App::getSetting('openai_api_key', '');
            $model = App::getSetting('openai_model', 'gpt-4o-mini');

            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => 0.7,
                'response_format' => ['type' => 'json_object']
            ];

            $ch = curl_init('https://api.openai.com/v1/chat/completions');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            $res = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($res, true);
            $content = $data['choices'][0]['message']['content'] ?? '';
            $parsed = json_decode($content, true);
            if ($parsed && isset($parsed['short_version'])) {
                return $parsed;
            }
        } elseif ($provider === 'gemini') {
            $apiKey = App::getSetting('gemini_api_key', '');
            $model = App::getSetting('gemini_model', 'gemini-1.5-flash');

            $payload = [
                'contents' => [
                    ['parts' => [
                        ['text' => "System guidelines: " . $systemPrompt . "\n\nUser request: " . $userPrompt]
                    ]]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json'
                ]
            ];

            $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $apiKey);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            $res = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($res, true);
            $content = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode($content, true);
            if ($parsed && isset($parsed['short_version'])) {
                return $parsed;
            }
        } elseif ($provider === 'openrouter') {
            $apiKey = App::getSetting('openrouter_api_key', '');
            $model = App::getSetting('openrouter_model', 'meta-llama/llama-3-8b-instruct:free');

            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => 0.7
            ];

            $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'HTTP-Referer: http://localhost:8000',
                'X-Title: AI Facebook Post Generator'
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            $res = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($res, true);
            $content = $data['choices'][0]['message']['content'] ?? '';

            // OpenRouter might return markdown block formats, parse them out
            if (preg_match('/\{.*\}/s', $content, $matches)) {
                $content = $matches[0];
            }
            $parsed = json_decode($content, true);
            if ($parsed && isset($parsed['short_version'])) {
                return $parsed;
            }
        }

        throw new \Exception("Failed to fetch structured response from AI provider API.");
    }

    private static function generateMockResponse(string $title, string $description, string $language, string $style, string $cta, string $defaultHashtags): array {
        if ($language === 'bn') {
            return [
                'short_version' => "🔥 অসাধারণ খবর! আমাদের সর্বশেষ নিবন্ধটি দেখুন: \"{$title}\"। " . ($description ? mb_substr($description, 0, 100) . "..." : "আজই বিস্তারিত জানুন।"),
                'medium_version' => "📌 \"{$title}\" শিরোনামের চমৎকার এই বিষয়টি সম্পর্কে আপনার কি ধারণা আছে?\n\nআমরা এই নিবন্ধটিতে মূল বিষয়বস্তু ও বাস্তবমুখী বিশ্লেষণ খুব চমৎকারভাবে ফুটিয়ে তুলেছি। যা আপনার মার্কেটিং ও সমসাময়িক জ্ঞানের গভীরতা বাড়াতে সাহায্য করবে। 🚀",
                'long_version' => "💡 \"{$title}\" সম্পর্কে সম্পূর্ণ প্রতিবেদন!\n\n১. নিবন্ধের মূল সারসংক্ষেপ এবং সঠিক তথ্য পর্যালোচনা।\n২. আমরা তুলে ধরেছি কেন এই বিষয়টি আধুনিক যুগের অন্যতম সম্ভাবনাময় বিষয়।\n৩. কিভাবে আপনি এই সমাধানগুলি নিজের ব্যবসায়িক অথবা ব্যক্তিগত কার্যক্রমে প্রয়োগ করবেন।\n\nসম্পূর্ণভাবে বিজ্ঞাপনমুক্ত ও সহজ ভাষায় লেখা এই কন্টেন্টটি আপনাকে নতুন একটি দৃষ্টিকোণ দিবে। আজই সম্পূর্ণ রিভিউটি পড়ে দেখুন! 📈",
                'hashtags' => "{$defaultHashtags} #বাংলাপোস্ট #AIপোস্ট #সোশ্যালমিডিয়া #FacebookMarketing",
                'cta' => "🔗 {$cta}"
            ];
        } else {
            return [
                'short_version' => "🔥 Must Read: \"{$title}\"! " . ($description ? substr($description, 0, 110) . "..." : "Explore the full article and boost your insights today!"),
                'medium_version' => "📌 Curated Insights: \"{$title}\"\n\nWe unpacked the ultimate takeaways from this comprehensive guide. Here's exactly why you need to pay attention, adapt quickly, and level up your strategy today! 🚀",
                'long_version' => "💡 Detailed Analysis: \"{$title}\"\n\nHere are the top 3 actionable points covered in the piece:\n1️⃣ The fundamental concepts and background dynamics.\n2️⃣ Strategic actionable items you can implement immediately.\n3️⃣ Long-term forecasts and growth frameworks.\n\nAvoid the clutter of advertisements and read the highly refined, natural narrative of this topic! 📈",
                'hashtags' => "{$defaultHashtags} #ArticleInsights #MustRead #ViralTips #ContentMarketing",
                'cta' => "🔗 {$cta}"
            ];
        }
    }
}
