<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Question;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@quizapp.com',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Create test user
        User::create([
            'name' => 'Test User',
            'email' => 'user@quizapp.com',
            'password' => Hash::make('user123'),
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        // Seed Car License Questions
        $this->seedCarQuestions();
        
        // Seed Motorcycle License Questions
        $this->seedMotorcycleQuestions();
    }

    private function seedCarQuestions()
    {
        $carQuestions = [
            [
                'question_text' => 'What is the maximum speed limit in residential areas in most states?',
                'options' => ['25 mph', '35 mph', '45 mph', '55 mph'],
                'correct_answer' => 0,
                'explanation' => 'In most residential areas, the speed limit is 25 mph unless otherwise posted. This lower speed helps ensure the safety of pedestrians, especially children.',
                'category' => 'car',
                'is_free' => true,
                'topic' => 'Speed Limits',
                'difficulty' => 'easy',
            ],
            [
                'question_text' => 'When approaching a stop sign, you must:',
                'options' => ['Slow down and proceed with caution', 'Stop only if other vehicles are present', 'Come to a complete stop', 'Honk your horn'],
                'correct_answer' => 2,
                'explanation' => 'You must come to a complete stop at a stop sign, regardless of whether other vehicles are present. Look both ways before proceeding.',
                'category' => 'car',
                'is_free' => true,
                'topic' => 'Traffic Signs',
                'difficulty' => 'easy',
            ],
            [
                'question_text' => 'What does a yellow traffic light mean?',
                'options' => ['Speed up to beat the red light', 'Stop if it is safe to do so', 'Proceed with caution', 'Stop immediately'],
                'correct_answer' => 1,
                'explanation' => 'A yellow traffic light means the light is about to turn red. You should stop if it is safe to do so; otherwise, proceed with caution.',
                'category' => 'car',
                'is_free' => true,
                'topic' => 'Traffic Signals',
                'difficulty' => 'easy',
            ],
            [
                'question_text' => 'You must signal at least how many feet before making a turn?',
                'options' => ['50 feet', '100 feet', '150 feet', '200 feet'],
                'correct_answer' => 1,
                'explanation' => 'You must signal at least 100 feet before making a turn to alert other drivers of your intention.',
                'category' => 'car',
                'is_free' => true,
                'topic' => 'Signaling',
                'difficulty' => 'medium',
            ],
            [
                'question_text' => 'When is it legal to pass another vehicle on the right?',
                'options' => ['Never', 'When the vehicle ahead is making a left turn', 'On any multi-lane highway', 'Only in emergencies'],
                'correct_answer' => 1,
                'explanation' => 'You may pass on the right when the vehicle ahead is making or about to make a left turn, or on a multi-lane highway where passing is safe.',
                'category' => 'car',
                'is_free' => false,
                'topic' => 'Passing',
                'difficulty' => 'medium',
            ],
            [
                'question_text' => 'What should you do if your brakes fail while driving?',
                'options' => ['Pump the brake pedal', 'Use the parking brake', 'Shift to a lower gear', 'All of the above'],
                'correct_answer' => 3,
                'explanation' => 'If your brakes fail, you should pump the brake pedal, shift to a lower gear, and use the parking brake gradually to slow down.',
                'category' => 'car',
                'is_free' => false,
                'topic' => 'Emergency Situations',
                'difficulty' => 'hard',
            ],
            [
                'question_text' => 'What is the proper following distance in good weather conditions?',
                'options' => ['1 second', '2 seconds', '3-4 seconds', '5-6 seconds'],
                'correct_answer' => 2,
                'explanation' => 'The 3-4 second rule helps ensure you have enough time to react and stop safely in good weather conditions.',
                'category' => 'car',
                'is_free' => false,
                'topic' => 'Safe Driving',
                'difficulty' => 'medium',
            ],
            [
                'question_text' => 'When parking uphill with a curb, which way should you turn your wheels?',
                'options' => ['Toward the curb', 'Away from the curb', 'Straight', 'It doesn\'t matter'],
                'correct_answer' => 1,
                'explanation' => 'When parking uphill with a curb, turn your wheels away from the curb so if your car rolls, it will roll into the curb.',
                'category' => 'car',
                'is_free' => false,
                'topic' => 'Parking',
                'difficulty' => 'medium',
            ],
        ];

        foreach ($carQuestions as $index => $question) {
            Question::create(array_merge($question, [
                'is_active' => true,
                'order' => $index + 1,
            ]));
        }
    }

    private function seedMotorcycleQuestions()
    {
        $motorcycleQuestions = [
            [
                'question_text' => 'What is the most important reason for wearing a helmet while riding?',
                'options' => ['To look professional', 'To protect against head injuries', 'It\'s required by law', 'To keep warm'],
                'correct_answer' => 1,
                'explanation' => 'Wearing a helmet is crucial to protect against head injuries, which are the leading cause of death in motorcycle accidents.',
                'category' => 'motorcycle',
                'is_free' => true,
                'topic' => 'Safety Equipment',
                'difficulty' => 'easy',
            ],
            [
                'question_text' => 'When should you use both brakes on a motorcycle?',
                'options' => ['Only in emergencies', 'Only when going downhill', 'For most stops', 'Never'],
                'correct_answer' => 2,
                'explanation' => 'You should use both the front and rear brakes for most stops to achieve maximum stopping power and control.',
                'category' => 'motorcycle',
                'is_free' => true,
                'topic' => 'Braking',
                'difficulty' => 'easy',
            ],
            [
                'question_text' => 'What is the safest position in a lane for a motorcycle?',
                'options' => ['Left third', 'Center third', 'Right third', 'It varies based on conditions'],
                'correct_answer' => 3,
                'explanation' => 'The safest lane position varies depending on road conditions, traffic, and visibility. You should adjust your position as needed.',
                'category' => 'motorcycle',
                'is_free' => true,
                'topic' => 'Lane Position',
                'difficulty' => 'medium',
            ],
            [
                'question_text' => 'How can you increase your visibility to other drivers?',
                'options' => ['Wear bright colored clothing', 'Use your headlight', 'Maintain proper lane position', 'All of the above'],
                'correct_answer' => 3,
                'explanation' => 'All these methods help increase your visibility: bright clothing, using your headlight during the day, and maintaining a visible lane position.',
                'category' => 'motorcycle',
                'is_free' => true,
                'topic' => 'Visibility',
                'difficulty' => 'easy',
            ],
            [
                'question_text' => 'What should you do when riding over obstacles on the road?',
                'options' => ['Speed up', 'Stand slightly on the footpegs', 'Lean forward', 'Apply the brakes'],
                'correct_answer' => 1,
                'explanation' => 'Standing slightly on the footpegs helps absorb shock and maintain control when riding over obstacles.',
                'category' => 'motorcycle',
                'is_free' => false,
                'topic' => 'Riding Techniques',
                'difficulty' => 'medium',
            ],
            [
                'question_text' => 'When making a turn, you should:',
                'options' => ['Look through the turn in the direction you want to go', 'Focus on the road directly in front', 'Look at the center line', 'Watch your speedometer'],
                'correct_answer' => 0,
                'explanation' => 'You should look through the turn in the direction you want to go. Your motorcycle will naturally follow where you look.',
                'category' => 'motorcycle',
                'is_free' => false,
                'topic' => 'Turning',
                'difficulty' => 'medium',
            ],
        ];

        foreach ($motorcycleQuestions as $index => $question) {
            Question::create(array_merge($question, [
                'is_active' => true,
                'order' => $index + 1,
            ]));
        }
    }
}
