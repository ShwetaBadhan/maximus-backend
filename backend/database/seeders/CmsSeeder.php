<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\WebsitePage;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['site_name', 'Maximus', 'general', 'string'],
            ['site_tagline', 'Connecting exceptional talent with outstanding opportunities.', 'general', 'string'],
            ['logo', null, 'general', 'image'],
            ['favicon', null, 'general', 'image'],
            ['contact_email', 'info@maximus.test', 'contact', 'string'],
            ['contact_phone', '+971 4 000 0000', 'contact', 'string'],
            ['contact_address', 'Business Bay, Dubai, United Arab Emirates', 'contact', 'text'],
            ['map_embed', null, 'contact', 'text'],
            ['social_facebook', null, 'social', 'string'],
            ['social_linkedin', null, 'social', 'string'],
            ['social_instagram', null, 'social', 'string'],
            ['social_x', null, 'social', 'string'],
            ['footer_text', 'Maximus recruitment portal. All rights reserved.', 'general', 'text'],
            ['ga4_measurement_id', null, 'analytics', 'string'],
            ['gtm_container_id', null, 'analytics', 'string'],
            ['cookie_consent_enabled', '1', 'analytics', 'boolean'],
            ['cv_max_size_mb', '5', 'jobs', 'string'],
            ['job_alert_digest_enabled', '1', 'jobs', 'boolean'],
        ];

        foreach ($settings as [$key, $value, $group, $type]) {
            SiteSetting::updateOrCreate(
                ['setting_key' => $key],
                ['value' => $value, 'group_name' => $group, 'type' => $type]
            );
        }

        $pages = [
            [
                'slug' => 'about-us',
                'title' => 'About Maximus',
                'content' => '<h2>Who we are</h2><p>Maximus is a modern recruitment portal connecting candidates with carefully selected opportunities across industries.</p><p>Our team works closely with hiring partners to deliver a transparent, efficient application experience.</p>',
            ],
            [
                'slug' => 'services',
                'title' => 'Our Services',
                'content' => '<h2>Recruitment services</h2><ul><li>Permanent and contract placements</li><li>Executive search</li><li>Talent pipeline building</li><li>Interview coordination</li></ul>',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'content' => '<h2>Privacy Policy</h2><p>We collect and process personal data only to deliver recruitment services. You can request access, correction or deletion of your data at any time.</p>',
            ],
            [
                'slug' => 'cookie-policy',
                'title' => 'Cookie Policy',
                'content' => '<h2>Cookie Policy</h2><p>We use essential cookies to operate the portal and optional analytics cookies to improve the experience. You can manage your preferences at any time.</p>',
            ],
            [
                'slug' => 'terms-and-conditions',
                'title' => 'Terms and Conditions',
                'content' => '<h2>Terms and Conditions</h2><p>By using Maximus you agree to provide accurate information and to use the portal lawfully. Accounts that violate these terms may be suspended.</p>',
            ],
        ];

        foreach ($pages as $page) {
            WebsitePage::updateOrCreate(
                ['slug' => $page['slug']],
                $page + [
                    'is_published' => true,
                    'published_at' => now(),
                ]
            );
        }

        $sections = [
            [
                'section_key' => 'hero',
                'title' => 'Find your next career move',
                'subtitle' => 'Explore curated roles from trusted employers and apply in minutes.',
                'cta_label' => 'Browse Jobs',
                'cta_url' => '/jobs',
                'sort_order' => 1,
            ],
            [
                'section_key' => 'services_intro',
                'title' => 'Recruitment made simple',
                'subtitle' => 'From discovery to offer, we support candidates and hiring teams at every step.',
                'sort_order' => 2,
            ],
            [
                'section_key' => 'why_choose_us',
                'title' => 'Why choose Maximus',
                'content' => [
                    'items' => [
                        ['title' => 'Verified employers', 'text' => 'Every role is reviewed before it goes live.'],
                        ['title' => 'Transparent process', 'text' => 'Track your application status in real time.'],
                        ['title' => 'Career support', 'text' => 'Interview guidance and feedback that helps you grow.'],
                    ],
                ],
                'sort_order' => 3,
            ],
            [
                'section_key' => 'benefits',
                'title' => 'Built for candidates',
                'content' => [
                    'items' => [
                        ['title' => 'One profile', 'text' => 'Apply to multiple roles with a single profile and CV.'],
                        ['title' => 'Job alerts', 'text' => 'Get matched opportunities delivered to your inbox.'],
                        ['title' => 'Private by default', 'text' => 'Your CV is only shared with roles you apply to.'],
                    ],
                ],
                'sort_order' => 4,
            ],
            [
                'section_key' => 'career_cta',
                'title' => 'Ready to take the next step?',
                'subtitle' => 'Create your free candidate account and start applying today.',
                'cta_label' => 'Create Account',
                'cta_url' => '/register',
                'sort_order' => 5,
            ],
            [
                'section_key' => 'contact_cta',
                'title' => 'Need help hiring?',
                'subtitle' => 'Talk to our recruitment team about your next role.',
                'cta_label' => 'Contact Us',
                'cta_url' => '/contact',
                'sort_order' => 6,
            ],
            [
                'section_key' => 'footer',
                'title' => null,
                'subtitle' => null,
                'sort_order' => 7,
            ],
        ];

        foreach ($sections as $section) {
            HomepageSection::updateOrCreate(
                ['section_key' => $section['section_key']],
                $section + ['is_active' => true]
            );
        }

        $faqs = [
            ['How do I apply for a job?', 'Create a candidate account, complete your profile, upload your CV, then open any job and click Apply.', 'candidates', 1],
            ['Is my CV visible to all employers?', 'No. Your CV is only shared with the hiring team of the roles you apply to.', 'privacy', 2],
            ['Can I withdraw an application?', 'Yes, you can withdraw an application from your dashboard before a final decision is made.', 'applications', 3],
        ];

        foreach ($faqs as [$question, $answer, $group, $order]) {
            Faq::updateOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'group_name' => $group, 'sort_order' => $order, 'is_active' => true]
            );
        }

        $testimonials = [
            [
                'author_name' => 'Amina Yusuf',
                'author_role' => 'Product Designer',
                'company' => 'Northwind',
                'quote' => 'The process was clear from start to finish. I always knew where my application stood.',
                'rating' => 5,
                'sort_order' => 1,
            ],
            [
                'author_name' => 'Daniel Kim',
                'author_role' => 'Software Engineer',
                'company' => 'Vertex Labs',
                'quote' => 'I found a role that matched my skills and the team supported me through every interview.',
                'rating' => 5,
                'sort_order' => 2,
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(
                ['author_name' => $testimonial['author_name']],
                $testimonial + ['is_active' => true]
            );
        }

        $team = [
            ['name' => 'Sara Ahmed', 'designation' => 'Head of Recruitment', 'sort_order' => 1],
            ['name' => 'Omar Haddad', 'designation' => 'Talent Partner', 'sort_order' => 2],
        ];

        foreach ($team as $member) {
            TeamMember::updateOrCreate(
                ['name' => $member['name']],
                $member + ['is_active' => true]
            );
        }
    }
}
