<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GeneratedQuery;
use App\Models\Workspace;
use App\Services\AiSqlService;
use App\Services\AnalyticsSchemaService;
use App\Services\SqlSafetyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class QueryController extends Controller
{
    private function authorizeWorkspace(Request $request, Workspace $workspace): void
    {
        abort_unless($workspace->user_id === $request->user()->id, 404);
    }

    public function schema(Request $request, Workspace $workspace, AnalyticsSchemaService $schema)
    {
        $this->authorizeWorkspace($request, $workspace);
        return response()->json(['tables' => $schema->getSchema()]);
    }

    public function ask(Request $request, Workspace $workspace, AiSqlService $ai, AnalyticsSchemaService $schema)
    {
        $this->authorizeWorkspace($request, $workspace);
        $data = $request->validate(['question' => ['required', 'string', 'max:3000']]);

        $generated = $ai->generate($data['question'], $schema->getSchema());
        $query = $workspace->queries()->create([
            'user_id' => $request->user()->id,
            'question' => $data['question'],
            'sql_query' => $generated['sql'],
            'explanation' => $generated['explanation'],
            'status' => $generated['sql'] ? 'draft' : 'needs_schema',
        ]);

        return response()->json(['query' => $query]);
    }

    public function execute(Request $request, Workspace $workspace, GeneratedQuery $query, SqlSafetyService $safety)
    {
        $this->authorizeWorkspace($request, $workspace);
        abort_unless($query->workspace_id === $workspace->id && $query->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'sql' => ['sometimes', 'string', 'max:12000'],
        ]);
        $sql = $safety->validate($data['sql'] ?? $query->sql_query ?? '');

        $started = microtime(true);
        try {
            // The analytics connection must use a DB account with SELECT-only grants.
            $timeoutMs = ((int) config('analytics.timeout_seconds', 10) * 1000);
            try {
                DB::connection('analytics')->statement("SET SESSION MAX_EXECUTION_TIME = {$timeoutMs}");
            } catch (Throwable $e) {
                try {
                    DB::connection('analytics')->statement("SET SESSION max_statement_time = " . ((int) config('analytics.timeout_seconds', 10)));
                } catch (Throwable $e2) {
                    // Timeout hint not supported; continue with app-level safeguards.
                }
            }
            $rows = DB::connection('analytics')->select($sql);
            $duration = (int) round((microtime(true) - $started) * 1000);
            $rowsArray = array_map(fn ($row) => (array) $row, $rows);
            $preview = array_slice($rowsArray, 0, 100);

            $query->update(['sql_query' => $sql, 'status' => 'executed', 'result_preview' => $preview, 'error_message' => null]);
            $query->executions()->create([
                'duration_ms' => $duration, 'row_count' => count($rows), 'status' => 'success',
            ]);

            return response()->json([
                'query' => $query->fresh(),
                'columns' => isset($rows[0]) ? array_keys((array) $rows[0]) : [],
                'rows' => array_slice($rowsArray, 0, (int) config('analytics.max_rows', 500)),
                'meta' => ['duration_ms' => $duration, 'row_count' => count($rows)],
            ]);
        } catch (Throwable $e) {
            Log::warning('QueryPilot query execution failed', [
                'query_id' => $query->id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            $duration = (int) round((microtime(true) - $started) * 1000);
            $safeMessage = 'Query failed: ' . $e->getMessage();
            $query->update(['status' => 'failed', 'error_message' => $safeMessage]);
            $query->executions()->create([
                'duration_ms' => $duration, 'row_count' => 0, 'status' => 'failed', 'error_message' => $safeMessage,
            ]);
            return response()->json(['message' => $safeMessage], 422);
        }
    }

    public function history(Request $request, Workspace $workspace)
    {
        $this->authorizeWorkspace($request, $workspace);
        return $workspace->queries()->where('user_id', $request->user()->id)->latest()->paginate(20);
    }
}
