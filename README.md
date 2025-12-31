# Stadium Booking API - Laravel Backend

واجهة برمجة تطبيقات (API) لتطبيق حجز الملاعب مبنية بـ Laravel PHP.

## النشر على Render

### الطريقة 1: النشر التلقائي (Blueprint)

1. ارفع المشروع على GitHub
2. اذهب إلى [Render Dashboard](https://dashboard.render.com)
3. اضغط "New" → "Blueprint"
4. اختر الـ repository
5. Render سيقرأ ملف `render.yaml` وينشئ الخدمات تلقائياً

### الطريقة 2: النشر اليدوي

1. **إنشاء قاعدة بيانات PostgreSQL:**
   - اذهب إلى Render Dashboard
   - اضغط "New" → "PostgreSQL"
   - اختر اسم: `stadium-booking-db`
   - اختر Plan: Free
   - اضغط "Create Database"
   - انسخ "Internal Database URL"

2. **إنشاء Web Service:**
   - اضغط "New" → "Web Service"
   - اربط الـ GitHub repository
   - الإعدادات:
     - **Name:** `stadium-booking-api`
     - **Runtime:** PHP
     - **Root Directory:** `backend`
     - **Build Command:** `./render-build.sh`
     - **Start Command:** `./render-start.sh`

3. **إضافة Environment Variables:**
   ```
   APP_NAME=Stadium Booking API
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:... (سيتم توليده)
   APP_URL=https://your-app.onrender.com
   
   LOG_CHANNEL=stderr
   
   DB_CONNECTION=pgsql
   DATABASE_URL=<الصق Internal Database URL هنا>
   ```

4. اضغط "Create Web Service"

### Environment Variables المطلوبة على Render:

| Variable | القيمة | ملاحظات |
|----------|--------|---------|
| `APP_NAME` | Stadium Booking API | |
| `APP_ENV` | production | |
| `APP_DEBUG` | false | |
| `APP_KEY` | base64:... | شغّل `php artisan key:generate --show` |
| `APP_URL` | https://your-app.onrender.com | رابط التطبيق |
| `LOG_CHANNEL` | stderr | للـ logs على Render |
| `DB_CONNECTION` | pgsql | |
| `DATABASE_URL` | postgres://... | من Render PostgreSQL |

### التحقق من النشر:

بعد النشر، جرب:
```
https://your-app.onrender.com/api/v1/health
```

يجب أن ترى:
```json
{
  "status": "ok",
  "service": "Stadium Booking API",
  "database": "connected"
}
```

---

## التطوير المحلي

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

## الـ API Endpoints

### Health Check
- `GET /api/v1/health` - فحص حالة الخدمة

### المصادقة (Auth)
- `POST /api/v1/auth/send-otp` - إرسال رمز التحقق
- `POST /api/v1/auth/verify-otp` - التحقق وتسجيل الدخول
- `POST /api/v1/auth/refresh-token` - تجديد التوكن
- `POST /api/v1/auth/logout` - تسجيل الخروج

### المستخدمين (Users)
- `GET /api/v1/users/me` - الملف الشخصي
- `PUT /api/v1/users/me` - تحديث الملف الشخصي
- `POST /api/v1/users/me/avatar` - رفع الصورة

### الملاعب (Stadiums)
- `GET /api/v1/stadiums` - قائمة الملاعب
- `GET /api/v1/stadiums/{id}` - تفاصيل ملعب
- `GET /api/v1/stadiums/{id}/availability` - الأوقات المتاحة
- `GET /api/v1/stadiums/{id}/reviews` - التقييمات

### الحجوزات (Bookings)
- `GET /api/v1/bookings` - حجوزاتي
- `POST /api/v1/bookings` - إنشاء حجز
- `POST /api/v1/bookings/{id}/cancel` - إلغاء
- `POST /api/v1/bookings/{id}/payment` - الدفع

### المباريات (Matches)
- `GET /api/v1/matches` - المباريات المتاحة
- `POST /api/v1/matches` - إنشاء مباراة
- `POST /api/v1/matches/{id}/join` - الانضمام
- `POST /api/v1/matches/{id}/leave` - المغادرة

## الترخيص

MIT License
