<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Student;
use App\Models\Teacher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $month = $request->integer('month', now()->month);
        $year = $request->integer('year', now()->year);
        $payments = Payment::where('month', $month)->where('year', $year)->get();

        return response()->json(['data' => [
            'activeStudents' => Student::where('status', 'active')->count(),
            'totalStudents' => Student::count(),
            'activeTeachers' => Teacher::where('status', 'active')->count(),
            'totalTeachers' => Teacher::count(),
            'received' => $payments->where('status', 'paid')->sum('total'),
            'outstanding' => $payments->whereIn('status', ['pending', 'overdue'])->sum('total'),
            'programs' => Program::withCount(['activeStudents'])->get()->map(fn ($program) => [
                'id' => $program->id,
                'name' => $program->name,
                'price' => $program->price,
                'activeStudents' => $program->active_students_count,
                'potentialIncome' => $program->price * $program->active_students_count,
            ]),
        ]]);
    }

    public function download(Request $request)
    {
        $settings = $request->validate([
            'type' => ['required', Rule::in(['students', 'teachers', 'schedule', 'finance-monthly', 'finance-yearly'])],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'paper' => ['nullable', Rule::in(['a4', 'a5', 'letter', 'legal'])],
            'orientation' => ['nullable', Rule::in(['portrait', 'landscape'])],
            'show_signature' => ['nullable', 'boolean'],
            'teacher_id' => ['nullable', 'string', 'exists:teachers,id'],
            'layout' => ['nullable', Rule::in(['weekly', 'list'])],
        ]);
        $month = (int) ($settings['month'] ?? now()->month);
        $year = (int) ($settings['year'] ?? now()->year);
        $layout = $settings['layout'] ?? 'weekly';
        $teacher = $settings['type'] === 'schedule' && isset($settings['teacher_id'])
            ? Teacher::find($settings['teacher_id'])
            : null;
        $report = $this->reportData($settings['type'], $month, $year, $teacher?->id);
        $report['period'] = match ($settings['type']) {
            'finance-monthly' => sprintf('%02d/%d', $month, $year),
            'finance-yearly' => (string) $year,
            'schedule' => $teacher ? 'Guru: '.$teacher->full_name : 'Semua guru',
            default => 'Seluruh data',
        };
        $report['showSignature'] = $settings['type'] === 'schedule'
            ? false
            : (bool) ($settings['show_signature'] ?? true);
        $report['generatedBy'] = $request->user()->name;
        $report['layout'] = $layout;

        $view = $settings['type'] === 'schedule' && $layout === 'weekly'
            ? 'reports.schedule-weekly'
            : 'reports.standard';
        $pdf = Pdf::loadView($view, $report)
            ->setPaper($settings['paper'] ?? 'a4', $settings['orientation'] ?? 'portrait');

        $fileLabel = $settings['type'] === 'schedule'
            ? 'jadwal-'.($teacher ? Str::slug($teacher->full_name) : 'semua-guru')
            : $settings['type'];

        return $pdf->download('EdGLO-'.$fileLabel.'-'.now()->format('Ymd-His').'.pdf');
    }

    private function reportData(string $type, int $month, int $year, ?string $teacherId = null): array
    {
        if ($type === 'students') {
            $rows = Student::with(['program', 'teacher', 'schedules'])->orderBy('full_name')->get()->map(fn ($student) => [
                $student->id, $student->full_name, $student->parent_name, $student->program->name,
                $student->teacher?->full_name ?? '-', $student->phone, ucfirst($student->status),
            ]);

            return ['title' => 'Laporan Data Murid', 'columns' => ['ID', 'Nama Murid', 'Orang Tua', 'Program', 'Guru', 'Kontak', 'Status'], 'rows' => $rows];
        }

        if ($type === 'teachers') {
            $rows = Teacher::orderBy('full_name')->get()->map(fn ($teacher) => [
                $teacher->id, $teacher->full_name, $teacher->phone, $teacher->last_education,
                ucfirst($teacher->employment_type), $teacher->join_date->format('d/m/Y'), ucfirst($teacher->status),
            ]);

            return ['title' => 'Laporan Data Guru', 'columns' => ['ID', 'Nama Guru', 'Kontak', 'Pendidikan', 'Status Kerja', 'Tgl Masuk', 'Status'], 'rows' => $rows];
        }

        if ($type === 'schedule') {
            $dayOrder = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];
            $sessions = ClassSession::query()
                ->with(['teacher', 'program', 'students'])
                ->where('is_active', true)
                ->when($teacherId, fn ($query) => $query->where('teacher_id', $teacherId))
                ->get()
                ->sortBy(fn (ClassSession $session) => sprintf('%02d-%s-%s', $dayOrder[$session->day] ?? 9, $session->time, $session->teacher?->full_name))
                ->values();
            $rows = $sessions->map(fn (ClassSession $session) => [
                    $session->day,
                    substr($session->time, 0, 5).' WIB',
                    $session->teacher?->full_name ?? '-',
                    $session->program?->name ?? '-',
                    $session->room,
                    $session->students->pluck('full_name')->join(', ') ?: 'Belum ada murid',
                ]);

            return [
                'title' => 'Jadwal Mengajar Mingguan',
                'columns' => ['Hari', 'Jam', 'Guru', 'Program', 'Ruang', 'Murid'],
                'rows' => $rows,
                'scheduleDays' => array_keys($dayOrder),
                'scheduleTimes' => $sessions->pluck('time')->map(fn ($time) => substr($time, 0, 5))->unique()->sort()->values(),
                'scheduleSessions' => $sessions->map(fn (ClassSession $session) => [
                    'day' => $session->day,
                    'time' => substr($session->time, 0, 5),
                    'teacher' => $session->teacher?->full_name ?? '-',
                    'program' => $session->program?->name ?? '-',
                    'room' => $session->room,
                    'studentCount' => $session->students->count(),
                    'capacity' => $session->capacity,
                    'students' => $session->students->pluck('full_name')->join(', ') ?: 'Belum ada murid',
                ]),
            ];
        }

        if ($type === 'finance-monthly') {
            $rows = Payment::with('student.program')->where('month', $month)->where('year', $year)->orderBy('due_date')->get()->map(fn ($payment) => [
                $payment->invoice_number, $payment->student->full_name, $payment->student->program->name,
                $payment->due_date->format('d/m/Y'), 'Rp '.number_format($payment->total, 0, ',', '.'), ucfirst($payment->status),
            ]);

            return ['title' => 'Laporan Keuangan Bulanan', 'columns' => ['No. Tagihan', 'Murid', 'Program', 'Jatuh Tempo', 'Total', 'Status'], 'rows' => $rows];
        }

        $payments = Payment::where('year', $year)->get();
        $rows = collect(range(1, 12))->map(function ($monthNumber) use ($payments) {
            $monthRows = $payments->where('month', $monthNumber);

            return [
                $this->monthName($monthNumber),
                (string) $monthRows->count(),
                'Rp '.number_format($monthRows->where('status', 'paid')->sum('total'), 0, ',', '.'),
                'Rp '.number_format($monthRows->whereIn('status', ['pending', 'overdue'])->sum('total'), 0, ',', '.'),
            ];
        });

        return ['title' => 'Laporan Keuangan Tahunan', 'columns' => ['Bulan', 'Jumlah Tagihan', 'Diterima', 'Piutang'], 'rows' => $rows];
    }

    private function monthName(int $month): string
    {
        return ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$month - 1];
    }
}
