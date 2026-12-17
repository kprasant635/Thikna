<?php

/*
|--------------------------------------------------------------------------
| SKOPX Company Details
|--------------------------------------------------------------------------
|
| Public contact details, offices and the employee designation structure
| shown on the homepage, footer and contact pages. Values marked
| "client to confirm" are placeholders until SKOPX supplies the final copy.
|
*/

$supportPhone = preg_replace('/\D/', '', (string) (env('SKOPX_SUPPORT_PHONE') ?: '9876543210'));

return [

    'website' => env('SKOPX_WEBSITE') ?: 'www.skopx.in',

    'email' => env('SKOPX_SUPPORT_EMAIL') ?: 'support@skop-x.in',

    // Client to confirm: the new support mobile number (10 digits, no +91).
    'phone' => $supportPhone,

    'phone_display' => strlen($supportPhone) === 10
        ? '+91 '.substr($supportPhone, 0, 5).' '.substr($supportPhone, 5)
        : $supportPhone,

    'whatsapp' => preg_replace('/\D/', '', (string) (env('SKOPX_WHATSAPP') ?: $supportPhone)),

    // Where the footer QR code sends people: "register" or "contact".
    'qr_destination' => env('SKOPX_QR_DESTINATION') ?: 'register',

    /*
    | Full postal addresses will be supplied by the client. Until then only the
    | city and state are shown.
    */
    'offices' => [
        [
            'label' => 'Head Office',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'address' => env('SKOPX_HEAD_OFFICE_ADDRESS'),
        ],
        [
            'label' => 'Branch Office',
            'city' => 'Bhubaneswar',
            'state' => 'Odisha',
            'address' => env('SKOPX_BRANCH_OFFICE_ADDRESS'),
        ],
    ],

    /*
    | 7 Level Growth Structure (client salary chart). Every member places up to
    | 10 people directly under them, so level N is complete when N rows below
    | the member hold 10^N active members. Salary is per month.
    */
    'salary_levels' => [
        ['level' => 1, 'title' => 'Junior Executive', 'short' => 'JE', 'members' => 10, 'salary' => 1000, 'color' => '#1e3a8a'],
        ['level' => 2, 'title' => 'Senior Executive', 'short' => 'SE', 'members' => 100, 'salary' => 2000, 'color' => '#6d28d9'],
        ['level' => 3, 'title' => 'Assistant Manager', 'short' => 'AM', 'members' => 1000, 'salary' => 10000, 'color' => '#1d4ed8'],
        ['level' => 4, 'title' => 'Deputy Manager', 'short' => 'DM', 'members' => 10000, 'salary' => 50000, 'color' => '#15803d'],
        ['level' => 5, 'title' => 'Manager', 'short' => 'M', 'members' => 100000, 'salary' => 200000, 'color' => '#ca8a04'],
        ['level' => 6, 'title' => 'Chief Operational Officer', 'short' => 'COO', 'members' => 1000000, 'salary' => 1000000, 'color' => '#ea580c'],
        ['level' => 7, 'title' => 'Chief Executive Officer', 'short' => 'CEO', 'members' => 10000000, 'salary' => 5000000, 'color' => '#b91c1c'],
    ],

    /*
    | SKOPX Certified Course categories shown on "Explore SKOPX Courses".
    | Each course's product category must match one of these names; anything
    | else is grouped under "And More".
    */
    'course_categories' => [
        ['name' => 'Zumba & Yoga', 'icon' => '🧘', 'from' => '#f472b6', 'to' => '#db2777'],
        ['name' => 'Education', 'icon' => '📚', 'from' => '#60a5fa', 'to' => '#2563eb'],
        ['name' => 'Finance & Economy', 'icon' => '📈', 'from' => '#34d399', 'to' => '#059669'],
        ['name' => 'Law & Legal Awareness', 'icon' => '⚖️', 'from' => '#94a3b8', 'to' => '#334155'],
        ['name' => 'Relationships & Lifestyle', 'icon' => '💞', 'from' => '#fb7185', 'to' => '#be123c'],
        ['name' => 'Stories & Entertainment', 'icon' => '🎬', 'from' => '#a78bfa', 'to' => '#6d28d9'],
        ['name' => 'Tourism & Travel', 'icon' => '✈️', 'from' => '#38bdf8', 'to' => '#0369a1'],
        ['name' => 'Cooking & Food', 'icon' => '🍲', 'from' => '#fb923c', 'to' => '#c2410c'],
        ['name' => 'Skill Development', 'icon' => '🛠️', 'from' => '#facc15', 'to' => '#ca8a04'],
        ['name' => 'And More', 'icon' => '✨', 'from' => '#2dd4bf', 'to' => '#0f766e'],
    ],

];
