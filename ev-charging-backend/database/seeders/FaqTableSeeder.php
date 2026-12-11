<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Faq;
class FaqTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'What types of connectors are supported?',
                'answer' => 'Our platform supports CCS, Type 2, and CHAdeMO connectors. You can filter available stations by connector type in the app.'
            ],
            [
                'question' => 'How long does it take to charge my EV?',
                'answer' => 'Charging time depends on your vehicle battery size and charger type. DC fast chargers provide quicker charging compared to AC chargers.'
            ],
            [
                'question' => 'Is there a penalty for occupying the charger after charging is complete?',
                'answer' => 'Some stations charge idle fees to encourage fair use. Please unplug promptly once your session ends to avoid extra charges.'
            ],
            [
                'question' => 'Can I cancel my reservation?',
                'answer' => 'Yes, you may cancel a reservation through the app. However, some stations may apply a cancellation fee depending on their policy.'
            ],
            [
                'question' => 'How can I pay for my charging session?',
                'answer' => 'Payments can be made through in-app wallet, credit/debit card, or linked payment services depending on your region.'
            ],
            [
                'question' => 'Why is pricing different at each charging station?',
                'answer' => 'Prices vary based on station operator, electricity rates, charger speed, and time-of-day peak usage.'
            ],
            [
                'question' => 'Can I charge my EV in the rain?',
                'answer' => 'Yes, charging stations are designed to operate safely in various weather conditions, including rain.'
            ],
            [
                'question' => 'Why did my charging session stop automatically?',
                'answer' => 'Charging may stop if the vehicle battery is full, cable is unplugged, payment fails, or the station triggers a safety fallback.'
            ],
            [
                'question' => 'How do I report a broken charger?',
                'answer' => 'You can report a charger directly in the app through the Report Issue option on the station’s detail page.'
            ],
            [
                'question' => 'Do charging stations support multiple vehicles at once?',
                'answer' => 'Some stations support multiple connectors, but availability depends on the station configuration.'
            ]
        ];

        foreach ($faqs as $faq) {
            Faq::create($faq);
        }
    }
}
