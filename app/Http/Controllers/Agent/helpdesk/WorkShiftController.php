<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Project\WorkShift;
use App\User;
use DateTimeZone;
use Illuminate\Http\Request;

class WorkShiftController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
    }

    public function index(Request $request)
    {
        $shifts = WorkShift::withCount('users')->orderBy('country')->orderBy('name')->get();
        $users = User::with('workShift')
            ->whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();
        $timezones = DateTimeZone::listIdentifiers();
        $editingShift = $request->filled('edit')
            ? WorkShift::find((int) $request->get('edit'))
            : null;

        return view('themes.default1.agent.helpdesk.projects.shifts', compact('shifts', 'users', 'timezones', 'editingShift'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'country'      => 'required|string|max:100',
            'timezone'     => 'required|timezone',
            'start_time'   => 'required|string|max:10',
            'end_time'     => 'required|string|max:10',
            'working_days' => 'required|array|min:1',
            'working_days.*' => 'integer|min:1|max:7',
        ]);

        $days = collect($data['working_days'])
            ->map(fn ($d) => (int) $d)
            ->unique()
            ->sort()
            ->implode(',');

        WorkShift::create([
            'name'         => $data['name'],
            'country'      => $data['country'],
            'timezone'     => $data['timezone'],
            'start_time'   => $data['start_time'],
            'end_time'     => $data['end_time'],
            'working_days' => $days,
        ]);

        return redirect()->route('projects.shifts.index')
            ->with('success', 'Work shift created successfully.');
    }

    public function update(Request $request, int $id)
    {
        $shift = WorkShift::findOrFail($id);
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'country'        => 'required|string|max:100',
            'timezone'       => 'required|timezone',
            'start_time'     => 'required|string|max:10',
            'end_time'       => 'required|string|max:10',
            'working_days'   => 'required|array|min:1',
            'working_days.*' => 'integer|min:1|max:7',
        ]);

        $days = collect($data['working_days'])
            ->map(fn ($d) => (int) $d)
            ->unique()
            ->sort()
            ->implode(',');

        $shift->update([
            'name'         => $data['name'],
            'country'      => $data['country'],
            'timezone'     => $data['timezone'],
            'start_time'   => $data['start_time'],
            'end_time'     => $data['end_time'],
            'working_days' => $days,
        ]);

        return redirect()->route('projects.shifts.index')
            ->with('success', 'Work shift updated successfully.');
    }

    public function assignUser(Request $request)
    {
        $data = $request->validate([
            'user_id'       => 'required|exists:users,id',
            'work_shift_id' => 'nullable|exists:work_shifts,id',
        ]);

        $user = User::findOrFail($data['user_id']);
        $user->work_shift_id = $data['work_shift_id'] ?: null;
        $user->save();

        return redirect()->route('projects.shifts.index')
            ->with('success', 'User work shift updated.');
    }

    public function destroy(int $id)
    {
        $shift = WorkShift::findOrFail($id);
        $shift->delete();

        return redirect()->route('projects.shifts.index')
            ->with('success', 'Work shift deleted.');
    }
}
