import type { MealType } from '@/types/meal-plan';

// =============================================================================
// Glucose Unit Types & Constants
// =============================================================================

// Glucose Unit constants to avoid magic strings
export const GlucoseUnit = {
    MgDl: 'mg/dL',
    MmolL: 'mmol/L',
} as const;

export type GlucoseUnitType = (typeof GlucoseUnit)[keyof typeof GlucoseUnit];

// Conversion factor: mg/dL ÷ 18.0182 = mmol/L
export const MGDL_TO_MMOL_FACTOR = 18.0182;

// Insulin Type constants (matches PHP enum App\Enums\InsulinType)
export const InsulinType = {
    Basal: 'basal',
    Bolus: 'bolus',
    Mixed: 'mixed',
} as const;

export type InsulinTypeValue = (typeof InsulinType)[keyof typeof InsulinType];

// Log Type constants for tabs
export const LogType = {
    Glucose: 'glucose',
    Food: 'food',
    Insulin: 'insulin',
    Meds: 'meds',
    Vitals: 'vitals',
    Exercise: 'exercise',
} as const;

export type LogTypeValue = (typeof LogType)[keyof typeof LogType];

// =============================================================================
// Diabetes Log Entry Types
// =============================================================================

export interface HealthEntry {
    id: number;
    group_id: string | null;
    glucose_value: number | null;
    glucose_reading_type: string | null;
    measured_at: string;
    notes: string | null;
    insulin_units: number | null;
    insulin_type: string | null;
    medication_name: string | null;
    medication_dosage: string | null;
    weight: number | null;
    blood_pressure_systolic: number | null;
    blood_pressure_diastolic: number | null;
    a1c_value: number | null;
    carbs_grams: number | null;
    protein_grams: number | null;
    fat_grams: number | null;
    calories: number | null;
    fiber_grams: number | null;
    exercise_type: string | null;
    exercise_duration_minutes: number | null;
    source: string | null;
    meal_type: MealType | null;
    meal_name?: string | null;
    food_analysis?: FoodBreakdown | null;
    photo_url?: string | null;
    created_at: string;
}

export type NutrientKey = 'calories' | 'carbs' | 'protein' | 'fat' | 'fiber';

export interface FoodBreakdownItem {
    name: string;
    portion: string | null;
    grams?: number | null;
    calories: number;
    protein: number;
    carbs: number;
    fat: number;
    fiber?: number | null;
    provenance: string;
    label_nutrients?: NutrientKey[];
}

export interface FoodBreakdown {
    items: FoodBreakdownItem[];
    confidence: number | null;
    source: string | null;
    nutrition_label?: PrintedNutritionLabel;
}

export interface PrintedNutritionLabel {
    package: { pieces: number | null; count_text: string | null };
    columns: {
        heading_text: string | null;
        flavor: string | null;
        shared_flavors: string[];
        basis_text: string;
        nutrients: Record<NutrientKey, number | null>;
    }[];
}

export interface ReadingType {
    value: string;
    label: string;
}

export interface RecentMedication {
    name: string;
    dosage: string;
    label: string;
}

export interface RecentInsulin {
    units: number;
    type: string;
    label: string;
}

export interface TodaysMeal {
    id: number;
    name: string;
    type: string;
    carbs: number;
    protein?: number;
    fat?: number;
    calories?: number;
    label: string;
}

export interface DailyNutritionGoals {
    calories: number;
    protein: number;
    carbs: number;
    fat: number;
    fiber: number;
}

export type SleepQuality = 1 | 2 | 3;

export type StressLevel = 1 | 2 | 3;

export interface DailyWeight {
    kg: number | null;
    synced: boolean;
    logged: boolean;
}

export interface DailyWellness {
    steps: number;
    step_goal: number;
    sleep_hours: number | null;
    sleep_synced: boolean;
    sleep_quality: SleepQuality | null;
    stress_level: StressLevel | null;
    water_ml: number;
    water_synced_ml: number;
    water_goal_ml: number;
    synced_exercise_minutes: number | null;
}
