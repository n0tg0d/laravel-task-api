<?php

namespace App\Http\Controllers;

use Exception;
use Carbon\Carbon;
use App\Models\Task;
use Illuminate\Http\Request;
use App\Notifications\TaskOverdue;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $query = Task::where('user_id', Auth::id());

        if (request()->has('status')) {
            $query->where('status', request('status'));
        }

        if (request()->has('due_date')) {
            $query->whereDate('due_date', request('due_date'));
        }
        return response()->json($query->get());
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|unique:tasks,title',
                'description' => 'nullable|string',
                'due_date' => 'required|date',
            ]);

            if (!auth()->check()) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $task = Task::create([
                'title'       => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status'      => 'pending',
                'due_date'    => $validated['due_date'],
                'user_id'     => Auth::id(),
            ]);

            return response()->json($task, 201);
        } catch (Exception $e) {
            return response()->json(['error' => 'Failed to create task: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $task = Task::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|unique:tasks,title,' . $task->id,
            'description' => 'nullable|string',
            'status' => 'in:pending,in_progress,completed',
            'due_date' => 'sometimes|required|date',
        ]);

        $task->update($validated);

        return response()->json($task);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $task = Task::where('id', $id)->where('user_id', Auth::id())->firstOrFail();
        $task->delete();

        return response()->json(['message' => 'Task was deleted successfully']);
    }

    public function checkOverdueTasks()
    {
        $tasks = Task::where('user_id', auth()->id())
            ->where('status', '!=', 'completed')
            ->whereDate('due_date', '<', Carbon::today())
            ->get();

        foreach ($tasks as $task) {
            $task->user->notify(new TaskOverdue($task));
        }
        return response()->json([
            'message' => 'Overdue task notifications sent successfully'
        ]);
    }
}
