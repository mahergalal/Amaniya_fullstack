# OpenAI Voice/Speech-to-Text Setup Guide

## ✅ What You Need in Your OpenAI Account

### 1. **API Key Setup**
- Go to: https://platform.openai.com/api-keys
- Create a new API key or use an existing one
- Copy the API key (starts with `sk-`)

### 2. **Billing & Payment** (You mentioned you already paid - good!)
- Go to: https://platform.openai.com/account/billing
- Ensure you have:
  - ✅ Payment method added (credit card)
  - ✅ Positive account balance OR auto-recharge enabled
  - ✅ Usage limits set (if you want to control costs)

### 3. **Whisper API Access**
- Whisper API is available to all paid OpenAI accounts
- No special enablement needed - it's automatically available
- Model used: `whisper-1` (default)

### 4. **Usage Limits & Quotas**
- Check your usage: https://platform.openai.com/usage
- Set usage limits: https://platform.openai.com/account/limits
- Recommended: Set a monthly spending limit to avoid surprises

## 🔧 Backend Configuration

### Step 1: Add API Key to `.env` File

Open your `.env` file in the root directory and add:

```env
OPENAI_API_KEY=sk-your-actual-api-key-here
OPENAI_MODEL=gpt-4o-mini
OPENAI_WHISPER_MODEL=whisper-1
OPENAI_MAX_TOKENS=2000
OPENAI_TEMPERATURE=0.7
OPENAI_TIMEOUT=60
```

### Step 2: Clear Config Cache

After updating `.env`, run:

```bash
php artisan config:clear
```

### Step 3: Test the Configuration

Check if the API key is working by looking at your Laravel logs when you try to record:

```bash
tail -f storage/logs/laravel.log
```

## 🎤 How It Works

1. **User records audio** → Frontend captures microphone input
2. **Audio file sent to backend** → `/api/v1/voice/speech-to-text`
3. **Backend calls OpenAI Whisper API** → Transcribes audio to text
4. **OpenAI extracts data** → Uses GPT to extract structured data (name, profession, etc.)
5. **Response sent back** → Frontend fills form fields

## 🔍 Troubleshooting

### Issue: "OpenAI API key is not configured"
**Solution:**
- Check your `.env` file has `OPENAI_API_KEY=sk-...`
- Run `php artisan config:clear`
- Restart your Laravel server

### Issue: "Insufficient quota" or "insufficient_quota"
**Solution:**
- Go to https://platform.openai.com/account/billing
- Add payment method or increase spending limit
- Check if you've reached your usage limit

### Issue: "Invalid API key"
**Solution:**
- Verify the API key in your `.env` file
- Make sure there are no extra spaces or quotes
- Regenerate the API key if needed

### Issue: Transcription returns wrong text
**Possible causes:**
- Background audio from other tabs
- Poor microphone quality
- Language mismatch (currently set to 'ar' - Arabic)
- Very quiet speech

**Solutions:**
- Close other browser tabs playing audio
- Use a better microphone
- Speak clearly and loudly
- Check the language setting matches what you're speaking

## 💰 Cost Information

### Whisper API Pricing (as of 2024):
- **$0.006 per minute** of audio transcribed
- Example: 1 minute recording = $0.006 (~$0.36 per hour)

### GPT-4o-mini Pricing (for data extraction):
- **$0.15 per 1M input tokens**
- **$0.60 per 1M output tokens**
- Very cheap for small text extraction tasks

### Estimated Cost per Voice Recording:
- 10 seconds of audio: ~$0.001 (less than 1 cent)
- 1 minute of audio: ~$0.006 (less than 1 cent)
- Very affordable for most use cases!

## 📝 Current Configuration

Your backend is configured to:
- Use **Whisper-1** model for transcription
- Support **Arabic ('ar')** and **English ('en')** languages
- Timeout after **60 seconds**
- Extract structured data using **GPT-4o-mini**

## ✅ Checklist

- [ ] API key added to `.env` file
- [ ] Payment method added to OpenAI account
- [ ] Usage limits configured (optional but recommended)
- [ ] Ran `php artisan config:clear`
- [ ] Tested recording functionality
- [ ] Checked Laravel logs for any errors

## 🚀 Quick Test

1. Make sure your `.env` has the API key
2. Run: `php artisan config:clear`
3. Try recording in the registration form
4. Check `storage/logs/laravel.log` for any OpenAI errors

If you see errors, they will tell you exactly what's wrong (missing key, insufficient quota, etc.)




















