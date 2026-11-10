<?php

namespace App\Http\Middleware;

use App\Models\Finance\HistoryAction;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\JvApprovalRequest;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class AuditJvActions
{
    private const ACTIONS = [
        'saveJvData' => 'SAVE',
        'updateJvData' => 'EDIT',
        'saveJvDvBodyDetail' => 'SAVE DETAILS',
        'saveJvDvAr' => 'SAVE GPC',
        'postJV' => 'POST',
        'unpostJV' => 'UNPOST',
        'cancelJV' => 'CANCEL',
        'deleteJV' => 'DELETE',
        'store' => 'REQUEST APPROVAL',
        'approve' => 'APPROVE',
        'disapprove' => 'DISAPPROVE',
        'saveDefaultSignatories' => 'SAVE SIGNATORIES',
    ];

    public function handle(Request $request, Closure $next)
    {
        $method = $request->route()->getActionMethod();
        if (!isset(self::ACTIONS[$method])) {
            return $next($request);
        }
        [$actor, $reported] = $this->getUser($request);
        if ($actor === null && $reported === null) {
            return response()->json(['success' => false, 'message' => 'Your employee ID is missing. Please sign in again before continuing.'], 401);
        }
        $branch = (string) ($request->route('brcode') ?? $request->input('brcode', ''));
        $number = (string) ($request->route('jvnumber') ?? $request->input('jvnumber', ''));
        if (in_array($method, ['approve', 'disapprove'], true)) {
            $approval = JvApprovalRequest::find($request->route('id'));
            $branch = $approval?->brcode ?? $branch;
            $number = $approval?->jvnumber ?? $number;
        }
        if ($branch !== '' && !ctype_digit($branch)) {
            $branch = LBBranch::where('BrLoc', $branch)->value('BrCode') ?? $branch;
        }
        $branch = trim($branch);
        $number = trim($number);
        $db = DB::connection('tfinance');
        $level = $db->transactionLevel();
        $request->attributes->set('jv_audit_managed', true);
        $db->beginTransaction();
        try {
            if ($number !== '') {
                $db->table('tJvDvHead')->where('brcode', $branch)->where('jvnumber', $number)->lockForUpdate()->first();
            }
            $before = $this->getData($branch, $number);
            $response = $next($request);
            $payload = $response instanceof \Illuminate\Http\JsonResponse ? $response->getData(true) : [];
            $success = $response->getStatusCode() < 400 && ($payload['success'] ?? true) !== false;
            if (!$success) {
                $db->rollBack($level);
                return $response;
            }
            $after = $this->getData($branch, $number);
            $this->saveHistory($request, $branch, $number, self::ACTIONS[$method], $before, $after, $request->input('reason', $request->input('remarks')));
            $db->commit();
            return $response;
        } catch (Throwable $exception) {
            if ($db->transactionLevel() > $level) {
                $db->rollBack($level);
            }
            // A failed audit write must not allow the business transaction to commit.
            throw $exception;
        }
    }

    private function getData(string $branch, string $number): array
    {
        if ($branch === '') {
            return [];
        }
        if ($number === '') {
            return ['tJvDefaultSign' => DB::connection('tfinance')->table('tJvDefaultSign')->where('brcode', $branch)->get()->toArray()];
        }
        $snapshot = [];
        foreach (['tJvDvHead', 'tJvDvBody', 'tJvDvBodyDetail', 'tJvDvDetail', 'tJvDvAr', 'tJvDvsharing', 'trea_tbl_jv_approval_requests'] as $table) {
            $snapshot[$table] = DB::connection('tfinance')->table($table)->where('brcode', $branch)
                ->where($table === 'tJvDvsharing' ? 'jvno' : 'jvnumber', $number)->get()->toArray();
        }
        return $snapshot;
    }

    private function saveHistory(Request $request, string $branch, string $number, string $action, array $before, array $after, ?string $reason): void
    {
        [$actor, $reported] = $this->getUser($request);
        $head = $after['tJvDvHead'][0] ?? $before['tJvDvHead'][0] ?? null;
        $changes = $this->getChanges($before, $after);
        $lines = [];
        $value = fn($item) => $item === null ? '(none)' : ($item === '' ? '(blank)' : (string) $item);
        foreach ($changes as $change) {
            $record = array_diff_key($change['record'], array_flip(['brcode', 'jvnumber', 'jvno']));
            $label = $change['table'] . ($record ? ' | ' . implode(' / ', $record) : '');
            $fields = $change['fields'] ?? $this->changedFields($change['before'] ?? [], $change['after'] ?? []);
            foreach ($fields as $field => $values) {
                if (in_array($field, ['brcode', 'jvnumber', 'jvno'], true)) {
                    continue;
                }
                $lines[] = $label . ' | ' . $field . ': Before: ' . $value($values['before']) . ' | After: ' . $value($values['after']);
            }
        }
        HistoryAction::create([
            'brcode' => $branch,
            'program_name' => 'Journal Voucher',
            'transaction_number' => $number,
            'transaction_date' => now(),
            'action_type' => $action,
            'particulars' => Str::limit($head?->particulars ?? $action, 250, ''),
            'empid' => Str::limit((string) ($actor ?? $reported), 250, ''),
            'reason' => Str::limit((string) ($reason ?? 'Completed'), 250, ''),
            'audit_data' => $lines ? implode("\n", $lines) : 'No changes.',
        ]);
    }

    private function getUser(Request $request): array
    {
        $first = function (array $values): ?string {
            foreach ($values as $value) {
                if (is_scalar($value) && trim((string) $value) !== '') {
                    return trim((string) $value);
                }
            }
            return null;
        };

        $user = $request;

        return [
            $first([$user?->EmpId ?? null, $user?->EmpID ?? null, $user?->empid ?? null]),
            // Use the browser-session employee only when no server-authenticated employee is available.
            $first([$request->input('empid'), $request->input('EmpId'), $request->input('requested_by')]),
        ];
    }

    public function getChanges(array $before, array $after): array
    {
        $changes = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $table) {
            $old = $this->groupRows($before[$table] ?? []);
            $new = $this->groupRows($after[$table] ?? []);
            foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) {
                $left = $old[$key] ?? [];
                $right = $new[$key] ?? [];
                // Match unchanged rows first, including duplicate accounts and regenerated IDs.
                foreach ($left as $i => $row) {
                    foreach ($right as $j => $candidate) {
                        if ($this->changedFields($row, $candidate) === []) {
                            unset($left[$i], $right[$j]);
                            break;
                        }
                    }
                }
                if (count($left) === 1 && count($right) === 1) {
                    $row = reset($left);
                    $changes[] = [
                        'table' => $table,
                        'action' => 'changed',
                        'record' => $this->rowKey($row),
                        'fields' => $this->changedFields($row, reset($right))
                    ];
                } else {
                    // Do not invent a pairing when several detail rows have the same identity.
                    foreach ($left as $row) {
                        $changes[] = ['table' => $table, 'action' => 'removed', 'record' => $this->rowKey($row), 'before' => $row, 'after' => null];
                    }
                    foreach ($right as $row) {
                        $changes[] = ['table' => $table, 'action' => 'added', 'record' => $this->rowKey($row), 'before' => null, 'after' => $row];
                    }
                }
            }
        }
        return $changes;
    }

    private function groupRows(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $row = array_filter((array) $row, fn($key) => !in_array(strtolower($key), ['uid', 'uniqueid', 'id', 'encoded', 'edited', 'created_at', 'updated_at'], true), ARRAY_FILTER_USE_KEY);
            $groups[json_encode($this->rowKey($row), JSON_INVALID_UTF8_SUBSTITUTE)][] = $row;
        }
        return $groups;
    }

    private function rowKey(array $row): array
    {
        $identity = [];
        foreach (['brcode', 'jvnumber', 'jvno', 'acctcode', 'contractnumber', 'contractyear', 'areaid', 'plantype', 'taxpayer', 'tin', 'atc_code', 'source'] as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                $identity[$key] = trim((string) $row[$key]);
            }
        }
        return $identity;
    }

    private function changedFields(array $before, array $after): array
    {
        $fields = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            $equal = $old === $new;
            if (in_array($field, ['debit', 'credit', 'gross', 'dvamount'], true) && is_numeric($old) && is_numeric($new)) {
                $equal = round((float) $old, 2) === round((float) $new, 2);
            } elseif (is_scalar($old) && is_scalar($new)) {
                $equal = rtrim((string) $old) === rtrim((string) $new);
            }
            if (!$equal) {
                $fields[$field] = ['before' => $old, 'after' => $new];
            }
        }
        return $fields;
    }
}
