<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Support\UsageVariance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsageVarianceController extends Controller
{
    /**
     * Usage variance for an outlet
     *
     * `data` is one row per item: opening, receipts, closing, actual usage, expected usage from sales, the gap, wastage and the part of the gap
     * wastage does not explain. `flagged` is set when that part exceeds the `usage_variance_percent` setting. Without `from` and
     * `to` the period runs between the outlet's last two approved stocktakes; without `outlet_id` the first outlet you can reach.
     * `outlet_id`, `from`, `to` and `threshold_percent` come beside it. Positive gaps mean more was used than sales explain.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $input = $request->validate([
            'outlet_id' => ['sometimes', 'integer', Rule::exists('outlets', 'id')],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $user = $request->user();
        $outletId = (int) ($input['outlet_id'] ?? Outlet::query()->when(! $user->hasAllOutlets(), fn ($q) => $q->whereIn('id', $user->outlets()->select('outlets.id')))->orderBy('id')->value('id'));
        abort_unless($outletId > 0 && $user->canAccessOutlet($outletId), 403, 'You cannot see this outlet.');

        $period = isset($input['from'], $input['to']) ? ['from' => $input['from'], 'to' => $input['to']] : UsageVariance::period($outletId);

        if ($period === null) {
            return response()->json(['data' => [], 'outlet_id' => $outletId, 'from' => null, 'to' => null, 'threshold_percent' => null, 'message' => 'No stocktake has been approved for this outlet yet.']);
        }

        $report = UsageVariance::report($outletId, $period['from'], $period['to']);

        return response()->json(['data' => $report['rows']] + array_diff_key($report, ['rows' => 1]));
    }
}
