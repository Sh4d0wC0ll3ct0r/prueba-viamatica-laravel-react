<?php

namespace Database\Factories;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Persona> */
class PersonaFactory extends Factory
{
    protected $model = Persona::class;

    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName().' '.fake()->firstName(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'identificacion' => self::identificacionValida(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-70 years', '-18 years')->format('Y-m-d'),
        ];
    }

    /** 10 digitos sin cuatro iguales consecutivos y unicos en la ejecucion. */
    public static function identificacionValida(): string
    {
        do {
            $id = fake()->unique()->numerify('##########');
        } while (preg_match('/(\d)\1{3}/', $id));

        return $id;
    }
}
