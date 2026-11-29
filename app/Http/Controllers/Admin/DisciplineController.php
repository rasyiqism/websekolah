<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DisciplineRecord;
use App\Models\DisciplineRule;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DisciplineController extends Controller
{
    public function index(): Response
    {
        $students = Student::query()
            ->with(['user:id,name', 'classes:id,name'])
            ->where('status', 'aktif')
            ->orderBy('nis')
            ->get(['id', 'user_id', 'nis', 'parent_phone']);

        $allRecords = DisciplineRecord::query()
            ->with('rule:id,type,points')
            ->get(['id', 'student_id', 'discipline_rule_id']);

        $grouped = $allRecords->groupBy('student_id');
        $studentSummaries = $students
            ->map(function (Student $student) use ($grouped): array {
                $recs = $grouped->get($student->id, collect());
                $violation = $recs->filter(fn ($r) => $r->rule?->type === 'violation')->sum(fn ($r) => $r->rule?->points ?? 0);
                $achievement = $recs->filter(fn ($r) => $r->rule?->type === 'achievement')->sum(fn ($r) => $r->rule?->points ?? 0);

                return [
                    'student_id' => $student->id,
                    'nis' => $student->nis,
                    'name' => $student->user?->name ?? '-',
                    'class_name' => $student->classes->pluck('name')->join(', ') ?: '-',
                    'parent_phone' => $student->parent_phone,
                    'violation_points' => $violation,
                    'achievement_points' => $achievement,
                    'net_points' => $achievement - $violation,
                    'records_count' => $recs->count(),
                ];
            })
            ->filter(fn (array $row) => $row['records_count'] > 0)
            ->sortByDesc('violation_points')
            ->values();

        return Inertia::render('admin/academic/Discipline', [
            'rules' => DisciplineRule::query()->orderBy('type')->orderBy('name')->get(),
            'records' => DisciplineRecord::query()
                ->with(['student.user:id,name', 'rule:id,name,type,points', 'recorder:id,name'])
                ->latest('occurred_at')
                ->paginate(15),
            'students' => $students,
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
            'studentSummaries' => $studentSummaries,
        ]);
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:violation,achievement'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        DisciplineRule::query()->create($validated);

        return back()->with('success', 'Aturan poin BK berhasil ditambahkan.');
    }

    public function destroyRule(DisciplineRule $rule): RedirectResponse
    {
        $rule->delete();

        return back()->with('success', 'Aturan poin BK dihapus.');
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'discipline_rule_id' => ['required', 'exists:discipline_rules,id'],
            'occurred_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DisciplineRecord::query()->create([
            ...$validated,
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Catatan kedisiplinan / prestasi berhasil disimpan.');
    }

    public function destroyRecord(DisciplineRecord $record): RedirectResponse
    {
        $record->delete();

        return back()->with('success', 'Catatan kedisiplinan dihapus.');
    }
}
