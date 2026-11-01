<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Virtual ID Card — {{ $user->name }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            background: #ffffff;
            padding: 20px;
            color: #0a2a66;
        }
        .id-card-wrapper {
            width: 320px;
            margin: 0 auto;
            border: 1px solid #1565d8;
            border-radius: 16px;
            background: #ffffff;
            overflow: hidden;
        }
        .id-header {
            background: #1565d8;
            color: #ffffff;
            padding: 16px 16px 14px;
            text-align: center;
        }
        .id-logo {
            height: 56px;
            width: auto;
        }
        .id-title {
            font-size: 17px;
            font-weight: bold;
            margin-top: 4px;
        }
        .id-layout {
            width: 100%;
            border-collapse: collapse;
        }
        .id-layout td {
            vertical-align: top;
            padding: 14px 8px 16px;
        }
        .id-layout td.photo-cell {
            width: 150px;
            padding-left: 16px;
        }
        .id-layout td.details-cell {
            padding-right: 16px;
        }
        .profile-img {
            width: 134px;
            height: 168px;
            border-radius: 8px;
            border: 2px solid #1565d8;
        }
        .initials-avatar {
            width: 134px;
            height: 168px;
            border-radius: 8px;
            background: #1565d8;
            color: #ffffff;
            font-size: 38px;
            font-weight: bold;
            line-height: 1;
            padding-top: 62px;
            text-align: center;
        }
        .field {
            font-size: 11px;
            margin-bottom: 6px;
            word-wrap: break-word;
        }
        .field-label {
            font-weight: bold;
        }
        .validity {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 6px;
        }
        .id-qr-img {
            width: 88px;
            height: 88px;
        }
    </style>
</head>
<body>

    <div class="id-card-wrapper">
        <div class="id-header">
            <img src="{{ public_path('images/logo2.png') }}" class="id-logo" alt="SKOP-X">
            <div class="id-title">Member ID Card</div>
        </div>

        <table class="id-layout">
            <tr>
                <td class="photo-cell">
                    @if($user->profile_photo && file_exists(storage_path('app/public/' . $user->profile_photo)))
                        <img src="{{ storage_path('app/public/' . $user->profile_photo) }}" class="profile-img" alt="Profile Photo">
                    @else
                        <div class="initials-avatar">{{ $user->initials() }}</div>
                    @endif
                </td>
                <td class="details-cell">
                    <div class="field">
                        <div class="field-label">Name :</div>
                        <div>{{ $user->name }}</div>
                    </div>
                    <div class="field">
                        <div class="field-label">ID No :</div>
                        <div>{{ $user->referral_code ?? ('THK' . str_pad($user->id, 5, '0', STR_PAD_LEFT)) }}</div>
                    </div>
                    <div class="validity">{{ $user->membershipValidityPeriod() }}</div>

                    <!-- Personal QR Code -> Digital Employee Profile -->
                    @if($qrCodeDataUri)
                        <img src="{{ $qrCodeDataUri }}" alt="Scan to view digital employee profile" class="id-qr-img">
                    @endif
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
