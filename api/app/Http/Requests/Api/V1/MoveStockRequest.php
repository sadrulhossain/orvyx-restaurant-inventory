<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Adjustment;
use App\Models\IssueRequest;
use App\Models\Transfer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Move a transfer, issue request or adjustment to a new status; the permission depends on the status asked for. */
class MoveStockRequest extends FormRequest
{
    /** Statuses a person may ask for, by document. */
    private const ASKED = [
        'transfers' => ['sent', 'received', 'cancelled'],
        'issue_requests' => ['submitted', 'approved', 'rejected', 'cancelled', 'issued'],
        'adjustments' => ['approved', 'rejected'],
    ];

    public function authorize(): bool
    {
        $document = $this->document();

        return $this->user()?->can(self::permission($document, (string) $this->input('status'))) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::in(self::ASKED[$this->document()->getTable()])]];
    }

    public function document(): Model
    {
        /** @var Transfer|IssueRequest|Adjustment */
        return $this->route('transfer') ?? $this->route('issue_request') ?? $this->route('adjustment');
    }

    /** Deciding needs approve, issuing needs issue, receiving a transfer needs receive, the rest update. */
    public static function permission(Model $document, string $to): string
    {
        $table = $document->getTable();

        return $table.'.'.match (true) {
            in_array($to, ['approved', 'rejected'], true) => 'approve',
            $to === 'issued' => 'issue',
            $to === 'received' => 'receive',
            default => 'update',
        };
    }
}
