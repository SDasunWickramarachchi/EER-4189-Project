<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use App\Models\Service;
use App\Models\Package;
use App\Models\PortfolioItem;
use App\Models\Testimonial;
use App\Models\Enquiry;
use App\Models\Booking;
use App\Models\AvailabilityPeriod;
use App\Models\Notification;

class PhotographyWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create photography services

        $weddingService = Service::updateOrCreate(
            ['slug' => 'wedding-photography'],
            [
                'name' => 'Wedding Photography',
                'description' => 'Professional wedding photography services.',
                'image' => 'images/services/wedding.jpg',
                'starting_price' => 25000,
                'duration' => '4 hours',
                'status' => 'active',
            ]
        );

        $portraitService = Service::updateOrCreate(
            ['slug' => 'portrait-photography'],
            [
                'name' => 'Portrait Photography',
                'description' => 'Professional individual and family portraits.',
                'image' => 'images/services/portrait.jpg',
                'starting_price' => 10000,
                'duration' => '1 hour',
                'status' => 'active',
            ]
        );


        // 2. Create photography packages

        Package::updateOrCreate(
            ['slug' => 'wedding-basic'],
            [
                'name' => 'Basic Wedding Package',
                'service_id' => $weddingService->getKey(),
                'description' => 'A basic wedding photography package.',
                'price' => 25000,
                'duration' => '4 hours',
                'features' => [
                    'One professional photographer',
                    'Edited photographs',
                    'Digital photo delivery',
                ],
                'image' => 'images/packages/wedding-basic.jpg',
                'is_featured' => false,
                'status' => 'active',
            ]
        );

        Package::updateOrCreate(
            ['slug' => 'wedding-premium'],
            [
                'name' => 'Premium Wedding Package',
                'service_id' => $weddingService->getKey(),
                'description' => 'A premium full-day wedding photography package.',
                'price' => 50000,
                'duration' => '8 hours',
                'features' => [
                    'Two professional photographers',
                    'Edited photographs',
                    'Premium wedding album',
                    'Digital photo delivery',
                ],
                'image' => 'images/packages/wedding-premium.jpg',
                'is_featured' => true,
                'status' => 'active',
            ]
        );


        // 3. Create portfolio items

        PortfolioItem::updateOrCreate(
            ['slug' => 'colombo-wedding'],
            [
                'title' => 'Beautiful Colombo Wedding',
                'description' => 'A sample outdoor wedding photography project.',
                'category' => 'Wedding',
                'client_name' => 'Demo Client One',
                'location' => 'Colombo',
                'cover_image' => 'images/portfolio/wedding-cover.jpg',
                'images' => [
                    'images/portfolio/wedding-1.jpg',
                    'images/portfolio/wedding-2.jpg',
                ],
                'project_date' => '2026-10-15',
                'is_featured' => true,
                'status' => 'published',
            ]
        );

        PortfolioItem::updateOrCreate(
            ['slug' => 'family-portrait'],
            [
                'title' => 'Family Portrait Session',
                'description' => 'A sample family portrait photography session.',
                'category' => 'Portrait',
                'client_name' => 'Demo Client Two',
                'location' => 'Negombo',
                'cover_image' => 'images/portfolio/portrait-cover.jpg',
                'images' => [
                    'images/portfolio/portrait-1.jpg',
                    'images/portfolio/portrait-2.jpg',
                ],
                'project_date' => '2026-10-20',
                'is_featured' => false,
                'status' => 'published',
            ]
        );


        // 4. Create testimonials

        Testimonial::updateOrCreate(
            ['customer_email' => 'customer1@example.com'],
            [
                'customer_name' => 'Demo Customer One',
                'rating' => 5,
                'message' => 'Excellent photography service. We loved the photos!',
                'status' => 'approved',
            ]
        );

        Testimonial::updateOrCreate(
            ['customer_email' => 'customer2@example.com'],
            [
                'customer_name' => 'Demo Customer Two',
                'rating' => 4,
                'message' => 'Great experience and beautiful photographs.',
                'status' => 'pending',
            ]
        );


        // 5. Create a sample enquiry

        Enquiry::updateOrCreate(
            [
                'email' => 'demo.customer@example.com',
                'subject' => 'Wedding Photography Enquiry',
            ],
            [
                'name' => 'Demo Customer',
                'phone' => '0770000000',
                'message' => 'I would like to know more about your wedding packages.',
                'status' => 'new',
            ]
        );


        // 6. Create a sample booking

        Booking::updateOrCreate(
            [
                'customer_email' => 'booking@example.com',
                'booking_date' => '2026-11-20',
                'booking_time' => '09:00',
            ],
            [
                'customer_name' => 'Demo Booking Customer',
                'customer_phone' => '0710000000',
                'service_name' => 'Wedding Photography',
                'package_name' => 'Basic Wedding Package',
                'location' => 'Colombo',
                'special_requests' => 'Sample booking for testing.',
                'status' => 'pending',
            ]
        );


        // 7. Create sample availability periods

        AvailabilityPeriod::updateOrCreate(
            [
                'date' => '2026-11-15',
                'start_time' => '09:00',
            ],
            [
                'end_time' => '12:00',
                'is_available' => true,
                'notes' => 'Available for photography sessions.',
            ]
        );

        AvailabilityPeriod::updateOrCreate(
            [
                'date' => '2026-11-16',
                'start_time' => '13:00',
            ],
            [
                'end_time' => '17:00',
                'is_available' => true,
                'notes' => 'Available for afternoon sessions.',
            ]
        );


        // 8. Create a sample notification

        Notification::updateOrCreate(
            [
                'title' => 'New Demo Booking',
                'type' => 'booking',
            ],
            [
                'user_id' => null,
                'message' => 'A new sample booking has been received.',
                'data' => [
                    'booking_reference' => 'DEMO-BOOKING-001',
                ],
                'is_read' => false,
                'read_at' => null,
            ]
        );

    }
}