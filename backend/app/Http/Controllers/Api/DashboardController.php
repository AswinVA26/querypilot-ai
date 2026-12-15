<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dashboard;
use App\Models\Workspace;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function authorizeWorkspace(Request $request, Workspace $workspace): void
    {
        abort_unless($workspace->user_id === $request->user()->id, 404);
    }

    public function index(Request $request, Workspace $workspace)
    {
        $this->authorizeWorkspace($request, $workspace);
        return $workspace->dashboards()->with('widgets')->latest()->get();
    }

    public function store(Request $request, Workspace $workspace)
    {
        $this->authorizeWorkspace($request, $workspace);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        return response()->json($workspace->dashboards()->create($data), 201);
    }

    public function addWidget(Request $request, Workspace $workspace, Dashboard $dashboard)
    {
        $this->authorizeWorkspace($request, $workspace);
        abort_unless($dashboard->workspace_id === $workspace->id, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'chart_type' => ['required', 'in:table,bar,line,pie'],
            'config' => ['required', 'array'],
        ]);
        return response()->json($dashboard->widgets()->create($data), 201);
    }
}
