<?php

namespace Database\Seeders;

use App\Models\CalendarPeriod;
use Illuminate\Database\Seeder;

class CalendarPeriodSeeder extends Seeder
{
    /**
     * Run the database seeds for available and unavailable studio calendar periods.
     */
    public function run(): void
    {
        CalendarPeriod::truncate();

        $periods = [
            // September 2026 trailing days
            ['date' => '2026-09-27', 'title' => 'Open Morning Slot', 'start_time' => '10:00 AM', 'end_time' => '11:00 AM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Maternity natural light slot'],
            ['date' => '2026-09-27', 'title' => 'Midday Session', 'start_time' => '12:00 PM', 'end_time' => '01:00 PM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Studio Bay 1'],
            ['date' => '2026-09-27', 'title' => 'Afternoon Block', 'start_time' => '03:00 PM', 'end_time' => '04:30 PM', 'status' => 'available', 'type' => 'weddings', 'notes' => 'Engagement portrait consultations'],
            ['date' => '2026-09-28', 'title' => 'Morning Commercial Slot', 'start_time' => '09:00 AM', 'end_time' => '10:00 AM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Product / catalog lighting'],
            ['date' => '2026-09-28', 'title' => 'Studio Closed', 'start_time' => '02:00 PM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio maintenance and gear calibration'],
            ['date' => '2026-09-29', 'title' => 'Open Event Slot', 'start_time' => '11:00 AM', 'end_time' => '12:00 PM', 'status' => 'available', 'type' => 'events', 'notes' => 'Pre-event briefing'],
            ['date' => '2026-09-29', 'title' => 'Late Afternoon Slot', 'start_time' => '04:00 PM', 'end_time' => '05:00 PM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Sunset glow window'],
            ['date' => '2026-09-30', 'title' => 'Commercial Shoot Window', 'start_time' => '09:00 AM', 'end_time' => '12:00 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Commercial editorial half-day'],
            ['date' => '2026-09-30', 'title' => 'Studio Closed', 'start_time' => '03:00 PM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Deep cleaning and equipment overhaul'],

            // October 2026 Week 1
            ['date' => '2026-10-01', 'title' => 'Morning Newborn Slot', 'start_time' => '09:00 AM', 'end_time' => '10:00 AM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Warm temperature room prep'],
            ['date' => '2026-10-01', 'title' => 'Midday Maternity Window', 'start_time' => '11:00 AM', 'end_time' => '12:00 PM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Silk drapes backdrop set'],
            ['date' => '2026-10-01', 'title' => 'Studio Closed', 'start_time' => '03:00 PM', 'end_time' => '04:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio darkroom processing'],
            ['date' => '2026-10-01', 'title' => 'Late Consultation', 'start_time' => '04:00 PM', 'end_time' => '05:00 PM', 'status' => 'available', 'type' => 'weddings', 'notes' => 'Wedding moodboard meeting'],
            ['date' => '2026-10-03', 'title' => 'Midday Window', 'start_time' => '12:00 PM', 'end_time' => '02:30 PM', 'status' => 'available', 'type' => 'events', 'notes' => 'Corporate team shoots'],

            // October 2026 Week 2
            ['date' => '2026-10-04', 'title' => 'Early Morning Maternity', 'start_time' => '09:00 AM', 'end_time' => '10:00 AM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Soft diffused lighting'],
            ['date' => '2026-10-05', 'title' => 'Full Day Event Window', 'start_time' => '09:00 AM', 'end_time' => '05:00 PM', 'status' => 'available', 'type' => 'events', 'notes' => 'Open corporate summit coverage'],
            ['date' => '2026-10-06', 'title' => 'Commercial Setup', 'start_time' => '10:00 AM', 'end_time' => '11:00 AM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Executive headshots'],
            ['date' => '2026-10-06', 'title' => 'Afternoon Maternity', 'start_time' => '03:00 PM', 'end_time' => '04:00 PM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Maternity solo session'],
            ['date' => '2026-10-06', 'title' => 'Available Open Block', 'start_time' => '11:00 AM', 'end_time' => '05:00 PM', 'status' => 'available', 'type' => 'general', 'notes' => 'Open studio reservations'],
            ['date' => '2026-10-07', 'title' => 'Afternoon Newborn', 'start_time' => '03:00 PM', 'end_time' => '04:00 PM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Newborn cozy props ready'],
            ['date' => '2026-10-08', 'title' => 'Morning Wedding Consult', 'start_time' => '09:00 AM', 'end_time' => '10:00 AM', 'status' => 'available', 'type' => 'weddings', 'notes' => 'Album review session'],
            ['date' => '2026-10-08', 'title' => 'Afternoon Commercial', 'start_time' => '01:00 PM', 'end_time' => '02:30 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Brand campaign review'],
            ['date' => '2026-10-09', 'title' => 'Evening Sunset Window', 'start_time' => '06:00 PM', 'end_time' => '07:00 PM', 'status' => 'available', 'type' => 'weddings', 'notes' => 'Golden hour slot'],

            // October 2026 Week 3
            ['date' => '2026-10-11', 'title' => 'Studio Closed', 'start_time' => '09:00 AM', 'end_time' => '11:00 AM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Electrical inspection and backdrop rig servicing'],
            ['date' => '2026-10-12', 'title' => 'Studio Closed', 'start_time' => '10:30 AM', 'end_time' => '04:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio maintenance, floor repaint & gear calibration'],
            ['date' => '2026-10-13', 'title' => 'Newborn Session', 'start_time' => '10:00 AM', 'end_time' => '11:00 AM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Gentle beanbag newborn posing'],
            ['date' => '2026-10-13', 'title' => 'Afternoon Maternity', 'start_time' => '02:00 PM', 'end_time' => '03:00 PM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Studio natural light bay'],
            ['date' => '2026-10-14', 'title' => 'Studio Closed', 'start_time' => '09:00 AM', 'end_time' => '02:30 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Offsite commercial production shoot'],
            ['date' => '2026-10-14', 'title' => 'Event Debrief', 'start_time' => '03:00 PM', 'end_time' => '04:30 PM', 'status' => 'available', 'type' => 'events', 'notes' => 'Post-gala preview'],
            ['date' => '2026-10-15', 'title' => 'Afternoon Commercial', 'start_time' => '01:00 PM', 'end_time' => '02:00 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Jewelry macro studio lighting'],
            ['date' => '2026-10-16', 'title' => 'Morning Commercial Window', 'start_time' => '10:00 AM', 'end_time' => '11:30 AM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Architectural studio setup'],
            ['date' => '2026-10-16', 'title' => 'Studio Closed', 'start_time' => '10:00 AM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Private studio lockdown / VIP fitting'],

            // October 2026 Week 4
            ['date' => '2026-10-18', 'title' => 'Morning Maternity', 'start_time' => '09:00 AM', 'end_time' => '10:30 AM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Floral install session'],
            ['date' => '2026-10-18', 'title' => 'Studio Closed', 'start_time' => '10:00 AM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Sunday darkroom printing day'],
            ['date' => '2026-10-19', 'title' => 'Midday Newborn Slot', 'start_time' => '01:00 PM', 'end_time' => '02:30 PM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Sibling + baby portraits'],
            ['date' => '2026-10-19', 'title' => 'Morning Event Planning', 'start_time' => '10:00 AM', 'end_time' => '11:00 AM', 'status' => 'available', 'type' => 'events', 'notes' => 'Conference run of show consultation'],
            ['date' => '2026-10-20', 'title' => 'Studio Closed', 'start_time' => '09:00 AM', 'end_time' => '02:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio maintenance & sound insulation tune'],
            ['date' => '2026-10-20', 'title' => 'Afternoon Commercial', 'start_time' => '03:00 PM', 'end_time' => '04:00 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Fashion lookbook check'],
            ['date' => '2026-10-21', 'title' => 'Morning Maternity', 'start_time' => '09:00 AM', 'end_time' => '10:00 AM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Sunrise maternity window'],
            ['date' => '2026-10-21', 'title' => 'Afternoon Wedding Consult', 'start_time' => '02:00 PM', 'end_time' => '03:30 PM', 'status' => 'available', 'type' => 'weddings', 'notes' => 'Bridal party schedule planning'],
            ['date' => '2026-10-21', 'title' => 'Studio Closed', 'start_time' => '10:00 AM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio ventilation filters upgrade'],
            ['date' => '2026-10-22', 'title' => 'Morning Newborn Session', 'start_time' => '10:00 AM', 'end_time' => '11:30 AM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Swaddle wrap collection demo'],
            ['date' => '2026-10-22', 'title' => 'Afternoon Event Prep', 'start_time' => '01:00 PM', 'end_time' => '02:00 PM', 'status' => 'available', 'type' => 'events', 'notes' => 'Sound & strobe test'],
            ['date' => '2026-10-23', 'title' => 'Studio Closed', 'start_time' => '09:00 AM', 'end_time' => '02:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Lenses optical recalibration'],
            ['date' => '2026-10-23', 'title' => 'Afternoon Commercial Window', 'start_time' => '03:00 PM', 'end_time' => '04:30 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Studio Bay 1 product run'],
            ['date' => '2026-10-24', 'title' => 'Afternoon Maternity', 'start_time' => '02:00 PM', 'end_time' => '03:00 PM', 'status' => 'available', 'type' => 'maternity', 'notes' => 'Couple & pregnancy shoot'],

            // October 2026 Week 5
            ['date' => '2026-10-25', 'title' => 'Studio Closed', 'start_time' => '10:00 AM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio deep clean and cyclorama wall repaint'],
            ['date' => '2026-10-26', 'title' => 'Full Day Commercial Production', 'start_time' => '09:00 AM', 'end_time' => '05:00 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Brand campaign master booking'],
            ['date' => '2026-10-27', 'title' => 'Studio Closed', 'start_time' => '09:00 AM', 'end_time' => '01:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Electrical power balancing'],
            ['date' => '2026-10-27', 'title' => 'Afternoon Newborn', 'start_time' => '02:00 PM', 'end_time' => '03:00 PM', 'status' => 'available', 'type' => 'new born', 'notes' => 'Studio warm bay'],
            ['date' => '2026-10-28', 'title' => 'All Day Wedding Suite Window', 'start_time' => '09:00 AM', 'end_time' => '05:30 PM', 'status' => 'available', 'type' => 'weddings', 'notes' => 'Full day wedding pre-production'],
            ['date' => '2026-10-29', 'title' => 'Studio Closed', 'start_time' => '10:00 AM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Studio hardware & network server maintenance'],
            ['date' => '2026-10-30', 'title' => 'Morning Event Slot', 'start_time' => '09:00 AM', 'end_time' => '10:00 AM', 'status' => 'available', 'type' => 'events', 'notes' => 'Stage mic & photo timing check'],
            ['date' => '2026-10-30', 'title' => 'Studio Closed', 'start_time' => '10:00 AM', 'end_time' => '05:00 PM', 'status' => 'unavailable', 'type' => 'general', 'notes' => 'Pre-holiday prep and equipment audit'],
            ['date' => '2026-10-31', 'title' => 'Halloween / Gala Commercial', 'start_time' => '09:00 AM', 'end_time' => '05:00 PM', 'status' => 'available', 'type' => 'commercial', 'notes' => 'Special seasonal production window'],
        ];

        foreach ($periods as $p) {
            CalendarPeriod::create($p);
        }
    }
}

