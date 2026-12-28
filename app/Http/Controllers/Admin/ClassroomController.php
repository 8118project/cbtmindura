<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(): View
    {
        $classrooms = Classroom::withCount('students')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('admin.classrooms.index', compact('classrooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:classrooms,name'],
            'grade_level' => ['required', 'integer', 'min:1', 'max:6'],
            'academic_year' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Classroom::create([
            'name' => $data['name'],
            'grade_level' => $data['grade_level'],
            'academic_year' => $data['academic_year'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:classrooms,name,'.$classroom->id],
            'grade_level' => ['required', 'integer', 'min:1', 'max:6'],
            'academic_year' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $classroom->update([
            'name' => $data['name'],
            'grade_level' => $data['grade_level'],
            'academic_year' => $data['academic_year'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        $classroom->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}
