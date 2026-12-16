@extends('layouts.admin')

@section('title', 'Course Registrations — SKOP-X Admin')
@section('breadcrumb', 'Courses / Registrations')

@section('content')
    <div class="ac-head">
        <div>
            <h1><span>📝</span><span>Course Registrations</span></h1>
            <p>Members who registered for a course, the video they chose, and their payment status.</p>
        </div>
        <a href="{{ route('admin.courses.index') }}" class="ac-btn ac-btn-light">← Courses</a>
    </div>

    <div class="ac-card" style="padding: 0;">
        <div class="ac-table-wrap">
            <table class="ac-table">
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>User ID</th>
                        <th>Course</th>
                        <th>Video</th>
                        <th>Registered</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enrollments as $enrollment)
                        <tr>
                            <td>{{ $enrollment->user->name }}</td>
                            <td>{{ $enrollment->user->phone ?: '—' }}</td>
                            <td>{{ $enrollment->user->email ?: '—' }}</td>
                            <td>{{ $enrollment->user->referral_code ?: 'SK'.str_pad((string) $enrollment->user->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td><a href="{{ route('admin.courses.edit', $enrollment->course) }}">{{ $enrollment->course->title }}</a></td>
                            <td>{{ $enrollment->video?->title ?? '—' }}</td>
                            <td style="white-space: nowrap;">{{ $enrollment->created_at->format('d M Y, h:i A') }}</td>
                            <td>
                                @if ($enrollment->is_paid)
                                    <span class="ac-badge ac-badge-green">Paid</span>
                                @else
                                    <span class="ac-badge ac-badge-amber">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 28px; color: #64748b;">No course registrations yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $enrollments->links() }}
@endsection

@include('admin.courses._styles')
