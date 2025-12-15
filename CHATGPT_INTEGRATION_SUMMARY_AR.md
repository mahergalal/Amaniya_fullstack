# 📋 ملخص خطة دمج ChatGPT - النسخة المبسطة

## 🎯 الهدف العام

دمج ChatGPT في نظام Amaniya Job Platform لإضافة 3 ميزات ذكية:

1. **Scorecard** - تحليل CV وإعطاء score
2. **Chatbot** - جمع بيانات المرشحين تلقائيًا
3. **Voice + Auto-fill** - تسجيل صوتي وملء تلقائي من CV

---

## 🔧 المتطلبات الأساسية

### 1. تثبيت المكتبات

#### في Laravel (Backend):

```bash
composer require openai-php/laravel
composer require spatie/pdf-to-text
```

#### في Angular (Frontend):

```bash
npm install @types/dom-mediacapture-record
```

### 2. إعداد API Key

في ملف `.env`:

```env
OPENAI_API_KEY=sk-your-key-here
OPENAI_MODEL=gpt-4o-mini
```

---

## 📊 الميزة الأولى: Scorecard

### ماذا يفعل؟

-   يأخذ CV المرشح + متطلبات الوظيفة
-   يحللهم باستخدام ChatGPT
-   يرجع Score من 0-100 + تفاصيل

### الملفات المطلوبة:

**Backend:**

-   `database/migrations/..._create_candidate_scores_table.php`
-   `app/Domain/Entities/CandidateScore.php`
-   `app/Application/Services/ScorecardService.php`
-   `app/Http/Controllers/Api/V1/ScorecardController.php`

**Frontend:**

-   `frontend/src/app/core/services/scorecard.service.ts`
-   `frontend/src/app/features/applications/scorecard/scorecard.component.ts`

### API Endpoint:

```
POST /api/v1/applications/{application}/score
```

---

## 🤖 الميزة الثانية: Chatbot

### ماذا يفعل؟

-   يسأل المرشح أسئلة تدريجية
-   يجمع البيانات تلقائيًا
-   ينشئ Profile بدون رفع CV

### الملفات المطلوبة:

**Backend:**

-   `database/migrations/..._create_chatbot_sessions_table.php`
-   `app/Domain/Entities/ChatbotSession.php`
-   `app/Application/Services/ChatbotService.php`
-   `app/Http/Controllers/Api/V1/ChatbotController.php`

**Frontend:**

-   `frontend/src/app/core/services/chatbot.service.ts`
-   `frontend/src/app/features/auth/register/chatbot-register/chatbot-register.component.ts`

### API Endpoints:

```
POST   /api/v1/chatbot/start
POST   /api/v1/chatbot/message
POST   /api/v1/chatbot/complete
```

---

## 🎤 الميزة الثالثة: Voice + Auto-fill

### الجزء 1: التسجيل الصوتي

**ماذا يفعل؟**

-   يسجل المستخدم صوته
-   يحوله إلى نص باستخدام Whisper
-   يملأ الحقول تلقائيًا

**الملفات:**

-   `app/Http/Controllers/Api/V1/VoiceController.php`
-   `app/Application/Services/VoiceService.php`
-   `frontend/src/app/features/auth/register/voice-input/voice-input.component.ts`

**API:**

```
POST /api/v1/speech-to-text
```

### الجزء 2: Auto-fill من CV

**ماذا يفعل؟**

-   يرفع المستخدم CV (PDF)
-   يستخرج النص تلقائيًا
-   يحلل البيانات باستخدام ChatGPT
-   يملأ كل الحقول تلقائيًا

**الملفات:**

-   `app/Http/Controllers/Api/V1/CVParseController.php`
-   `app/Application/Services/CVParseService.php`
-   تحديث `multi-step-register.component.ts`

**API:**

```
POST /api/v1/cv/parse
```

---

## 📁 هيكل الملفات الجديدة

```
Backend (Laravel):
├── app/Application/Services/
│   ├── ScorecardService.php      ✨ جديد
│   ├── ChatbotService.php         ✨ جديد
│   ├── VoiceService.php           ✨ جديد
│   └── CVParseService.php         ✨ جديد
│
├── app/Domain/Entities/
│   ├── CandidateScore.php        ✨ جديد
│   └── ChatbotSession.php         ✨ جديد
│
├── app/Http/Controllers/Api/V1/
│   ├── ScorecardController.php    ✨ جديد
│   ├── ChatbotController.php      ✨ جديد
│   ├── VoiceController.php        ✨ جديد
│   └── CVParseController.php      ✨ جديد
│
└── database/migrations/
    ├── create_candidate_scores_table.php    ✨ جديد
    └── create_chatbot_sessions_table.php   ✨ جديد

Frontend (Angular):
├── core/services/
│   ├── scorecard.service.ts       ✨ جديد
│   ├── chatbot.service.ts         ✨ جديد
│   └── voice.service.ts           ✨ جديد
│
└── features/
    ├── applications/scorecard/     ✨ جديد
    └── auth/register/
        ├── chatbot-register/      ✨ جديد
        └── voice-input/           ✨ جديد
```

---

## ⚡ خطوات التنفيذ السريعة

### الخطوة 1: Setup

```bash
# Backend
composer require openai-php/laravel spatie/pdf-to-text

# Frontend
npm install @types/dom-mediacapture-record
```

### الخطوة 2: Database

```bash
php artisan make:migration create_candidate_scores_table
php artisan make:migration create_chatbot_sessions_table
php artisan migrate
```

### الخطوة 3: Backend Services

-   إنشاء Services للـ 3 ميزات
-   إنشاء Controllers
-   إضافة Routes

### الخطوة 4: Frontend

-   إنشاء Services
-   إنشاء Components
-   ربط مع Backend

### الخطوة 5: Testing

-   Test كل ميزة
-   Fix أي أخطاء
-   Deploy

---

## 💰 التكلفة المتوقعة

**OpenAI API Costs (شهريًا لـ 1000 مستخدم):**

-   Scorecard: ~$50-100
-   Chatbot: ~$30-50
-   Voice: ~$10-20
-   CV Parsing: ~$20-40

**المجموع: ~$110-210/شهر**

---

## ⏱️ المدة المتوقعة

**14 يوم عمل** مقسمة على:

-   Setup: 2 أيام
-   Scorecard: 3 أيام
-   Chatbot: 4 أيام
-   Voice + Auto-fill: 3 أيام
-   Testing & Polish: 2 أيام

---

## ✅ Checklist

قبل البدء:

-   [ ] OpenAI API Key جاهز
-   [ ] Budget محدد
-   [ ] Database backup
-   [ ] Testing environment

بعد التنفيذ:

-   [ ] كل الميزات تعمل
-   [ ] Tests passing
-   [ ] Documentation كاملة
-   [ ] Error handling جاهز

---

## 🎯 النتيجة النهائية

بعد التنفيذ:
✅ Scorecard System - تحليل CVs تلقائي  
✅ Smart Chatbot - جمع بيانات ذكي  
✅ Voice Input - تسجيل صوتي  
✅ CV Auto-fill - ملء تلقائي

---

**جاهز للتنفيذ! 🚀**
