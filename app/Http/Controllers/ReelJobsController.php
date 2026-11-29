<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Http\Request;

/**
 * نفس رابط الموقع القديم /wp-json/wazafna/v1/reel-jobs وبنفس الحقول،
 * عشان ريبو wazafna-reels يفضل شغال من غير تعديل.
 */
class ReelJobsController extends Controller
{
    public function __invoke(Request $request)
    {
        $days = max(1, min(60, (int) $request->query('days', 4)));

        $jobs = JobListing::open()->with(['company', 'location', 'country', 'category'])
            ->where('published_at', '>=', now()->subDays($days))
            ->latest('published_at')->take(100)->get()
            ->map(fn (JobListing $j) => [
                // نفس الرقم القديم عشان state.json في الريبو مايكررش وظايف اتعملت قبل كده
                'id' => (string) ($j->wp_id ?? $j->id),
                'full_title' => $j->title,
                'company' => $j->company?->name ?? '',
                'logo' => $j->company?->logo ?: asset('images/logo.png'),
                'city' => $j->location?->name ?? '',
                'country' => $j->country?->name ?? '',
                'types' => [$j->typeLabel()],
                'cats' => $j->category ? [$j->category->name] : [],
                'salary' => $j->salaryLabel() ?? '',
                'reqs' => array_values($j->requirements ?? []),
                'tasks' => array_values($j->tasks ?? []),
                'perks' => array_values($j->perks ?? []),
                'deadline' => $j->expires_at?->toDateString() ?? '',
                'link' => $j->url(),
                'date' => $j->published_at?->copy()->utc()->toIso8601String(),
            ]);

        return response()->json($jobs, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
