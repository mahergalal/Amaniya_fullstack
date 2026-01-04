# 🔧 SSR Setup Instructions

## ⚠️ **Error Fix**

إذا واجهت هذا الخطأ:
```
Cannot find module '@angular/platform-server'
```

### **الحل:**

1. **تثبيت الحزم:**
   ```bash
   cd frontend
   npm install
   ```

2. **إعادة تشغيل الخادم:**
   ```bash
   npm start
   ```

---

## ✅ **ما تم إصلاحه**

- ✅ استبعاد ملفات SSR من البناء العادي (`tsconfig.app.json`)
- ✅ ملفات SSR تستخدم فقط عند بناء SSR
- ✅ البناء العادي (`npm start`) لا يحتاج ملفات SSR

---

## 📝 **ملاحظات**

- ملفات SSR (`main.server.ts`, `app.config.server.ts`, `server.ts`) مستبعدة من البناء العادي
- هذه الملفات تستخدم فقط عند:
  - `npm run build:ssr` - بناء SSR
  - `npm run serve:ssr` - تشغيل SSR

---

## 🚀 **الاستخدام**

### **التطوير العادي (CSR):**
```bash
npm start
```

### **بناء SSR:**
```bash
npm run build:ssr
npm run serve:ssr
```


