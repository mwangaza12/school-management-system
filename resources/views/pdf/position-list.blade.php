<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Position List</title>
    @include('pdf._report-styles')
</head>
<body>
<div class="sheet">
    <div class="header">
        <div class="school">
            <h1>{{ $report['form']->school?->name ?? 'School' }}</h1>
            <div class="meta">{{ $report['form']->label }} · {{ $report['stage_label'] ?? '' }}</div>
        </div>
        <div class="doc">
            <div class="doc-title">End of Term Position List</div>
            <div class="meta">{{ $report['term'] }} · {{ $report['year'] }}</div>
        </div>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:8%" class="center">Pos.</th>
                <th>Adm No.</th>
                <th style="width:30%">Student</th>
                <th class="right">Total</th>
                <th class="right">Mean %</th>
                <th class="center">{{ $report['stage'] === 'senior' ? 'Mean Grade' : 'Overall Band' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['students'] as $row)
                <tr>
                    <td class="center">{{ $row['position'] }}</td>
                    <td>{{ $row['student']->admission_number }}</td>
                    <td>{{ $row['student']->full_name }}</td>
                    <td class="right">{{ number_format($row['total'], 1) }}</td>
                    <td class="right">{{ number_format($row['mean'], 1) }}</td>
                    <td class="center">{{ $row['grade'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3 style="margin-top:20px; color:#1e3a8a; font-size:13px;">Subject Performance Summary</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Subject</th>
                <th class="center">Assessed</th>
                <th class="right">Highest</th>
                <th class="right">Lowest</th>
                <th class="right">Mean</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['subjects'] as $subject)
                <tr>
                    <td>{{ $subject['name'] }} ({{ $subject['code'] }})</td>
                    <td class="center">{{ $subject['count'] }}</td>
                    <td class="right">{{ $subject['highest'] !== null ? number_format($subject['highest'], 1) : '—' }}</td>
                    <td class="right">{{ $subject['lowest'] !== null ? number_format($subject['lowest'], 1) : '—' }}</td>
                    <td class="right">{{ $subject['mean'] !== null ? number_format($subject['mean'], 1) : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sign">
        <div class="line">Prepared by: Deputy Head, Academics</div>
        <div class="cell" style="width:10%"></div>
        <div class="line">Approved by: Head Teacher</div>
    </div>

    <div class="footer">
        Class mean: {{ $report['class_mean'] !== null ? number_format($report['class_mean'], 1) . '%' : '—' }}
        · Students assessed: {{ $report['class_size'] }}
        · Generated {{ now()->format('d M Y, H:i') }}
    </div>
</div>
</body>
</html>
