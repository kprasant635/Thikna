<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1 homepage: slide 2 becomes a set of category-wise promotional
     * banners and slide 3 becomes the employment slide.
     */
    public function up(): void
    {
        Schema::table('landing_sliders', function (Blueprint $table) {
            $table->string('category', 40)->nullable()->after('eyebrow')->index();
            $table->string('image')->nullable()->change();
        });

        DB::table('landing_sliders')->where('title', 'Learn, Network & Grow Together')->delete();

        DB::table('landing_sliders')->where('title', 'Unlock High-Income Skills')->update([
            'title' => 'Unlock High Salary Job Opportunities',
            'eyebrow' => 'SKOPX EMPLOYMENT',
            'category' => 'employment',
            'description' => 'Join SKOPX as an employee and grow with a clear salary and designation structure, training and development, career promotion and 24×7 employee support.',
            'button_text' => 'Register Now',
            'button_url' => '/register',
            'order' => 100,
            'updated_at' => now(),
        ]);

        $banners = [
            ['courses', 'SKOPX Certified Courses', 'Learn practical, job-ready skills through guided video courses and earn a SKOPX certificate.', 'Explore Courses', '/course-catalog'],
            ['courses', 'Learn Anytime, Anywhere', 'Study at your own pace on mobile or desktop with lessons designed by industry trainers.', 'Start Learning', '/course-catalog'],
            ['courses', 'Skills That Employers Value', 'Communication, digital and workplace skills that prepare you for your first role at SKOPX.', 'View Courses', '/course-catalog'],
            ['company_benefits', 'Why Work With SKOPX?', 'A growing company with transparent policies, a professional work culture and long-term career paths.', 'Know More', '/company-info'],
            ['company_benefits', 'A Trusted Company to Grow With', 'Registered offices in Bengaluru and Bhubaneswar supporting employees across India.', 'About SKOPX', '/company-info'],
            ['company_benefits', 'Recognition for Every Achievement', 'Performance is recognised with certificates, awards and promotion opportunities.', 'Learn More', '/company-info'],
            ['employment', 'Employment Opportunities Across India', 'Openings for freshers and experienced candidates in multiple departments and locations.', 'Register Now', '/register'],
            ['employment', 'Clear Salary & Designation Structure', 'Know your designation, salary range and the path to your next promotion from day one.', 'Register Now', '/register'],
            ['employment', 'Start Your Career With SKOPX', 'Register, complete your training and take the first step towards becoming a SKOPX employee.', 'Join Now', '/register'],
            ['employee_benefits', '24×7 Employee Support', 'A dedicated support team available round the clock for every employee query.', 'Contact Support', '/contact'],
            ['employee_benefits', 'Career Growth & Promotion', 'Structured performance reviews with regular promotion opportunities to higher designations.', 'Register Now', '/register'],
            ['employee_benefits', 'Employee Welfare Benefits', 'Employee support services, recognition programmes and a safe, respectful workplace.', 'Know More', '/company-info'],
            ['training', 'Training & Development', 'Induction, on-the-job training and skill programmes for every new employee.', 'Register Now', '/register'],
            ['training', 'Professional Development Programmes', 'Leadership, communication and technical training to help you reach your next designation.', 'Register Now', '/register'],
            ['consumer_services', 'SKOPX Consumer Services', 'Reliable everyday services for families and individuals, delivered by trained SKOPX teams.', 'Contact Us', '/contact'],
            ['consumer_services', 'Customer Care You Can Count On', 'Quick help, clear answers and friendly support for every SKOPX customer.', 'Get Help', '/contact'],
        ];

        $order = 2;

        DB::table('landing_sliders')->insert(array_map(function (array $banner) use (&$order): array {
            [$category, $title, $description, $buttonText, $buttonUrl] = $banner;

            return [
                'title' => $title,
                'eyebrow' => null,
                'category' => $category,
                'description' => $description,
                'image' => null,
                'button_text' => $buttonText,
                'button_url' => $buttonUrl,
                'order' => $order++,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }, $banners));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('landing_sliders')->whereNull('image')->delete();

        Schema::table('landing_sliders', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
            $table->string('image')->nullable(false)->change();
        });
    }
};
