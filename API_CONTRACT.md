# Dental Clinic API — Integration Contract

> Contract for connecting the **الكنج dental-clinic frontend** to the Laravel backend.
> Written to be consumed by a frontend developer **or an AI coding agent**. Everything
> needed to call every endpoint is here. The machine-readable source of truth is
> [`public/docs/openapi.json`](public/docs/openapi.json) (OpenAPI 3.0); this document
> is the human/agent-facing companion with examples, field mappings, and a drop-in client.

---

## 1. Conventions

| Thing | Value |
|---|---|
| Base URL (local) | `http://localhost:8000` |
| Base URL (prod) | `https://lightsalmon-stingray-139704.hostingersite.com` |
| API prefix | `/api/v1` |
| Format | JSON in, JSON out (UTF-8, supports Arabic) |
| Auth | Bearer token (Laravel Sanctum) |
| Date format | `YYYY-MM-DD` (ISO). Times: `HH:MM` (24h) |
| Money | Each amount carries its own `currency` (`SYP` \| `USD` \| `EUR`) |

**Required headers on every request:**

```
Accept: application/json
Content-Type: application/json          # for POST/PUT/PATCH with a JSON body
Authorization: Bearer <token>           # every endpoint except POST /login
```

> ⚠️ Always send `Accept: application/json`. Without it, validation/auth failures may
> redirect (302) instead of returning JSON 401/422.

**Response envelopes:**
- Single resource → `{ "data": { ... } }`
- Collection (non-paginated) → `{ "data": [ ... ] }`
- Paginated list → `{ "data": [ ... ], "links": {...}, "meta": {...} }`
- Delete → `204 No Content` (empty body)

---

## 2. Authentication flow

1. `POST /api/v1/login` with `{ email, password }` → returns `{ token, user }`.
2. Store `token` (e.g. `localStorage`), send it as `Authorization: Bearer <token>` on all later calls.
3. `POST /api/v1/logout` revokes the current token. `GET /api/v1/me` returns the current user.

**Default seeded account:** `admin@dental.clinic` / `password` (change it in production).

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@dental.clinic","password":"password"}'
# → { "token": "1|xxxx: ...", "user": { "id":1, "name":"...", "email":"..." } }
```

**Failure modes:**
- Wrong credentials → `422` with `errors.email`.
- Missing/expired token on a protected route → `401 { "message": "Unauthenticated." }`.

---

## 3. Enums (allowed values)

Send the **value** (left column). Arabic labels are returned by the API where relevant
(`*_label` fields) — do not send labels.

| Enum | Values | Arabic label (display) |
|---|---|---|
| `gender` | `male`, `female` | ذكر / أنثى |
| `health_status` | `healthy`, `sick` | سليم / مريض |
| `disease` | `diabetes`, `heart`, `pressure`, `surgery`, `allergy`, `bleeding`, `osteoporosis`, `thyroid`, `kidney`, `liver`, `asthma`, `pregnancy`, `cancer`, `other` | — |
| `currency` | `SYP`, `USD`, `EUR` | ل.س / $ / € |
| tooth `state` | `healthy`, `caries`, `filled`, `crown`, `extracted`, `bridge`, `implant`, `rct`, `missing` | سليم/تسوس/حشو/تاج/مخلوع/جسر/زرعة/معالجة لبية/مفقود |
| appointment `status` | `pending`, `completed`, `cancelled` | قيد الانتظار/مكتمل/ملغي |
| plan step `status` | `pending`, `done`, `cancelled` | قادمة/مكتملة/ملغية |

`tooth_number` uses FDI numbering: `11–18, 21–28, 31–38, 41–48`.

---

## 4. Legacy field mapping (localStorage → API)

The current frontend stores data in `localStorage` with different field names. When
wiring the frontend to the API, map fields as follows.

### Patient (`dental_patients_v2[]` → `/patients`)
| Frontend (localStorage) | API field | Notes |
|---|---|---|
| `id` (Date.now()) | `legacy_id` (read-only) | API assigns its own numeric `id` |
| `firstname` | `firstname` | required |
| `fathername` | `fathername` | required |
| `lastname` | `lastname` | |
| `gender` | `gender` | enum |
| `age` | `age` | integer |
| `phone` | `phone` | required |
| `address` | `address` | |
| `notes` | `notes` | |
| `healthStatus` | `health_status` | enum |
| `disease` | `disease` | enum |
| `surgery` (`"yes"`/`"no"`) | `surgery` (boolean) | convert to `true`/`false` |
| `diseaseNotes` | `disease_notes` | |
| `currency` | `currency` | enum |
| `treatments[]` | via `/patients/{id}/treatments` | separate resource |
| `payments[]` | via `/patients/{id}/payments` | separate resource |
| `dentalChart{}` + `dentalNotes{}` | via `/patients/{id}/tooth-records` | one record per tooth |
| `xrays[]` (base64) | `xrays[]` (uploaded files) | come through the import endpoint |
| `total`/`paid`/`remaining`/`currencyTotals` | `currency_totals` (read-only, computed) | **do not send**; server computes |

### Treatment (`patient.treatments[]` → `/patients/{id}/treatments`)
`name`→`name`, `date`→`treatment_date`, `tooth`→`tooth`, `cost`→`cost`, `paid`→`paid`,
`currency`→`currency`, `notes`→`notes`, `hasLab`→`has_lab`, `labCost`→`lab_cost`,
`labPaid`→`lab_paid`, `labCurrency`→`lab_currency`, `labDetails`→`lab_details`.
`remaining`/`lab_remaining` are **computed** (read-only).

### Payment (`patient.payments[]` → `/patients/{id}/payments`)
`amount`→`amount`, `currency`→`currency`, `date`→`paid_at`, `note`→`note`,
`treatmentId`→`treatment_id`. A linked payment auto-increments that treatment's `paid`.

### Appointment (`dental_appointments[]` → `/appointments`)
`patientId`→`patient_id`, `type`→`type`, `date`→`appointment_date`, `time`→`appointment_time`,
`duration`→`duration`, `notes`→`notes`, `status`→`status`.

### Treatment plan (`dental_treatment_plans[]` → `/treatment-plans`)
`patientId`→`patient_id`, `date`→`plan_date`, `doctor`→`doctor`, `diagnosis`→`diagnosis`,
`instructions`→`instructions`, `totalCost`→`total_cost`, `currency`→`currency`,
`duration`→`duration`, `steps[]`→`steps[]` (step: `name`, `tooth`, `date`→`step_date`, `status`, `description`).

### Settings (scalar localStorage keys → `/settings`)
`dental_clinic_name`→`clinic_name`, `dental_doctor_email`→`doctor_email`, `dental_theme`→`theme`.

---

## 5. Endpoint reference

All paths are prefixed with `/api/v1`. All require `Authorization: Bearer` except `POST /login`.

### Auth
| Method | Path | Body | Returns |
|---|---|---|---|
| POST | `/login` | `{email, password, device_name?}` | `{token, user}` |
| GET | `/me` | — | `{id, name, email}` |
| POST | `/logout` | — | `{message}` |

### Patients
| Method | Path | Body / Query | Returns |
|---|---|---|---|
| GET | `/patients` | `?search=&per_page=&page=` | paginated `Patient[]` |
| POST | `/patients` | `PatientInput` | `Patient` |
| GET | `/patients/{id}` | — | `Patient` (with `treatments`, `payments`, `tooth_records`, `xrays`, `currency_totals`) |
| PUT | `/patients/{id}` | `PatientInput` (partial ok) | `Patient` |
| DELETE | `/patients/{id}` | — | `204` |

`search` matches firstname / fathername / lastname / phone.

### Treatments (shallow-nested)
| Method | Path | Body | Returns |
|---|---|---|---|
| GET | `/patients/{id}/treatments` | — | `Treatment[]` |
| POST | `/patients/{id}/treatments` | `TreatmentInput` | `Treatment` |
| GET | `/treatments/{id}` | — | `Treatment` |
| PUT | `/treatments/{id}` | `TreatmentInput` | `Treatment` |
| DELETE | `/treatments/{id}` | — | `204` |

### Payments
| Method | Path | Body | Returns |
|---|---|---|---|
| GET | `/patients/{id}/payments` | — | `Payment[]` |
| POST | `/patients/{id}/payments` | `PaymentInput` | `Payment` |
| DELETE | `/payments/{id}` | — | `204` (reverses linked treatment's `paid`) |

`treatment_id` (optional) must belong to the same patient, else `422`.

### Lab payments
| Method | Path | Body | Returns |
|---|---|---|---|
| GET | `/treatments/{id}/lab-payments` | — | `LabPayment[]` |
| POST | `/treatments/{id}/lab-payments` | `LabPaymentInput` | `LabPayment` |
| DELETE | `/lab-payments/{id}` | — | `204` |

### Tooth records (dental chart — upsert per tooth)
| Method | Path | Body | Returns |
|---|---|---|---|
| GET | `/patients/{id}/tooth-records` | — | `ToothRecord[]` |
| POST | `/patients/{id}/tooth-records` | `{tooth_number, state, notes?}` | `ToothRecord` (201 create / 200 update) |
| DELETE | `/patients/{id}/tooth-records/{toothNumber}` | — | `204` (resets tooth to healthy) |

Posting the same `tooth_number` again **updates** it (no duplicates).

### Appointments
| Method | Path | Body / Query | Returns |
|---|---|---|---|
| GET | `/appointments` | `?from=&to=&status=&patient_id=` | `Appointment[]` |
| POST | `/appointments` | `AppointmentInput` | `Appointment` |
| GET | `/appointments/{id}` | — | `Appointment` |
| PUT | `/appointments/{id}` | `AppointmentInput` | `Appointment` |
| DELETE | `/appointments/{id}` | — | `204` |

### Treatment plans
| Method | Path | Body / Query | Returns |
|---|---|---|---|
| GET | `/treatment-plans` | `?patient_id=` | `TreatmentPlan[]` (with `steps`) |
| POST | `/treatment-plans` | `TreatmentPlanInput` | `TreatmentPlan` |
| GET | `/treatment-plans/{id}` | — | `TreatmentPlan` |
| PUT | `/treatment-plans/{id}` | `TreatmentPlanInput` | `TreatmentPlan` (sending `steps` replaces all steps) |
| DELETE | `/treatment-plans/{id}` | — | `204` |

### Analytics / Settings / Import
| Method | Path | Body | Returns |
|---|---|---|---|
| GET | `/analytics/summary` | — | `{data: AnalyticsSummary}` |
| GET | `/settings` | — | `{data: {clinic_name, doctor_email, theme}}` |
| PUT | `/settings` | `{clinic_name?, doctor_email?, theme?}` | `{data: {...}}` |
| POST | `/import` | backup `file` (multipart) **or** `{data: {...}}` | `{message, imported: {...counts}}` |

---

## 6. Errors

| Status | Meaning | Body |
|---|---|---|
| `401` | Not authenticated (missing/expired token) | `{"message":"Unauthenticated."}` |
| `403` | Forbidden | `{"message": "..."}` |
| `404` | Resource not found | `{"message": "..."}` |
| `422` | Validation failed | `{"message": "...", "errors": { "field": ["msg", ...] }}` |
| `500` | Server error | `{"message": "..."}` |

Validation messages are localized (Arabic) where custom messages are defined. Always
read `errors.<field>` to surface per-field messages in the UI.

---

## 7. Worked example (create a patient, add a treatment + payment)

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@dental.clinic","password":"password"}' | jq -r .token)

# create patient
PID=$(curl -s -X POST http://localhost:8000/api/v1/patients \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"firstname":"سارة","fathername":"محمد","phone":"0955123456","currency":"SYP"}' | jq -r .data.id)

# add a treatment
curl -s -X POST http://localhost:8000/api/v1/patients/$PID/treatments \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"حشو","cost":50000,"paid":20000,"currency":"SYP"}'

# fetch patient with computed totals
curl -s http://localhost:8000/api/v1/patients/$PID \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

---

## 8. Drop-in frontend client

A ready-to-use, framework-agnostic ES module is provided at
[`contract/api-client.js`](contract/api-client.js), with TypeScript types at
[`contract/api.d.ts`](contract/api.d.ts) for editor/agent autocompletion.

```js
import { DentalApi } from './api-client.js';

const api = new DentalApi('http://localhost:8000');      // token auto-persists to localStorage
await api.login('admin@dental.clinic', 'password');

const { data: patients } = await api.patients.list({ search: '0955' });
const { data: patient }  = await api.patients.create({ firstname: 'سارة', fathername: 'محمد', phone: '0955123456' });
await api.treatments.create(patient.id, { name: 'حشو', cost: 50000, paid: 20000, currency: 'SYP' });
await api.teeth.set(patient.id, { tooth_number: 16, state: 'filled' });
const { data: summary } = await api.analytics.summary();
```

---

## 9. For the AI agent — how to use this contract

- The **authoritative machine contract** is `public/docs/openapi.json`. Load it to generate
  types/clients, or paste it into the agent's context.
- Interactive reference + "try it" UI: run `php artisan serve` → open `/docs/`.
- When mapping existing frontend code, use §4 (legacy → API field names). Field name
  differences (`healthStatus` → `health_status`, `date` → `treatment_date`, `"yes"/"no"` →
  boolean) are the most common integration bugs.
- Never send computed fields (`remaining`, `lab_remaining`, `currency_totals`) — they are
  read-only and server-derived.
- All writes are per-resource; a patient's treatments/payments/teeth are **separate endpoints**,
  not embedded in the patient create/update body.
- CORS is open (`config/cors.php`); lock `allowed_origins` to the frontend domain for production.
