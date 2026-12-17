<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 10mm 9mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #20313a; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        header { display: table; width: 100%; padding-bottom: 8px; border-bottom: 2px solid #1687a7; }
        .brand-block, .document-block { display: table-cell; vertical-align: bottom; }
        .document-block { text-align: right; }
        .brand { color: #1687a7; font-size: 20px; font-weight: bold; }
        .brand span { color: #ffb020; }
        .tagline { margin-top: 2px; color: #738891; font-size: 6px; }
        h1 { margin: 0 0 3px; color: #17232d; font-size: 14px; }
        .period { color: #4c6570; font-size: 7px; font-weight: bold; }
        .meta { width: 100%; margin: 7px 0; padding: 6px 8px; border: 1px solid #dce8eb; background: #f3f8f9; }
        .meta td:last-child { text-align: right; }
        .schedule { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .schedule thead { display: table-header-group; }
        .schedule th, .schedule td { border: 1px solid #cfdde2; vertical-align: top; }
        .schedule thead th { height: 27px; padding: 5px 4px; color: #274b59; background: #e9f4f6; font-size: 7px; text-align: center; text-transform: uppercase; }
        .schedule thead th:first-child { width: 56px; }
        .schedule tbody th { padding: 6px 3px; color: #244450; background: #f4f8f9; text-align: center; }
        .schedule tbody th strong, .schedule tbody th small { display: block; }
        .schedule tbody th strong { font-size: 7px; }
        .schedule tbody th small { margin-top: 2px; color: #78909a; font-size: 5px; font-weight: normal; }
        .schedule td { min-height: 38px; padding: 3px; background: #fff; }
        .slot { margin-bottom: 3px; padding: 4px 4px 4px 6px; border-left: 3px solid #1687a7; background: #eef8fa; page-break-inside: avoid; }
        .slot:last-child { margin-bottom: 0; }
        .slot.day-1 { border-color: #397fc4; background: #edf4fc; }
        .slot.day-2 { border-color: #1a9c72; background: #eaf8f3; }
        .slot.day-3 { border-color: #b67a08; background: #fff7e5; }
        .slot.day-4 { border-color: #7a59b0; background: #f4effa; }
        .slot.day-5 { border-color: #d94b5c; background: #fdf0f2; }
        .slot strong, .slot span, .slot small { display: block; }
        .slot strong { color: #1d3440; font-size: 6.5px; line-height: 1.25; }
        .slot span { margin-top: 2px; color: #3e5f6c; font-size: 5.5px; font-weight: bold; }
        .slot small { margin-top: 2px; color: #71858e; font-size: 5px; line-height: 1.25; }
        .slot .students { margin-top: 3px; padding-top: 3px; border-top: 1px solid rgba(90, 120, 132, .24); overflow-wrap: anywhere; }
        .slot .students b { display: inline; color: #405d68; }
        .empty { color: #b3bfc4; text-align: center; vertical-align: middle !important; }
        .no-data { padding: 28px !important; color: #778a93; text-align: center; }
        .signature { width: 165px; margin: 14px 0 0 auto; color: #425a65; text-align: center; }
        .signature-line { margin-top: 26px; padding-top: 3px; border-top: 1px solid #617681; font-weight: bold; }
        footer { margin-top: 8px; color: #7a8b93; font-size: 5.5px; }
    </style>
</head>
<body>
    <header>
        <div class="brand-block">
            <div class="brand">Ed<span>GLO</span></div>
            <div class="tagline">Learning Center - Learn, Do, Repeat</div>
        </div>
        <div class="document-block">
            <h1>{{ $title }}</h1>
            <div class="period">{{ $period }}</div>
        </div>
    </header>

    <table class="meta">
        <tr>
            <td><strong>Model:</strong> Tabel waktu mingguan</td>
            <td>{{ count($scheduleSessions) }} kelas - Dibuat {{ now()->format('d/m/Y H:i') }} oleh {{ $generatedBy }}</td>
        </tr>
    </table>

    <table class="schedule">
        <thead>
            <tr>
                <th>Jam</th>
                @foreach($scheduleDays as $day)<th>{{ $day }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
        @forelse($scheduleTimes as $time)
            <tr>
                <th><strong>{{ $time }} WIB</strong><small>{{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('h:i A') }}</small></th>
                @foreach($scheduleDays as $dayIndex => $day)
                    @php($slotSessions = $scheduleSessions->where('day', $day)->where('time', $time))
                    <td class="{{ $slotSessions->isEmpty() ? 'empty' : '' }}">
                        @forelse($slotSessions as $session)
                            <div class="slot day-{{ $dayIndex }}">
                                <strong>{{ $session['program'] }}</strong>
                                <span>{{ $session['teacher'] }}</span>
                                <small>{{ $session['room'] }} | {{ $session['studentCount'] }}/{{ $session['capacity'] }} murid</small>
                                <small class="students"><b>Murid:</b> {{ $session['students'] }}</small>
                            </div>
                        @empty
                            -
                        @endforelse
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td class="no-data" colspan="{{ count($scheduleDays) + 1 }}">Tidak ada jadwal aktif untuk pilihan ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($showSignature)
        <div class="signature"><div>Mengetahui,</div><div class="signature-line">Penanggung Jawab EdGLO</div></div>
    @endif
    <footer>Dokumen jadwal ini dibuat oleh Sistem Administrasi EdGLO untuk dibagikan kepada guru atau digunakan sebagai arsip lembaga.</footer>
</body>
</html>
