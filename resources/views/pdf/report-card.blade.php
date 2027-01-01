<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Card — {{ $card['student']->admission_number }}</title>
    @include('pdf._report-styles')
</head>
<body>
    @include('pdf._report-card-body', ['card' => $card])
</body>
</html>
