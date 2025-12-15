# 🚀 خطة دمج ChatGPT في نظام Amaniya Job Platform

## 📋 نظرة عامة

هذه الخطة الشاملة لدمج ChatGPT في النظام الحالي (Laravel + Angular + PostgreSQL) لتنفيذ 3 ميزات رئيسية:

1. **نظام Scorecard** - تحليل CV ومقارنته مع متطلبات الوظيفة
2. **Chatbot ذكي** - جمع بيانات المرشحين تلقائيًا
3. **التسجيل الصوتي + Auto-complete** - تحويل الصوت إلى نص وملء الحقول من CV

---

## 🏗️ البنية الحالية للنظام

### Backend (Laravel 12)

-   ✅ Domain-Driven Design (DDD) Architecture
-   ✅ PostgreSQL Database
-   ✅ JWT Authentication
-   ✅ File Upload System (CVs, Photos)
-   ✅ Worker Profiles & Applications System
-   ✅ Multi-step Registration

### Frontend (Angular 20)

-   ✅ PrimeNG Components
-   ✅ Reactive Forms
-   ✅ Multi-step Registration Form
-   ✅ File Upload Components

### ما يحتاج إضافته:

-   ❌ OpenAI/ChatGPT Integration
-   ❌ PDF Text Extraction
-   ❌ Audio Recording & Transcription
-   ❌ Chatbot UI Components

---

## 📦 المتطلبات التقنية

### 1. المكتبات المطلوبة

#### Backend (Laravel)

```bash
composer require openai-php/laravel
composer require spatie/pdf-to-text
```

#### Frontend (Angular)

```bash
npm install @types/dom-mediacapture-record
```

### 2. متغيرات البيئة (.env)

```env
OPENAI_API_KEY=sk-...
OPENAI_MODEL=gpt-4o-mini  # أو gpt-4o حسب الميزانية
OPENAI_WHISPER_MODEL=whisper-1
```

---

## 🎯 الميزة الأولى: نظام Scorecard

### الهدف

تحليل CV المرشح ومقارنته مع متطلبات الوظيفة (Job Description) وإنتاج Score من 0-100.

### البنية التقنية

#### 1. Database Schema

```sql
CREATE TABLE candidate_scores (
    id SERIAL PRIMARY KEY,
    application_id INT REFERENCES applications(id) ON DELETE CASCADE,
    job_id INT REFERENCES jobs(id) ON DELETE CASCADE,
    worker_id INT REFERENCES users(id) ON DELETE CASCADE,
    score INT NOT NULL CHECK (score >= 0 AND score <= 100),
    breakdown JSONB NOT NULL,
    summary TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),

    UNIQUE(application_id),
    INDEX idx_job_id (job_id),
    INDEX idx_worker_id (worker_id),
    INDEX idx_score (score)
);
```

#### 2. Laravel Implementation

**Migration:**

```php
// database/migrations/YYYY_MM_DD_create_candidate_scores_table.php
```

**Model:**

```php
// app/Domain/Entities/CandidateScore.php
```

**Service:**

```php
// app/Application/Services/ScorecardService.php
```

**Controller:**

```php
// app/Http/Controllers/Api/V1/ScorecardController.php
```

**Route:**

```php
POST /api/v1/applications/{application}/score
GET  /api/v1/applications/{application}/score
GET  /api/v1/jobs/{job}/scores
```

#### 3. Angular Implementation

**Service:**

```typescript
// frontend/src/app/core/services/scorecard.service.ts
```

**Component:**

```typescript
// frontend/src/app/features/applications/scorecard/scorecard.component.ts
```

**Model:**

```typescript
// frontend/src/app/core/models/scorecard.model.ts
```

### Flow Diagram

```
┌─────────────┐
│   Company   │
│   Admin     │
└──────┬──────┘
       │
       │ Views Application
       ▼
┌─────────────────┐
│ Application     │
│ Details Page    │
└──────┬──────────┘
       │
       │ Clicks "Score Candidate"
       ▼
┌─────────────────┐
│ Angular Service │
│ POST /score     │
└──────┬──────────┘
       │
       │ Sends: {job_id, cv_text, job_requirements}
       ▼
┌─────────────────┐
│ Laravel API     │
│ ScoreController │
└──────┬──────────┘
       │
       │ Extracts CV text (if PDF)
       │ Prepares prompt
       ▼
┌─────────────────┐
│ OpenAI API      │
│ GPT-4o-mini     │
└──────┬──────────┘
       │
       │ Returns JSON:
       │ {score, breakdown, summary}
       ▼
┌─────────────────┐
│ Save to DB      │
│ candidate_scores│
└──────┬──────────┘
       │
       │ Returns response
       ▼
┌─────────────────┐
│ Display Score   │
│ in UI           │
└─────────────────┘
```

---

## 🤖 الميزة الثانية: Chatbot لجمع بيانات المرشحين

### الهدف

مساعد ذكي يسأل المرشح أسئلة تدريجية ويكوّن Profile تلقائيًا بدون الحاجة لرفع CV.

### البنية التقنية

#### 1. Database Schema

```sql
CREATE TABLE chatbot_sessions (
    id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users(id) ON DELETE CASCADE,
    session_id VARCHAR(255) UNIQUE NOT NULL,
    status VARCHAR(50) DEFAULT 'in_progress', -- in_progress, completed, abandoned
    collected_data JSONB DEFAULT '{}',
    messages JSONB DEFAULT '[]',
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),

    INDEX idx_user_id (user_id),
    INDEX idx_session_id (session_id),
    INDEX idx_status (status)
);
```

#### 2. Laravel Implementation

**Migration:**

```php
// database/migrations/YYYY_MM_DD_create_chatbot_sessions_table.php
```

**Model:**

```php
// app/Domain/Entities/ChatbotSession.php
```

**Service:**

```php
// app/Application/Services/ChatbotService.php
```

**Controller:**

```php
// app/Http/Controllers/Api/V1/ChatbotController.php
```

**Routes:**

```php
POST   /api/v1/chatbot/start
POST   /api/v1/chatbot/message
GET    /api/v1/chatbot/session/{sessionId}
DELETE /api/v1/chatbot/session/{sessionId}
POST   /api/v1/chatbot/complete
```

#### 3. Angular Implementation

**Service:**

```typescript
// frontend/src/app/core/services/chatbot.service.ts
```

**Component:**

```typescript
// frontend/src/app/features/auth/register/chatbot-register/chatbot-register.component.ts
```

**Model:**

```typescript
// frontend/src/app/core/models/chatbot.model.ts
```

### Flow Diagram

```
┌─────────────┐
│   Worker    │
│  (New User) │
└──────┬──────┘
       │
       │ Clicks "Register with Chatbot"
       ▼
┌─────────────────┐
│ Angular         │
│ POST /start     │
└──────┬──────────┘
       │
       │ Creates session
       ▼
┌─────────────────┐
│ Laravel API     │
│ ChatbotService  │
└──────┬──────────┘
       │
       │ Initializes conversation
       │ Sends first question
       ▼
┌─────────────────┐
│ OpenAI API      │
│ GPT-4o-mini     │
└──────┬──────────┘
       │
       │ Returns: "What is your name?"
       ▼
┌─────────────────┐
│ Display in UI   │
│ Chat Interface  │
└──────┬──────────┘
       │
       │ User types: "Ahmed Ali"
       ▼
┌─────────────────┐
│ POST /message   │
│ {session_id,    │
│  message}       │
└──────┬──────────┘
       │
       │ Updates collected_data
       │ Determines next question
       ▼
┌─────────────────┐
│ OpenAI API      │
│ (with context)  │
└──────┬──────────┘
       │
       │ Returns: "How many years of experience?"
       ▼
┌─────────────────┐
│ Continue...     │
│ Until complete  │
└──────┬──────────┘
       │
       │ All data collected
       ▼
┌─────────────────┐
│ POST /complete  │
│ Creates Profile │
└─────────────────┘
```

### البيانات المجمعة

-   ✅ الاسم الكامل
-   ✅ سنوات الخبرة
-   ✅ المهارات (Skills)
-   ✅ حالة التأشيرة (Visa Status)
-   ✅ رخصة القيادة
-   ✅ رقم الهاتف
-   ✅ الجنسية
-   ✅ البلد الحالي
-   ✅ التعليم
-   ✅ الخبرات العملية

---

## 🎤 الميزة الثالثة: التسجيل الصوتي + Auto-complete

### الجزء الأول: التسجيل الصوتي

#### الهدف

السماح للمرشح بتسجيل اسمه، مهنته، وجنسيته صوتيًا وتحويلها إلى نص تلقائيًا.

#### البنية التقنية

**Laravel Route:**

```php
POST /api/v1/speech-to-text
```

**Controller:**

```php
// app/Http/Controllers/Api/V1/VoiceController.php
```

**Service:**

```php
// app/Application/Services/VoiceService.php
```

**Angular Component:**

```typescript
// frontend/src/app/features/auth/register/voice-input/voice-input.component.ts
```

### Flow Diagram

```
┌─────────────┐
│   Worker    │
│ Registration│
└──────┬──────┘
       │
       │ Clicks "Record Voice"
       ▼
┌─────────────────┐
│ Browser API     │
│ MediaRecorder   │
└──────┬──────────┘
       │
       │ Records audio
       │ (Blob format)
       ▼
┌─────────────────┐
│ Angular Service │
│ POST /speech-   │
│ to-text         │
└──────┬──────────┘
       │
       │ Sends audio file
       ▼
┌─────────────────┐
│ Laravel API     │
│ VoiceController │
└──────┬──────────┘
       │
       │ Converts to format
       │ OpenAI expects
       ▼
┌─────────────────┐
│ OpenAI API      │
│ Whisper-1       │
└──────┬──────────┘
       │
       │ Returns: "Ahmed Ali, Software Engineer, Egyptian"
       ▼
┌─────────────────┐
│ Parse text      │
│ Extract fields  │
└──────┬──────────┘
       │
       │ Auto-fill form
       ▼
┌─────────────────┐
│ Form Fields     │
│ Filled          │
└─────────────────┘
```

### الجزء الثاني: Auto-complete من CV

#### الهدف

عند رفع CV (PDF/DOC)، استخراج جميع البيانات تلقائيًا وملء الفورم.

#### البنية التقنية

**Laravel Route:**

```php
POST /api/v1/cv/parse
```

**Controller:**

```php
// app/Http/Controllers/Api/V1/CVParseController.php
```

**Service:**

```php
// app/Application/Services/CVParseService.php
```

**Angular Integration:**

-   تحديث `multi-step-register.component.ts`
-   إضافة زر "Upload CV & Auto-fill"

### Flow Diagram

```
┌─────────────┐
│   Worker    │
│ Registration│
└──────┬──────┘
       │
       │ Uploads CV (PDF)
       ▼
┌─────────────────┐
│ Angular Service │
│ POST /cv/parse  │
└──────┬──────────┘
       │
       │ Sends file
       ▼
┌─────────────────┐
│ Laravel API     │
│ CVParseService  │
└──────┬──────────┘
       │
       │ Extract text
       │ (spatie/pdf-to-text)
       ▼
┌─────────────────┐
│ Raw CV Text     │
└──────┬──────────┘
       │
       │ Prepare prompt
       ▼
┌─────────────────┐
│ OpenAI API      │
│ GPT-4o-mini     │
└──────┬──────────┘
       │
       │ Returns JSON:
       │ {
       │   name: "Ahmed Ali",
       │   experience_years: 5,
       │   skills: ["PHP", "Laravel"],
       │   phone: "+971501234567",
       │   education: "...",
       │   nationality: "Egyptian",
       │   ...
       │ }
       ▼
┌─────────────────┐
│ Parse JSON      │
│ Validate data   │
└──────┬──────────┘
       │
       │ Return to Angular
       ▼
┌─────────────────┐
│ Auto-fill Form  │
│ All Steps       │
└─────────────────┘
```

---

## 📁 هيكل الملفات الجديدة

### Backend (Laravel)

```
app/
├── Application/
│   └── Services/
│       ├── ScorecardService.php          ✨ NEW
│       ├── ChatbotService.php            ✨ NEW
│       ├── VoiceService.php              ✨ NEW
│       └── CVParseService.php            ✨ NEW
│
├── Domain/
│   └── Entities/
│       ├── CandidateScore.php           ✨ NEW
│       └── ChatbotSession.php           ✨ NEW
│
├── Http/
│   ├── Controllers/Api/V1/
│   │   ├── ScorecardController.php      ✨ NEW
│   │   ├── ChatbotController.php        ✨ NEW
│   │   ├── VoiceController.php          ✨ NEW
│   │   └── CVParseController.php        ✨ NEW
│   │
│   └── Requests/
│       ├── Scorecard/
│       │   └── ScoreCandidateRequest.php ✨ NEW
│       ├── Chatbot/
│       │   ├── StartChatbotRequest.php  ✨ NEW
│       │   └── SendMessageRequest.php    ✨ NEW
│       └── Voice/
│           └── SpeechToTextRequest.php  ✨ NEW
│
└── Infrastructure/
    └── Services/
        └── OpenAIService.php            ✨ NEW (Wrapper)

database/
└── migrations/
    ├── YYYY_MM_DD_create_candidate_scores_table.php    ✨ NEW
    └── YYYY_MM_DD_create_chatbot_sessions_table.php   ✨ NEW

config/
└── openai.php                           ✨ NEW
```

### Frontend (Angular)

```
frontend/src/app/
├── core/
│   ├── models/
│   │   ├── scorecard.model.ts           ✨ NEW
│   │   ├── chatbot.model.ts             ✨ NEW
│   │   └── voice.model.ts               ✨ NEW
│   │
│   └── services/
│       ├── scorecard.service.ts         ✨ NEW
│       ├── chatbot.service.ts           ✨ NEW
│       └── voice.service.ts              ✨ NEW
│
└── features/
    ├── applications/
    │   └── scorecard/
    │       ├── scorecard.component.ts   ✨ NEW
    │       ├── scorecard.component.html ✨ NEW
    │       └── scorecard.component.scss ✨ NEW
    │
    └── auth/
        └── register/
            ├── chatbot-register/
            │   ├── chatbot-register.component.ts      ✨ NEW
            │   ├── chatbot-register.component.html    ✨ NEW
            │   └── chatbot-register.component.scss     ✨ NEW
            │
            ├── voice-input/
            │   ├── voice-input.component.ts           ✨ NEW
            │   ├── voice-input.component.html          ✨ NEW
            │   └── voice-input.component.scss          ✨ NEW
            │
            └── multi-step-register/
                └── multi-step-register.component.ts   ✏️ UPDATE (add CV auto-fill)
```

---

## 🔐 الأمان والصلاحيات

### Permissions المطلوبة

```php
// في RolesAndPermissionsSeeder
[
    'resource' => 'scorecard',
    'action' => 'view',
    'description' => 'View candidate scores'
],
[
    'resource' => 'scorecard',
    'action' => 'create',
    'description' => 'Score candidates'
],
[
    'resource' => 'chatbot',
    'action' => 'use',
    'description' => 'Use chatbot for registration'
],
[
    'resource' => 'voice',
    'action' => 'use',
    'description' => 'Use voice input'
],
[
    'resource' => 'cv',
    'action' => 'parse',
    'description' => 'Parse CV files'
],
```

### Middleware

-   `auth:api` - لجميع endpoints
-   `permission:scorecard:create` - لإنشاء scores
-   `permission:chatbot:use` - لاستخدام chatbot
-   Rate limiting - لمنع abuse

---

## 📊 API Endpoints Summary

### Scorecard

```
POST   /api/v1/applications/{application}/score
GET    /api/v1/applications/{application}/score
GET    /api/v1/jobs/{job}/scores
GET    /api/v1/jobs/{job}/scores/statistics
```

### Chatbot

```
POST   /api/v1/chatbot/start
POST   /api/v1/chatbot/message
GET    /api/v1/chatbot/session/{sessionId}
DELETE /api/v1/chatbot/session/{sessionId}
POST   /api/v1/chatbot/complete
```

### Voice & CV

```
POST   /api/v1/speech-to-text
POST   /api/v1/cv/parse
```

---

## 🧪 Testing Strategy

### Backend Tests

-   Unit tests للـ Services
-   Feature tests للـ Controllers
-   Integration tests مع OpenAI API (Mock)

### Frontend Tests

-   Component tests
-   Service tests
-   E2E tests للـ flows

---

## 📈 Performance Considerations

### Caching

-   Cache OpenAI responses (optional)
-   Cache parsed CV data

### Rate Limiting

-   OpenAI API rate limits
-   Application-level rate limiting

### Async Processing

-   Use Laravel Queues للـ heavy operations
-   Background jobs للـ CV parsing

---

## 💰 Cost Estimation

### OpenAI API Costs (Approximate)

**GPT-4o-mini:**

-   Input: $0.15 per 1M tokens
-   Output: $0.60 per 1M tokens

**Whisper-1:**

-   $0.006 per minute of audio

### Estimated Monthly Costs (1000 users)

-   Scorecard: ~$50-100
-   Chatbot: ~$30-50
-   Voice: ~$10-20
-   CV Parsing: ~$20-40

**Total: ~$110-210/month**

---

## 🚀 خطة التنفيذ (Phases)

### Phase 1: Setup & Infrastructure (Day 1-2)

-   ✅ تثبيت المكتبات
-   ✅ إعداد OpenAI API
-   ✅ إنشاء Database migrations
-   ✅ إنشاء Models & Entities
-   ✅ إعداد Services الأساسية

### Phase 2: Scorecard (Day 3-5)

-   ✅ Backend implementation
-   ✅ Frontend integration
-   ✅ Testing

### Phase 3: Chatbot (Day 6-9)

-   ✅ Backend implementation
-   ✅ Frontend UI
-   ✅ Testing

### Phase 4: Voice & CV Auto-fill (Day 10-12)

-   ✅ Voice recording
-   ✅ CV parsing
-   ✅ Auto-fill integration
-   ✅ Testing

### Phase 5: Polish & Documentation (Day 13-14)

-   ✅ Error handling
-   ✅ Documentation
-   ✅ Performance optimization
-   ✅ Final testing

---

## ✅ Checklist قبل البدء

-   [ ] OpenAI API Key جاهز
-   [ ] Budget محدد للـ API costs
-   [ ] Laravel environment configured
-   [ ] Angular environment configured
-   [ ] Database backup
-   [ ] Testing environment ready

---

## 📝 ملاحظات مهمة

1. **OpenAI Model Selection:**

    - استخدام `gpt-4o-mini` للـ cost-effectiveness
    - يمكن الترقية لـ `gpt-4o` إذا لزم الأمر

2. **Error Handling:**

    - معالجة أخطاء OpenAI API
    - Fallback mechanisms
    - User-friendly error messages

3. **Privacy:**

    - عدم تخزين CV text في logs
    - Encryption للـ sensitive data
    - GDPR compliance

4. **Scalability:**
    - Queue jobs للـ heavy operations
    - Caching strategy
    - Database indexing

---

## 🎯 النتيجة المتوقعة

بعد التنفيذ الكامل، سيكون النظام يحتوي على:

✅ **Scorecard System** - تحليل تلقائي للـ CVs  
✅ **Smart Chatbot** - جمع بيانات ذكي  
✅ **Voice Input** - تسجيل صوتي وتحويل  
✅ **CV Auto-fill** - ملء تلقائي من PDF

---

**تاريخ الإنشاء:** 2025-01-XX  
**الحالة:** جاهز للتنفيذ ✅  
**المدة المتوقعة:** 14 يوم عمل
