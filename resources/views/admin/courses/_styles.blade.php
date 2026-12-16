@push('styles')
    <style>
        .ac-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px; }
        .ac-head h1 { font-family: 'Poppins', sans-serif; font-size: 22px; font-weight: 700; color: #0f172a; display: flex; gap: 10px; align-items: center; }
        .ac-head p { color: #64748b; font-size: 13.5px; margin-top: 3px; }
        .ac-btn { display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; border: 0; font-size: 13.5px; font-weight: 600; padding: 10px 18px; border-radius: 8px; text-decoration: none; cursor: pointer; }
        .ac-btn-light { background: #eff6ff; color: #1d4ed8; }
        .ac-btn-danger { background: #fee2e2; color: #b91c1c; }
        .ac-btn-sm { padding: 6px 12px; font-size: 12.5px; }
        .ac-flash { background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 13.5px; }
        .ac-errors { background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 13px; }
        .ac-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,.05); margin-bottom: 22px; }
        .ac-card h2 { font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 16px; }
        .ac-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
        .ac-course { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; }
        .ac-course.is-off { opacity: .6; }
        .ac-course-img { aspect-ratio: 16 / 9; background: linear-gradient(135deg, #1e3a8a, #2563eb); position: relative; display: grid; place-items: center; font-size: 40px; }
        .ac-course-img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .ac-course-body { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
        .ac-course-body h3 { font-size: 14.5px; font-weight: 700; color: #0f172a; margin: 0; }
        .ac-meta { display: flex; flex-wrap: wrap; gap: 6px; }
        .ac-badge { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: #f1f5f9; color: #475569; }
        .ac-badge-blue { background: #dbeafe; color: #1e40af; }
        .ac-badge-green { background: #dcfce7; color: #166534; }
        .ac-badge-amber { background: #fef3c7; color: #92400e; }
        .ac-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 18px; }
        .ac-field { display: flex; flex-direction: column; gap: 6px; }
        .ac-field-wide { grid-column: 1 / -1; }
        .ac-field label { font-size: 13px; font-weight: 600; color: #1e293b; }
        .ac-input { width: 100%; border: 1.5px solid #cbd5e1; border-radius: 9px; padding: 9px 12px; font-size: 13.5px; color: #0f172a; font-family: inherit; background: #fff; }
        .ac-input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .ac-hint { color: #64748b; font-size: 12px; }
        .ac-check { display: flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600; color: #1e293b; }
        .ac-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        .ac-video { border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 10px; background: #f8fafc; }
        .ac-video summary { display: flex; align-items: center; gap: 12px; padding: 12px 14px; cursor: pointer; list-style: none; }
        .ac-video summary::-webkit-details-marker { display: none; }
        .ac-video-num { flex: 0 0 30px; height: 30px; border-radius: 8px; background: #dbeafe; color: #1d4ed8; display: grid; place-items: center; font-weight: 800; font-size: 12.5px; }
        .ac-video-title { flex: 1; font-size: 13.5px; font-weight: 600; color: #0f172a; min-width: 0; overflow-wrap: anywhere; }
        .ac-video form { padding: 4px 14px 14px; }
        .ac-table-wrap { overflow-x: auto; }
        .ac-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .ac-table th { text-align: left; font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; color: #64748b; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        .ac-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; color: #1e293b; vertical-align: top; }
        @media (max-width: 700px) { .ac-form-grid { grid-template-columns: 1fr; } .ac-card { padding: 16px; } }
    </style>
@endpush
