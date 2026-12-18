<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Plan;


class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Plan::insert([

            // Car Plan
            [
                'category' => 'car',
                'title' => 'Plan Premium Test Teórico de Coche',
                'title_en' => 'Car Theory Test Premium',
                'subtitle' => 'Domina tu preparación para el examen teórico de coche',
                'subtitle_en' => 'Master your car driving theory preparation',
                'description' => 'Desbloquea cuestionarios ilimitados de teoría de coche, preguntas reales estilo examen, explicaciones detalladas, seguimiento de progreso y simulacros para ayudarte a aprobar tu examen teórico con confianza.',
                'description_en' => 'Unlock unlimited car theory practice quizzes, real exam-style questions, detailed explanations, progress tracking, and mock tests to help you pass your driving theory exam with confidence.',
                'amount' => '9.99',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // Motorcycle Plan
            [
                'category' => 'motorcycle',
                'title' => 'Plan Premium Test Teórico de Motocicleta',
                'title_en' => 'Motorcycle Theory Test Premium',
                'subtitle' => 'Preparación completa para los exámenes teóricos de motocicleta',
                'subtitle_en' => 'Complete preparation for motorcycle theory exams',
                'description' => 'Obtén acceso a cuestionarios premium de teoría de motocicleta, exámenes simulados cronometrados, preguntas por categoría y análisis avanzado de rendimiento diseñado para mejorar tu preparación.',
                'description_en' => 'Get access to premium motorcycle theory quizzes, timed mock exams, category-wise questions, and advanced performance analysis designed to improve your motorcycle test preparation.',
                'amount' => '9.99',
                'created_at' => now(),
                'updated_at' => now(),
            ],

        ]);
    }
}
