@extends('layouts.app')
@section('title', 'Import Students | ZeroRiskInitiative')
@section('content')
<div class="teacher-page">
    @include('teacher.partials.navbar')
    <main id="main-content" tabindex="-1" class="tp-shell enrollment-page">
        <header class="tp-heading"><div><span class="tp-eyebrow">STUDENT ENROLLMENT</span><h1>Import students</h1><p>Upload your class CSV.</p></div><a class="tp-link" href="{{ route('teacher.students.template') }}">Download CSV template &darr;</a></header>
        @include('partials.messages')
        <ol class="enrollment-workflow" aria-label="Import steps"><li>1. Prepare CSV</li><li>2. Preview</li><li>3. Import</li><li>4. Activate</li></ol>
        @if (!$blocks)
            <div class="tp-notice" role="status">No blocks assigned. Ask your administrator for one before importing.</div>
        @else
            <section class="tp-panel"><h2>Your assigned blocks</h2><p class="tp-caption">Use these exact names in the CSV block column.</p><ul class="enrollment-blocks">@foreach ($blocks as $blockName)<li class="tp-tag">{{ $blockName }}</li>@endforeach</ul></section>
        @endif
        <section class="tp-panel enrollment-upload">
            <h2>Upload CSV</h2><p class="tp-caption">Headers: <strong>Fullname,email,block</strong>. Assigned blocks only. UTF-8 CSV &middot; 100 students &middot; 1 MB max.</p>
            <p class="tp-caption">Existing accounts keep their password and scores. New students activate through New User, then await block approval.</p>
            <form method="POST" action="{{ route('teacher.students.import.preview') }}" enctype="multipart/form-data" class="enrollment-upload-form">
                @csrf
                <div class="form-group"><label for="csv">Student CSV file</label><input id="csv" name="csv" type="file" accept=".csv,text/csv" required @disabled(!$blocks)><x-field-error name="csv" /></div>
                <button class="button" type="submit" @disabled(!$blocks)>Preview students</button>
            </form>
        </section>
        @if ($rows !== null)
            <section class="tp-panel">
                <div class="tp-section-heading"><h2>{{ $report ? 'Import results' : 'Review students' }}</h2><span class="tp-tag">{{ count($rows) }} rows</span></div>
                <div class="tp-notice" role="status">
                    @if ($report)Download your report within one hour of import.
                    @else Preview valid for 15 minutes. Confirm below to import.@endif
                    @if ($expiresAt)<strong>Available until {{ \Carbon\CarbonImmutable::parse($expiresAt)->setTimezone('Asia/Manila')->format('M j, Y g:i A') }} (Asia/Manila).</strong>@endif
                </div>
                <p class="tp-caption">{{ collect($rows)->where('status', $report ? 'imported' : 'ready')->count() }} {{ $report ? 'imported' : 'ready' }} &middot; {{ collect($rows)->where('status', 'skipped')->count() }} skipped &middot; {{ collect($rows)->where('status', 'error')->count() }} need correction. Fix excluded rows and re-upload.</p>
                <div class="tp-table-wrap"><table class="tp-table"><thead><tr><th>Row</th><th>Full name</th><th>Email</th><th>Block</th><th>Result</th></tr></thead><tbody>
                    @foreach ($rows as $row)<tr><td>{{ $row['row'] }}</td><th scope="row">{{ $row['fullname'] }}</th><td>{{ $row['email'] }}</td><td>{{ $row['block'] }}</td><td><strong>{{ ucfirst($row['status']) }}</strong><br>{{ $row['message'] }}</td></tr>@endforeach
                </tbody></table></div>
                @if (!$report)
                    <form method="POST" action="{{ route('teacher.students.import.store', $preview) }}" class="enrollment-confirm">
                        @csrf
                        <label><input type="checkbox" name="confirmation" value="1" required> Names, emails, and blocks checked. Import ready rows only.</label>
                        <button class="button" type="submit" @disabled(!collect($rows)->contains('status', 'ready'))>Import students</button>
                    </form>
                @else
                    <p><a class="tp-link" href="{{ route('teacher.students.import.report', $preview) }}">Download import report &darr;</a></p>
                    <a class="tp-link" href="{{ route('teacher.students.import') }}">Import another list &rarr;</a>
                @endif
            </section>
        @endif
        <details class="tp-panel enrollment-help">
            <summary>Activation &amp; corrections</summary>
            <ol class="enrollment-guidance"><li><strong>New students:</strong> open New User, verify email, then set a password. Existing game accounts sign in normally.</li><li><strong>Block access:</strong> approve requests in <a href="{{ route('teacher.applications') }}">Block Applications</a> after activation. Importing does not approve membership.</li><li><strong>CSV errors:</strong> fix failed rows and re-upload. Existing accounts and invitations are skipped.</li><li><strong>Wrong invitation:</strong> ask the admin to remove it in Pending Activations, then re-import. Accounts and scores stay intact.</li></ol>
        </details>
        <section class="tp-panel" aria-labelledby="import-history-heading">
            <div class="tp-section-heading"><h2 id="import-history-heading">Recent import history</h2><span class="tp-tag">Your latest 20 imports</span></div>
            <p class="tp-caption">Reports expire after one hour. Summary counts describe imports, not current activation status.</p>
            <div class="tp-table-wrap"><table class="tp-table"><thead><tr><th scope="col">Imported on (Asia/Manila)</th><th scope="col">Rows</th><th scope="col">Imported</th><th scope="col">Skipped</th><th scope="col">Needs correction</th><th scope="col">Report</th></tr></thead><tbody>
                @forelse ($history as $entry)
                    <tr><th scope="row">{{ \Carbon\CarbonImmutable::parse($entry['created_at'])->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</th><td>{{ $entry['total'] }}</td><td>{{ $entry['imported'] }}</td><td>{{ $entry['skipped'] }}</td><td>{{ $entry['errors'] }}</td><td>@if ($entry['report_available'])<a class="tp-link" href="{{ route('teacher.students.import.report', $entry['id']) }}">Download report</a>@else<span class="tp-caption">Report no longer available</span>@endif</td></tr>
                @empty<tr><td colspan="6">No imports yet.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </main>
</div>
@endsection
