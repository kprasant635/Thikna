@extends('layouts.app')

@section('title', 'Certificate Verification — SKOP-X')

@section('content')
    <div style="max-width:560px;margin:50px auto 70px;padding:0 16px;">
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:32px;box-shadow:0 8px 24px rgba(0,0,0,.06);">
            <p style="margin:0 0 6px;font-weight:700;color:#15803d;">✓ Verified certificate</p>
            <h1 style="margin:0 0 20px;font-size:24px;">{{ $certificate->user->name }}</h1>

            <p style="margin:0 0 4px;color:#64748b;font-size:13px;">Course</p>
            <p style="margin:0 0 16px;font-weight:600;">{{ implode(', ', $certificate->payload['courses'] ?? ['Selected Subscription Masterclasses']) }}</p>

            <p style="margin:0 0 4px;color:#64748b;font-size:13px;">Registration No.</p>
            <p style="margin:0 0 16px;font-weight:600;">{{ $certificate->certificate_number }}</p>

            <p style="margin:0 0 4px;color:#64748b;font-size:13px;">Date of Issue</p>
            <p style="margin:0;font-weight:600;">{{ $certificate->issued_at->format('d F Y') }}</p>
        </div>
    </div>
@endsection
