<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    public function definition(): array
    {
        $faker = fake('ja_JP');

        return [
            'category_id' => Category::inRandomOrder()->value('id') ?? Category::factory(),
            'first_name' => $faker->lastName(),
            'last_name' => $faker->firstName(),
            'gender' => $faker->numberBetween(1, 3),
            'email' => $faker->safeEmail(),
            'tel' => $faker->numerify('0##########'),
            'address' => $faker->prefecture().$faker->city().$faker->streetAddress(),
            'building' => $faker->optional()->numerify('コーポ千駄ヶ谷###号室'),
            'detail' => $faker->realText(100),
        ];
    }
}
