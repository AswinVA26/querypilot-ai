<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->workspaces()->latest()->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $workspace = $request->user()->workspaces()->create($data);
        return response()->json($workspace, 201);
    }

    public function show(Request $request, Workspace $workspace)
    {
        abort_unless($workspace->user_id === $request->user()->id, 404);
        return $workspace;
    }
}
