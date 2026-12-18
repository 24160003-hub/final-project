<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAssistantController extends Controller
{
    public function chat(Request $request)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'vehicle_model' => ['nullable', 'string', 'max:160'],
            'messages' => ['sometimes', 'array', 'max:20'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:4000'],
        ]);

        $configuredKey = config('services.groq.key');
        $apiKey = is_string($configuredKey)
            ? trim($configuredKey, " \t\n\r\0\x0B\"'")
            : '';
        if ($apiKey === '') {
            return response()->json([
                'message' => 'المساعد الذكي غير مهيأ حالياً. أضف مفتاح Groq إلى إعدادات الخادم.',
            ], 503);
        }

        $vehicle = trim($data['vehicle_model'] ?? '');
        $systemPrompt = 'أنت مساعد EV Yemen باللغة العربية. ساعد سائقي السيارات الكهربائية في اليمن بشأن شحن السيارات، محطات الشحن، وورش الصيانة. اشرح توافق الموصلات CCS2 وType 2 وGB/T بوضوح، وراعِ طراز السيارة الذي يذكره المستخدم.'
            .' طراز المستخدم الحالي: '.($vehicle !== '' ? $vehicle : 'غير محدد').'. '
            .'لا تخترع أسماء محطات أو عناوين أو توفر شواحن أو مسافات. إذا سأل المستخدم عن أقرب محطة ولم تُمرر بيانات محطات أو موقع، وضح أنك تحتاج موقعه أو بيانات المحطات، واقترح فتح خريطة التطبيق. اجعل الإجابة عملية ومختصرة وآمنة.';

        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($data['messages'] ?? [] as $message) {
            $messages[] = [
                'role' => $message['role'],
                'content' => $message['content'],
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $data['message']];

        $model = config('services.groq.model', 'llama-3.1-8b-instant');
        if (! is_string($model) || trim($model) === '') {
            $model = 'llama-3.1-8b-instant';
        }
        $baseUrl = config('services.groq.base_url', 'https://api.groq.com/openai/v1');
        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            $baseUrl = 'https://api.groq.com/openai/v1';
        }
        $endpoint = rtrim(trim($baseUrl), '/') . '/chat/completions';

        $modelsEndpoint = rtrim(trim($baseUrl), '/') . '/models';
        $discoveredModels = [];
        try {
            $modelsResponse = Http::withoutVerifying()
                ->withToken($apiKey)
                ->acceptJson()
                ->timeout(8)
                ->get($modelsEndpoint);

            if ($modelsResponse->successful()) {
                $discoveredModels = collect($modelsResponse->json('data', []))
                    ->pluck('id')
                    ->filter(fn ($id) => is_string($id) && trim($id) !== '')
                    ->reject(fn ($id) => preg_match('/(whisper|tts|orpheus|audio|speech|embedding|guard|moderation|transcrib)/i', $id))
                    ->take(20)
                    ->values()
                    ->all();
            }
        } catch (ConnectionException $exception) {
            Log::notice('Groq model discovery failed; using configured fallback models', [
                'message' => $exception->getMessage(),
            ]);
        }

        $candidates = array_values(array_unique(array_merge(
            [trim($model)],
            ['llama-3.1-8b-instant', 'llama3-70b-8192', 'mixtral-8x7b-32768', 'gemma2-9b-it'],
            $discoveredModels
        )));
        $response = null;
        $selectedModel = null;

        foreach ($candidates as $candidate) {
            try {
                $candidateResponse = Http::withoutVerifying()
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->timeout(25)
                    ->post($endpoint, [
                        'model' => $candidate,
                        'messages' => $messages,
                        'temperature' => 0.4,
                        // Stay below the current Groq on-demand output-token
                        // allowance so a valid key does not fail with 429.
                        'max_tokens' => 800,
                    ]);
            } catch (ConnectionException $exception) {
                Log::warning('Groq chat completion connection failed', [
                    'model' => $candidate,
                    'message' => $exception->getMessage(),
                ]);
                return response()->json([
                    'message' => 'تعذر الاتصال بالمساعد الآن. تحقق من الإنترنت وحاول مجدداً.',
                ], 503);
            }

            if ($candidateResponse->successful()) {
                $response = $candidateResponse;
                $selectedModel = $candidate;
                break;
            }

            $errorCode = $candidateResponse->json('error.code');
            $modelUnavailable = in_array($errorCode, [
                'model_not_found',
                'model_decommissioned',
                'model_terms_required',
            ], true) || ($candidateResponse->status() === 404 && $errorCode === null);

            Log::warning('Groq chat completion request failed', [
                'model' => $candidate,
                'status' => $candidateResponse->status(),
                'body' => $candidateResponse->body(),
            ]);

            if (! $modelUnavailable) {
                return response()->json([
                    'message' => 'المساعد غير متاح مؤقتاً. حاول بعد قليل.',
                ], 503);
            }
        }

        if ($response === null) {
            Log::warning('Groq chat completion request failed', [
                'models_attempted' => $candidates,
            ]);
            return response()->json([
                'message' => 'المساعد غير متاح مؤقتاً. حاول بعد قليل.',
            ], 503);
        }

        $reply = $response->json('choices.0.message.content');
        if (! is_string($reply) || trim($reply) === '') {
            return response()->json([
                'message' => 'لم تصل إجابة من المساعد. أعد المحاولة.',
            ], 503);
        }

        Log::info('Groq chat completion succeeded', ['model' => $selectedModel]);

        return response()->json(['reply' => trim($reply)]);
    }
}
