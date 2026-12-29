<?php

namespace App\Http\Controllers\Assistant;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\Assistant\AssistantAccessService;
use App\Services\Assistant\AssistantPlanner;
use App\Services\Assistant\AssistantReadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AiAssistantController extends Controller
{
    public function index(
        Request $request,
        AssistantReadService $reader,
        AssistantAccessService $access
    ): View
    {
        return view('assistant.index', [
            'suggestions' => $reader->suggestions($request->user()),
            'configured' => AssistantPlanner::hasModel(),
            'assistantAvailable' => $access->canUse($request->user()),
            'allowedTopics' => $access->allowedIntents($request->user()),
            'topicDefinitions' => $access->topics(),
            'showSuggestions' => $access->showSuggestions(),
            'allowActionSuggestions' => $access->allowActionSuggestions($request->user()),
            'businessName' => SystemSetting::get('system_name') ?: config('app.name'),
        ]);
    }

    /** The ready questions of this user, asked for when the floating window opens. */
    public function start(Request $request, AssistantReadService $reader, AssistantAccessService $access): JsonResponse
    {
        abort_unless($access->canUse($request->user()), 403, 'لا توجد صلاحيات مفعّلة للمساعد على حسابك.');

        return response()->json(['suggestions' => $access->showSuggestions() ? $reader->suggestions($request->user()) : []]);
    }

    public function ask(
        Request $request,
        AssistantPlanner $planner,
        AssistantReadService $reader,
        AssistantAccessService $access
    ): JsonResponse {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        abort_unless(
            $access->canUse($request->user()),
            403,
            'لا توجد صلاحيات مفعّلة للمساعد على حسابك.'
        );

        try {
            // No ERP data leaves this server: only the user's question reaches the model, and
            // the everyday questions are read here without it.
            $previousContext = $request->session()->get('erp_assistant_context');
            $plan = $planner->plan(
                trim($data['question']),
                $previousContext,
                $access->allowedIntents($request->user())
            );

            // Keep a month selected by a previous payroll question when the
            // follow-up says only "اعرض التفاصيل" or "افتحها".
            if (($plan['intent'] ?? null) === 'payroll' && is_array($previousContext)) {
                $plan['payroll_month'] ??= $previousContext['payroll_month'] ?? null;
                $plan['payroll_year'] ??= $previousContext['payroll_year'] ?? null;
            }
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'تعذر الاتصال بخدمة الذكاء الآن. حاول لاحقًا.',
            ], 503);
        }

        $answer = $reader->answer($request->user(), $plan + ['question' => trim($data['question'])]);
        if ($plan['intent'] !== 'unknown') {
            $request->session()->put('erp_assistant_context', [
                'question' => trim($data['question']),
                'intent' => $plan['intent'],
                'period' => $plan['period'],
                'focus' => $plan['focus'],
                'subject' => $plan['subject'] ?? null,
                'payroll_month' => $plan['payroll_month'] ?? null,
                'payroll_year' => $plan['payroll_year'] ?? null,
            ]);
        }

        return response()->json($answer);
    }
}
