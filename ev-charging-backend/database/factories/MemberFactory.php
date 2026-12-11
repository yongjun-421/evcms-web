<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MemberFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            // Use the Faker library to generate realistic fake names and unique email addresses.
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone_no' => $this->malaysianPhoneNumber(),
            'password' => static::$password ??= Hash::make('password'),
            'refer_code' => Str::upper(Str::random(8)),
            'status' => fake()->randomElement(['active', 'inactive']),
        ];

        
    }

    private function malaysianPhoneNumber(): string
    {
        $prefixes = [
            '6010',
            '6011',
            '6012',
            '6013',
            '6014',
            '6016',
            '6017',
            '6018',
            '6019',
            '6015' 
        ];

        // Randomly select a prefix.
        $prefix = $prefixes[array_rand($prefixes)];

        // Determine the remaining length of the number based on the prefix.
        if (in_array($prefix, ['011', '015'])) {
            $length = 8;
        } else {
            $length = 7;
        }

        // Generate the random numeric suffix.
        //`fake()->unique()->numerify()` ensures that every number string we generate is unique.
        $suffix = fake()->unique()->numerify(str_repeat('#', $length));

        // Combine the prefix and suffix to return the full phone number.
        return $prefix . $suffix;
    }
}
