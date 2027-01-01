<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Cards — {{ $report['form']->label }} {{ $report['term'] }} {{ $report['year'] }}</title>
    @include('pdf._report-styles')
</head>
<body>
    @foreach ($cards as $i => $card)
        <div class="{{ $i > 0 ? 'page-break' : '' }}">
            @include('pdf._report-card-body', ['card' => $card])
        </div>
    @endforeach
</body>
</html>
