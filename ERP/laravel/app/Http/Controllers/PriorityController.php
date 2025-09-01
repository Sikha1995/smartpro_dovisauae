<?php

namespace App\Http\Controllers;

use App\Models\Priority;
use App\Permissions;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    public function index(){
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_MASTER), 403);
        $priority = Priority::all();
        return view('system.managePriority', [
        'priority' => $priority
        ]);
    }
    
    public function store(Request $request)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_MASTER), 403);
        $request->validate([
            'name' => 'required|string|max:255',
            'estimated_time' => 'nullable', // You can refine this based on format (e.g., minutes or HH:MM:SS)
            'color' => 'required|string|max:7', // Assuming hex code
        ]);

        $priority = new Priority();
        $priority->name = $request->name;
        $priority->estimated_time = $request->estimated_time;
        $priority->color = $request->color;
        $priority->created_by = auth()->id(); // Authenticated user ID
        $priority->updated_by = auth()->id(); // On create, same as created_by
        $priority->save();

        return redirect()->back()->with('success', 'Priority created successfully.');
    }
    
    public function update(Request $request, $id)
    {
        abort_unless(authUser()->hasPermission(Permissions::SA_MANAGE_PRIORITY_MASTER), 403);
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'estimated_time' => 'sometimes|required',
            'color' => 'sometimes|required|string|max:7',
        ]);

        $priority = Priority::findOrFail($id);

        if ($request->has('name')) {
            $priority->name = $request->name;
        }
        if ($request->has('estimated_time')) {
            $priority->estimated_time = $request->estimated_time;
        }
        if ($request->has('color')) {
            $priority->color = $request->color;
        }

        $priority->updated_by = auth()->id();
        $priority->save();

        return redirect()->back()->with('success', 'Priority updated successfully.');
    }
    
}
