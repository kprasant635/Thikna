@extends('layouts.admin')

@section('title', 'Add Course — SKOP-X Admin')
@section('breadcrumb', 'Courses / Add Course')

@section('content')
    <div style="max-width: 880px; margin: 0 auto;">
        <div class="ac-head">
            <div>
                <h1>➕ Add Certified Course</h1>
                <p>After saving you can add the course's videos.</p>
            </div>
            <a href="{{ route('admin.courses.index') }}" class="ac-btn ac-btn-light">← Back to Courses</a>
        </div>

        @if ($errors->any())
            <div class="ac-errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <form method="POST" action="{{ route('admin.courses.store') }}" enctype="multipart/form-data" class="ac-card">
            @csrf
            @include('admin.courses._form')
            <div class="ac-actions">
                <button type="submit" class="ac-btn">💾 Create Course</button>
            </div>
        </form>
    </div>
@endsection

@include('admin.courses._styles')
