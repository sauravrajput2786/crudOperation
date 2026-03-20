<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Dashboard</title>

    {{-- Bootstrap 5 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    {{-- DataTables + Bootstrap 5 theme --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

    {{-- Vite (Echo + Pusher) --}}
    @vite(['resources/js/app.js'])

    <style>
        body { background: #f1f5f9; }
        .navbar-brand { font-weight: 700; letter-spacing: .3px; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb; }
        .stat-card .num { font-size: 28px; font-weight: 700; }
        .stat-card .lbl { font-size: 12px; color: #6b7280; margin-top: 2px; }
        .table-card { background: white; border-radius: 12px; border: 1px solid #e5e7eb; overflow: hidden; }
        .table-card-header { padding: 16px 20px; border-bottom: 1px solid #e5e7eb; }
        #studentsTable thead th { background: #f9fafb; font-size: 11px; text-transform: uppercase;
                                  letter-spacing: .06em; color: #6b7280; font-weight: 600; }
        #studentsTable tbody td { vertical-align: middle; font-size: 13px; }

        /* Export progress modal */
        #export-modal-backdrop { display:none; position:fixed; inset:0;
            background:rgba(0,0,0,.45); z-index:1060;
            align-items:center; justify-content:center; padding:16px; }
        .export-modal-box { background:white; border-radius:16px;
            width:100%; max-width:420px; padding:32px; }
        .progress { height: 10px; border-radius: 5px; }
    </style>
</head>
<body>

{{-- Navbar --}}
<nav class="navbar navbar-dark" style="background:#4338CA">
    <div class="container-fluid px-4">
        <span class="navbar-brand">Admin Panel</span>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white opacity-75" style="font-size:13px">
                {{ auth()->user()->name }}
            </span>

            {{-- Export CSV --}}
            <button onclick="startExport()" id="export-btn"
                    class="btn btn-success btn-sm d-flex align-items-center gap-1">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span id="export-btn-text">Export CSV</span>
            </button>


                <button type="button"
                    onclick="document.getElementById('upload-modal').style.display='flex'"
                    class="btn btn-info btn-sm text-white d-flex align-items-center gap-1">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                Upload File
            </button>


            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
            </form>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4" style="max-width:1400px">

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif


{{-- File Content Display --}}
@if(session('file_title'))
<div class="card mb-4 border-0 shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between"
        style="background:#f8f9fa">
        <div class="d-flex align-items-center gap-2">
            @if(session('file_type') === 'pdf')
                <span class="badge bg-danger">PDF</span>
            @elseif(in_array(session('file_type'), ['doc','docx']))
                <span class="badge bg-primary">WORD</span>
            @else
                <span class="badge bg-secondary">TXT</span>
            @endif
            <h6 class="mb-0 fw-semibold">{{ session('file_name') }}</h6>
        </div>
        <button type="button"
                onclick="this.closest('.card').remove()"
                class="btn btn-sm btn-light">✕</button>
    </div>

    <div class="card-body">

        {{-- ✅ Title --}}
        <div class="mb-3">
            <span class="text-muted fw-semibold" style="font-size:12px">
                Title :
            </span>
            <span class="fw-bold" style="font-size:15px; color:#111827">
                {{ session('file_title') }}
            </span>
        </div>

      {{-- Content + Images mixed ─────────────────────── --}}
<div>
    <span class="text-muted fw-semibold d-block mb-2" style="font-size:12px">
        Content :
    </span>
@if(session('file_segments') && count(session('file_segments')) > 0)
<div style="font-size:15px; line-height:1.8; color:#374151;
            background:white; border-radius:8px; padding:24px;
            max-height:700px; overflow-y:auto;">

    @foreach(session('file_segments') as $segment)

        {{-- ── HEADING ── --}}
        @if($segment['type'] === 'heading')
            @php
                $sizes = ['h1'=>'28px','h2'=>'24px','h3'=>'20px',
                          'h4'=>'17px','h5'=>'15px','h6'=>'13px'];
                $sz    = $sizes[$segment['level']] ?? '20px';
                $align = $segment['align'] ?? 'left';
            @endphp
            <{{ $segment['level'] }} style="font-size:{{ $sz }};
                font-weight:700; text-align:{{ $align }};
                color:#111827; margin:20px 0 10px; line-height:1.3;">
                {!! $segment['data'] !!}
            </{{ $segment['level'] }}>

        {{-- ── PARAGRAPH ── --}}
        @elseif($segment['type'] === 'paragraph')
            @php
                $align  = $segment['style']['align']  ?? 'left';
                $indent = ($segment['style']['indent'] ?? 0) * 24;
            @endphp
            <p style="margin-bottom:10px; text-align:{{ $align }};
                      padding-left:{{ $indent }}px; line-height:1.8;">
                {!! $segment['data'] !!}
            </p>

        {{-- ── HTML (mixed hyperlink paragraph) ── --}}
        @elseif($segment['type'] === 'html')
            <p style="margin-bottom:10px; line-height:1.8;
                      text-align:{{ $segment['style']['align'] ?? 'left' }};">
                {!! $segment['data'] !!}
            </p>

        {{-- ── LIST ── --}}
        @elseif($segment['type'] === 'list')
            <ul style="margin:8px 0 12px; padding-left:24px;">
                @foreach($segment['items'] as $item)
                    @php $pad = ($item['ilvl'] ?? 0) * 20; @endphp
                    <li style="margin-bottom:4px;
                               padding-left:{{ $pad }}px;
                               line-height:1.7;">
                        {!! $item['data'] !!}
                    </li>
                @endforeach
            </ul>

        {{-- ── TABLE ── --}}
        @elseif($segment['type'] === 'table')
            <div style="overflow-x:auto; margin:16px 0;">
                <table style="width:100%; border-collapse:collapse;
                              font-size:14px;">
                    @foreach($segment['data'] as $row)
                        <tr>
                            @foreach($row['cells'] as $cell)
                                @if($row['isHeader'])
                                    <th style="background:#f3f4f6;
                                               padding:10px 14px;
                                               text-align:left;
                                               font-weight:600;
                                               border:1px solid #e5e7eb;
                                               color:#111827;">
                                        {{ $cell }}
                                    </th>
                                @else
                                    <td style="padding:9px 14px;
                                               border:1px solid #e5e7eb;
                                               color:#374151;
                                               vertical-align:top;">
                                        {{ $cell }}
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            </div>

        {{-- ── BLOCKQUOTE ── --}}
        @elseif($segment['type'] === 'blockquote')
            <blockquote style="border-left:4px solid #4338CA;
                               margin:12px 0; padding:10px 16px;
                               background:#f5f3ff;
                               border-radius:0 8px 8px 0;
                               color:#374151; font-style:italic;">
                {!! $segment['data'] !!}
            </blockquote>

        {{-- ── CODE BLOCK ── --}}
        @elseif($segment['type'] === 'code')
            <pre style="background:#1e1e3f; color:#a5b4fc;
                        border-radius:8px; padding:16px;
                        overflow-x:auto; font-size:13px;
                        font-family:monospace; margin:12px 0;
                        line-height:1.6;">{{ $segment['data'] }}</pre>

        {{-- ── HORIZONTAL RULE ── --}}
        @elseif($segment['type'] === 'hr')
            <hr style="border:none; border-top:2px solid #e5e7eb;
                       margin:20px 0;">

        {{-- ── IMAGE ── --}}
        @elseif($segment['type'] === 'image')
            <div style="margin:20px 0; text-align:center;">
                @if(isset($segment['data']['is_wmf']) && $segment['data']['is_wmf'])
                    <div style="border:2px dashed #e5e7eb;
                                border-radius:8px; padding:20px;
                                background:#f9fafb;
                                display:inline-block;
                                min-width:200px;">
                        <div style="font-size:28px; margin-bottom:6px;">🖼️</div>
                        <div style="font-size:12px; color:#6b7280;
                                    margin-bottom:4px; font-weight:600;">
                            Image (WMF Format)
                        </div>
                        <a href="{{ $segment['data']['url'] }}"
                           download="{{ $segment['data']['name'] }}"
                           class="btn btn-sm btn-outline-secondary"
                           style="font-size:11px">
                            Download to View
                        </a>
                    </div>
                @else
                    <img src="{{ $segment['data']['url'] }}"
                         alt="{{ $segment['data']['name'] }}"
                         style="max-width:100%; border-radius:8px;
                                border:1px solid #e5e7eb;">
                @endif
            </div>

    @endif
    @endforeach
</div>

@else
    {{-- Fallback --}}
    <div style="max-height:400px; overflow-y:auto; white-space:pre-wrap;
                font-size:13px; line-height:1.7; color:#374151;
                background:#f9fafb; border-radius:8px; padding:16px;
                font-family:monospace;">{{ trim(session('file_content')) }}</div>
@endif
</div>

    </div>
</div>
@endif
           

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-sm-3">
            <div class="stat-card">
                <div class="num text-dark">{{ $stats['total'] }}</div>
                <div class="lbl">Total Students</div>
            </div>
        </div>
        <div class="col-6 col-sm-3">
            <div class="stat-card">
                <div class="num" style="color:#7c3aed">{{ $stats['admins'] }}</div>
                <div class="lbl">Admins</div>
            </div>
        </div>
        <div class="col-6 col-sm-3">
            <div class="stat-card">
                <div class="num text-primary">{{ $stats['users'] }}</div>
                <div class="lbl">Regular Users</div>
            </div>
        </div>
        <div class="col-6 col-sm-3">
            <div class="stat-card">
                <div class="num text-success">{{ $stats['active'] }}</div>
                <div class="lbl">Active</div>
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="table-card">
        <div class="table-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0 fw-semibold">All Students</h5>
            <div class="d-flex gap-2">
                <button id="open-mail-modal" disabled
                        class="btn btn-warning btn-sm text-white">
                    Send Mail (<span id="selected-count">0</span>)
                </button>
                <a href="{{ route('admin.create') }}" class="btn btn-primary btn-sm">
                    + Add Student
                </a>
            </div>
        </div>

        <div class="p-3">
            <table id="studentsTable"
                   class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th style="width:36px">
                            <input type="checkbox" id="check-all" class="form-check-input">
                        </th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

{{-- ── Mail Modal (same as before) ─────────────────────── --}}
<div id="mail-modal" style="display:none; position:fixed; inset:0;
     background:rgba(0,0,0,0.5); z-index:1050;
     align-items:center; justify-content:center; padding:16px;">
    <div class="bg-white rounded-4 shadow" style="width:100%;max-width:640px;max-height:90vh;overflow-y:auto">
        <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom">
            <div>
                <h5 class="mb-0 fw-semibold">Compose Email</h5>
                <p id="modal-subtitle" class="text-muted mb-0" style="font-size:13px"></p>
            </div>
            <button onclick="closeModal()" class="btn btn-sm btn-light">✕</button>
        </div>

        <div class="px-4 py-2 border-bottom" style="background:#fffbeb">
            <p class="mb-1" style="font-size:11px;font-weight:600;color:#b45309;text-transform:uppercase">Recipients</p>
            <div id="recipients-list" class="d-flex flex-wrap gap-1"></div>
        </div>

        <form method="POST" action="{{ route('admin.sendMail') }}" id="mail-form" class="px-4 py-3">
            @csrf
            <div id="hidden-ids"></div>

            {{-- Schedule --}}
            <div class="mb-3">
                <label class="form-label fw-medium" style="font-size:13px">When to send?</label>
                <div class="d-flex gap-2 flex-wrap mb-2">
                    @foreach(['now'=>'Now','hours'=>'After Hours','days'=>'After Days','custom'=>'Custom'] as $val=>$label)
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="schedule_type"
                               value="{{ $val }}" id="st_{{ $val }}"
                               {{ $val === 'now' ? 'checked' : '' }}>
                        <label class="form-check-label" for="st_{{ $val }}"
                               style="font-size:13px">{{ $label }}</label>
                    </div>
                    @endforeach
                </div>
                <div id="hours-input" class="d-none">
                    <input type="number" name="schedule_hours" class="form-control form-control-sm w-auto d-inline-block" min="1" max="720" value="1">
                    <span class="text-muted ms-1" style="font-size:12px">hours baad</span>
                </div>
                <div id="days-input" class="d-none">
                    <input type="number" name="schedule_days" class="form-control form-control-sm w-auto d-inline-block" min="1" max="365" value="1">
                    <span class="text-muted ms-1" style="font-size:12px">days baad</span>
                </div>
                <div id="custom-input" class="d-none">
                    <input type="datetime-local" name="schedule_date"
                           min="{{ now()->format('Y-m-d\TH:i') }}"
                           class="form-control form-control-sm" style="max-width:260px">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-medium" style="font-size:13px">Subject</label>
                <input type="text" name="subject" required
                       class="form-control" placeholder="Email subject...">
            </div>
            <div class="mb-3">
                <label class="form-label fw-medium" style="font-size:13px">Message</label>
                <textarea name="body" required rows="6"
                          class="form-control" placeholder="Write your message here..."></textarea>
            </div>
            <div class="d-flex justify-content-between">
                <button type="button" onclick="closeModal()" class="btn btn-light">Cancel</button>
                <button type="submit" class="btn btn-warning text-white fw-semibold">Send Mail</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Export Progress Modal ────────────────────────────── --}}
<div id="export-modal-backdrop">
    <div class="export-modal-box">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="rounded-circle d-flex align-items-center justify-content-center"
                 style="width:44px;height:44px;background:#dcfce7;flex-shrink:0">
                <svg width="20" height="20" fill="none" stroke="#15803d" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <div class="fw-semibold">Exporting Students CSV</div>
                <div class="text-muted" style="font-size:13px">Processing in background...</div>
            </div>
        </div>

        <div class="d-flex justify-content-between mb-1" style="font-size:12px">
            <span id="export-status-text" class="text-muted">Starting export...</span>
            <span id="export-percent" class="fw-semibold">0%</span>
        </div>
        <div class="progress mb-2">
            <div id="export-progress-bar" class="progress-bar bg-success"
                 style="width:0%;transition:width .3s"></div>
        </div>
        <p id="export-row-count" class="text-muted text-center mb-3" style="font-size:12px">
            Processed: 0 rows
        </p>

        <div id="export-done" class="text-center d-none">
            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
                 style="width:52px;height:52px;background:#dcfce7">
                <svg width="26" height="26" fill="none" stroke="#15803d" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="fw-semibold mb-1">Export Complete!</div>
            <p id="export-done-count" class="text-muted mb-3" style="font-size:13px"></p>
            <a id="download-link" href="#" target="_blank"
               class="btn btn-success btn-sm me-2">Download CSV</a>
            <button onclick="closeExportModal()" class="btn btn-light btn-sm">Close</button>
        </div>
    </div>
</div>

  {{-- ── Upload File Modal ──────────────────────────────── --}}
<div id="upload-modal"
     style="display:none; position:fixed; inset:0;
            background:rgba(0,0,0,0.5); z-index:1060;
            align-items:center; justify-content:center; padding:16px;">

    <div class="bg-white rounded-4 shadow" style="width:100%;max-width:480px">

        {{-- Header --}}
        <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom">
            <h5 class="mb-0 fw-semibold">Upload & Read File</h5>
            <button onclick="closeUploadModal()"
                    class="btn btn-sm btn-light">✕</button>
        </div>

        {{-- Form --}}
<form method="POST"
      action="{{ route('admin.uploadFile') }}"
      enctype="multipart/form-data"
      class="px-4 py-4">
    @csrf

  

    {{-- Drop zone --}}
    <div style="border:2px dashed #d1d5db; border-radius:12px;
                padding:32px; text-align:center; cursor:pointer;
                background:#f9fafb; margin-bottom:16px"
         onclick="document.getElementById('file-input').click()">

        <svg width="40" height="40" fill="none" stroke="#9ca3af"
             viewBox="0 0 24 24" style="margin:0 auto 12px">
            <path stroke-linecap="round" stroke-linejoin="round"
                  stroke-width="1.5"
                  d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
        </svg>

        <p class="mb-1 fw-medium" style="font-size:14px;color:#374151">
            Click to choose file
        </p>
        <p class="mb-0" style="font-size:12px;color:#9ca3af">
            PDF, Word (.docx), TXT supported
        </p>

        <input type="file"
               id="file-input"
               name="file"
               accept=".pdf,.doc,.docx,.txt"
               style="display:none"
               onchange="showFileName(this)">
    </div>

    {{-- Selected file name --}}
    <div id="selected-file"
         style="display:none; background:#eff6ff; border-radius:8px;
                padding:10px 14px; margin-bottom:16px;
                font-size:13px; color:#1d4ed8">
        <span id="selected-file-name"></span>
    </div>

    {{-- Buttons --}}
    <div class="d-flex justify-content-between">
        <button type="button"
                onclick="closeUploadModal()"
                class="btn btn-light">
            Cancel
        </button>
        <button type="submit"
                class="btn btn-info text-white fw-semibold">
            Upload & Read
        </button>
    </div>
</form>
    </div>
</div>

{{-- ── JS Libraries ─────────────────────────────────────── --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
const userId = {{ auth()->id() }};

// ── DataTable init ────────────────────────────────────────
$(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    $('#studentsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("admin.datatableData") }}',
            type: 'GET',
            error: function (xhr, error, thrown) {
                // Exact error console mein dikhega
                console.error('DataTable AJAX Error:', xhr.responseText);
            }
        },
        columns: [
            { data: 'checkbox',     name: 'checkbox',     orderable: false, searchable: false },
            { data: 'name',         name: 'name' },
            { data: 'email',        name: 'email' },
            { data: 'course',       name: 'course' },
            // ✅ name: 'role' nahi — 'role_badge' hona chahiye
            { data: 'role_badge',   name: 'role_badge' },
            // ✅ name: 'status' nahi — 'status_badge' hona chahiye
            { data: 'status_badge', name: 'status_badge' },
            { data: 'actions',      name: 'actions',      orderable: false, searchable: false },
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[1, 'asc']],
        language: {
            processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...',
            emptyTable:  'No students found.',
            zeroRecords: 'No matching students found.',
            search: '',
            searchPlaceholder: 'Search students...',
        },
        drawCallback: function () {
            bindCheckboxes();
        }
    });
});
// ── Checkbox logic ────────────────────────────────────────
function bindCheckboxes() {
    document.querySelectorAll('.row-check').forEach(cb => {
        cb.addEventListener('change', refreshBtn);
    });
}

function getChecked() {
    return [...document.querySelectorAll('.row-check:checked')];
}

function refreshBtn() {
    const n = getChecked().length;
    document.getElementById('selected-count').textContent = n;
    document.getElementById('open-mail-modal').disabled = n === 0;
}

document.getElementById('check-all').addEventListener('change', function () {
    document.querySelectorAll('.row-check').forEach(c => {
        c.checked = this.checked;
    });
    refreshBtn();
});

// ── Mail modal ────────────────────────────────────────────
document.getElementById('open-mail-modal').addEventListener('click', () => {
    const users = getChecked().map(c => ({
        id: c.value, name: c.dataset.name, email: c.dataset.email
    }));
    openModal(users);
});

function openMailForOne(id, name, email) {
    openModal([{ id, name, email }]);
}

function openModal(users) {
    document.getElementById('modal-subtitle').textContent =
        users.length === 1 ? `Sending to: ${users[0].name}` : `Sending to ${users.length} students`;

    document.getElementById('recipients-list').innerHTML = users.map(u =>
        `<span class="badge rounded-pill border" style="background:#fffbeb;color:#b45309;font-size:11px;font-weight:500">
            ${u.name} &lt;${u.email}&gt;
        </span>`
    ).join('');

    document.getElementById('hidden-ids').innerHTML = users.map(u =>
        `<input type="hidden" name="student_ids[]" value="${u.id}">`
    ).join('');

    const modal = document.getElementById('mail-modal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('mail-modal').style.display = 'none';
    document.body.style.overflow = '';
    document.getElementById('mail-form').reset();
    document.getElementById('hidden-ids').innerHTML = '';
    document.getElementById('recipients-list').innerHTML = '';
}

document.getElementById('mail-modal').addEventListener('click', function (e) {
    if (e.target === this) closeModal();
});

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// Schedule toggle
document.querySelectorAll('input[name="schedule_type"]').forEach(r => {
    r.addEventListener('change', function () {
        document.getElementById('hours-input').classList.add('d-none');
        document.getElementById('days-input').classList.add('d-none');
        document.getElementById('custom-input').classList.add('d-none');
        if (this.value === 'hours') document.getElementById('hours-input').classList.remove('d-none');
        if (this.value === 'days')  document.getElementById('days-input').classList.remove('d-none');
        if (this.value === 'custom') document.getElementById('custom-input').classList.remove('d-none');
    });
});

// ── Export CSV ────────────────────────────────────────────
function startExport() {
    const btn = document.getElementById('export-btn');
    btn.disabled = true;
    document.getElementById('export-btn-text').textContent = 'Exporting...';
    resetExportModal();
    document.getElementById('export-modal-backdrop').style.display = 'flex';

    fetch('{{ route("admin.exportCsv") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
    })
    .then(r => r.json())
    .then(data => listenForProgress(data.job_id))
    .catch(() => {
        alert('Export start nahi ho saka. Please try again.');
        closeExportModal();
    });
}

function listenForProgress(jobId) {
    window.Echo.private(`csv-export.${userId}`)
        .listen('.export.progress', (e) => {
            if (e.job_id !== jobId) return;
            document.getElementById('export-progress-bar').style.width = e.progress + '%';
            document.getElementById('export-percent').textContent = e.progress + '%';
            document.getElementById('export-status-text').textContent = 'Processing rows...';
            document.getElementById('export-row-count').textContent =
                `Processed: ${e.processed.toLocaleString()} / ${e.total.toLocaleString()} rows`;
        })
        .listen('.export.completed', (e) => {
            if (e.job_id !== jobId) return;
            document.getElementById('export-progress-bar').style.width = '100%';
            document.getElementById('export-percent').textContent = '100%';
            document.getElementById('export-done-count').textContent =
                `Total ${e.total_rows.toLocaleString()} students exported.`;
            document.getElementById('download-link').href = e.download_url;
            document.getElementById('export-done').classList.remove('d-none');
            resetExportBtn();
            setTimeout(() => {
                const a = document.createElement('a');
                a.href = e.download_url; a.download = ''; a.click();
            }, 500);
            window.Echo.leave(`csv-export.${userId}`);
        });
}

function resetExportModal() {
    document.getElementById('export-progress-bar').style.width = '0%';
    document.getElementById('export-percent').textContent = '0%';
    document.getElementById('export-status-text').textContent = 'Starting export...';
    document.getElementById('export-row-count').textContent = 'Processed: 0 rows';
    document.getElementById('export-done').classList.add('d-none');
}

function closeExportModal() {
    document.getElementById('export-modal-backdrop').style.display = 'none';
    window.Echo.leave(`csv-export.${userId}`);
    resetExportBtn();
}

function resetExportBtn() {
    document.getElementById('export-btn').disabled = false;
    document.getElementById('export-btn-text').textContent = 'Export CSV';
}


 // ── Upload Modal ──────────────────────────────────────────
function closeUploadModal() {
    document.getElementById('upload-modal').style.display = 'none';
}

function showFileName(input) {
    if (input.files && input.files[0]) {
        const name = input.files[0].name;
        document.getElementById('selected-file').style.display = 'block';
        document.getElementById('selected-file-name').textContent = '📄 ' + name;
    }
}

// Close upload modal on backdrop click
document.getElementById('upload-modal').addEventListener('click', function(e) {
    if (e.target === this) closeUploadModal();
});
</script>
</body>
</html>