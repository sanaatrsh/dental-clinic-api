/**
 * Dental Clinic API — TypeScript type definitions.
 *
 * Mirrors public/docs/openapi.json. Use these for editor autocompletion and to
 * let an AI agent generate type-safe frontend code. Pair with api-client.js.
 */

export type Currency = 'SYP' | 'USD' | 'EUR';
export type Gender = 'male' | 'female';
export type HealthStatus = 'healthy' | 'sick';
export type Disease =
  | 'diabetes' | 'heart' | 'pressure' | 'surgery' | 'allergy' | 'bleeding'
  | 'osteoporosis' | 'thyroid' | 'kidney' | 'liver' | 'asthma' | 'pregnancy'
  | 'cancer' | 'other';
export type ToothState =
  | 'healthy' | 'caries' | 'filled' | 'crown' | 'extracted'
  | 'bridge' | 'implant' | 'rct' | 'missing';
export type AppointmentStatus = 'pending' | 'completed' | 'cancelled';
export type PlanStepStatus = 'pending' | 'done' | 'cancelled';
export type Theme = 'light' | 'dark';

/** FDI numbers: 11-18, 21-28, 31-38, 41-48. */
export type ToothNumber = number;

export interface User {
  id: number;
  name: string;
  email: string;
}

export interface LoginResponse {
  token: string;
  user: User;
}

export interface CurrencyBucket {
  total: number;
  paid: number;
  remaining: number;
}

/** Per-currency rollup, e.g. { SYP: {...}, USD: {...} }. Read-only/computed. */
export type CurrencyTotals = Record<Currency, CurrencyBucket>;

export interface Patient {
  id: number;
  legacy_id: number | null;
  firstname: string;
  fathername: string;
  lastname: string | null;
  full_name: string;
  gender: Gender | null;
  age: number | null;
  phone: string;
  address: string | null;
  notes: string | null;
  health_status: HealthStatus | null;
  disease: Disease | null;
  surgery: boolean;
  disease_notes: string | null;
  currency: Currency;
  /** Present on the `show` endpoint (and after create/update). */
  treatments?: Treatment[];
  payments?: Payment[];
  tooth_records?: ToothRecord[];
  xrays?: Xray[];
  currency_totals?: CurrencyTotals;
  created_at: string;
  updated_at: string;
}

export interface PatientInput {
  firstname: string;
  fathername: string;
  phone: string;
  lastname?: string | null;
  gender?: Gender;
  age?: number;
  address?: string;
  notes?: string;
  health_status?: HealthStatus;
  disease?: Disease;
  surgery?: boolean;
  disease_notes?: string;
  currency?: Currency;
}

export interface Treatment {
  id: number;
  patient_id: number;
  name: string;
  treatment_date: string | null;
  tooth: string | null;
  cost: number;
  paid: number;
  remaining: number;
  currency: Currency;
  notes: string | null;
  has_lab: boolean;
  lab_cost: number;
  lab_paid: number;
  lab_remaining: number;
  lab_currency: Currency;
  lab_details: string | null;
  lab_payments?: LabPayment[];
}

export interface TreatmentInput {
  name: string;
  treatment_date?: string;
  tooth?: string;
  cost?: number;
  paid?: number;
  currency?: Currency;
  notes?: string;
  has_lab?: boolean;
  lab_cost?: number;
  lab_paid?: number;
  lab_currency?: Currency;
  lab_details?: string;
}

export interface Payment {
  id: number;
  patient_id: number;
  treatment_id: number | null;
  amount: number;
  currency: Currency;
  paid_at: string;
  note: string | null;
}

export interface PaymentInput {
  amount: number;
  treatment_id?: number | null;
  currency?: Currency;
  paid_at?: string;
  note?: string;
}

export interface LabPayment {
  id: number;
  treatment_id: number;
  amount: number;
  currency: Currency;
  paid_at: string;
  note: string | null;
}

export interface LabPaymentInput {
  amount: number;
  currency?: Currency;
  paid_at?: string;
  note?: string;
}

export interface ToothRecord {
  id: number;
  patient_id: number;
  tooth_number: ToothNumber;
  state: ToothState;
  state_label: string;
  notes: string | null;
}

export interface ToothRecordInput {
  tooth_number: ToothNumber;
  state: ToothState;
  notes?: string;
}

export interface Appointment {
  id: number;
  patient_id: number;
  patient_name: string;
  type: string;
  appointment_date: string;
  appointment_time: string;
  duration: number;
  notes: string | null;
  status: AppointmentStatus;
  status_label: string;
}

export interface AppointmentInput {
  patient_id: number;
  type: string;
  appointment_date: string;
  appointment_time: string;
  duration?: number;
  notes?: string;
  status?: AppointmentStatus;
}

export interface PlanStep {
  id: number;
  treatment_plan_id: number;
  name: string;
  tooth: string | null;
  step_date: string | null;
  status: PlanStepStatus;
  status_label: string;
  description: string | null;
  position: number;
}

export interface PlanStepInput {
  name: string;
  tooth?: string;
  step_date?: string;
  status?: PlanStepStatus;
  description?: string;
}

export interface TreatmentPlan {
  id: number;
  patient_id: number;
  patient_name: string;
  doctor: string | null;
  diagnosis: string | null;
  instructions: string | null;
  total_cost: number;
  currency: Currency;
  duration: string | null;
  plan_date: string;
  steps?: PlanStep[];
}

export interface TreatmentPlanInput {
  patient_id: number;
  plan_date: string;
  doctor?: string;
  diagnosis?: string;
  instructions?: string;
  total_cost?: number;
  currency?: Currency;
  duration?: string;
  steps?: PlanStepInput[];
}

export interface Settings {
  clinic_name: string | null;
  doctor_email: string | null;
  theme: Theme;
}

export interface AnalyticsSummary {
  totals: { patients: number; treatments: number; appointments: number };
  revenue_by_month: Array<{ month: string; currency: Currency; total: number }>;
  new_patients_by_month: Array<{ month: string; count: number }>;
  treatments_by_type: Array<{ name: string; count: number }>;
  gender_split: { male: number; female: number };
  pending_payments: Array<{
    patient_id: number;
    name: string;
    phone: string;
    currency_totals: CurrencyTotals;
  }>;
}

export interface ImportResult {
  message: string;
  imported: {
    patients: number;
    treatments: number;
    payments: number;
    lab_payments: number;
    tooth_records: number;
    xrays: number;
    appointments: number;
    treatment_plans: number;
  };
}

/** Envelopes. */
export interface Wrapped<T> { data: T; }
export interface Paginated<T> {
  data: T[];
  links: { first: string | null; last: string | null; prev: string | null; next: string | null };
  meta: {
    current_page: number; from: number | null; last_page: number;
    path: string; per_page: number; to: number | null; total: number;
  };
}

export interface ValidationErrorBody {
  message: string;
  errors: Record<string, string[]>;
}
