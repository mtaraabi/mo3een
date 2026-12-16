# معين — إدارة مهام رواد الترميز

برنامج داخلي لإدارة المشاريع والمهام، بديل Ajera. فيه:

- **المشاريع**: تكون عامة أو خاصة، ولها أقسام (مراحل) وأعضاء بأدوار: مالك، عضو، مشاهد.
- **صفحة المشروع بثلاث عروض**: List مقسمة بالأقسام، و Board مقسم بالحالة، و Calendar (شهري أو أسبوعي) حسب تاريخ الاستحقاق. فيها سحب وإفلات وتعديل مباشر، وسحب المهمة ليوم ثاني في الـ Calendar يغيّر تاريخها.
- **لوحة تفاصيل المهمة**: مهام فرعية، تعليقات مع @إشارة، سجل نشاط، ومسؤول رئيسي.
- **خطوة المراجعة**: إذا فعّلتها في المشروع، المهمة تروح لـ"مراجعة" ويوصل إشعار للمالك.
- **الـ Sprints على مستوى الشركة**: فترة عمل تجمع مهام من كل المشاريع. فيها شاشة تخطيط بفلتر المشاريع، ومعاينة لتغييرات التواريخ قبل التطبيق، و Board وعرض حسب الموظف، وإغلاق ينقل المهام اللي ما خلصت للـ Sprint الجاي.
- **صفحات ثانية**: مهامي، وضع الاجتماع (كل سطر يصير مهمة)، الإشعارات، وإيميل ملخص يومي الساعة 8 الصبح.
- **الإدارة**: المستخدمين، وجدول الأدوار والصلاحيات (عرض/إضافة/تعديل/حذف لكل قسم).

**التقنيات:** Laravel 13، Livewire 4، Alpine.js، Tailwind CSS 4. الواجهة عربية RTL بخط IBM Plex Sans Arabic.

---

## المحتويات

1. [المتطلبات](#المتطلبات)
2. [التثبيت على جهازك](#التثبيت-على-جهازك)
3. [الطوابير (Queue)](#الطوابير-queue)
4. [الإيميل اليومي (Scheduler)](#الإيميل-اليومي-scheduler)
5. [النشر على Laravel Forge](#النشر-على-laravel-forge)
6. [قائمة التحقق بعد النشر](#قائمة-التحقق-بعد-النشر)
7. [حل المشاكل الشائعة](#حل-المشاكل-الشائعة)
8. [الأدوار الافتراضية](#الأدوار-الافتراضية)
9. [الـ Sprints](#الـ-sprints)
10. [المرفقات](#المرفقات)
11. [الصور الشخصية](#الصور-الشخصية)
12. [الوضع الداكن واللون الأساسي](#الوضع-الداكن-واللون-الأساسي)
13. [وين تلقى الأشياء في الكود](#وين-تلقى-الأشياء-في-الكود)

---

## المتطلبات

| الأداة | النسخة |
|---|---|
| PHP | 8.3 أو أحدث |
| Composer | 2 |
| Node.js | 20.19 أو أحدث، أو 22.12 أو أحدث |
| قاعدة البيانات | MySQL 8 للإنتاج، و SQLite يكفي للتطوير |

---

## التثبيت على جهازك

```bash
git clone git@github.com:mtaraabi/mo3een.git
cd mo3een

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite      # لو بتستخدم SQLite (الافتراضي)
php artisan migrate --seed          # ينشئ الجداول + الأدوار + حساب المدير الأول
```

الأمر `--seed` ينشئ حساب المدير من القيم اللي في `.env`:

```dotenv
ADMIN_NAME="محمد العرابي"
ADMIN_EMAIL=admin@rrt.sa
ADMIN_PASSWORD=password
```

> غيّر كلمة المرور من صفحة **"حسابي"** أول ما تدخل. توصل لها بالضغط على اسمك أسفل الشريط الجانبي.

### بيانات تجريبية (اختياري)

```bash
php artisan db:seed --class=DemoSeeder
```

يضيف موظفين تجريبيين (`ahmed@rrt.sa` و `sara@rrt.sa`، وكلمة المرور `password`)، ومشروع فيه مهام، ومشروع خاص.

### التشغيل

```bash
composer run dev
```

هذا الأمر الواحد يشغّل كل اللي تحتاجه للتطوير مع بعض:

| العملية | الأمر |
|---|---|
| السيرفر | `php artisan serve` على http://localhost:8000 |
| الطابور | `php artisan queue:listen` (عشان الإيميلات) |
| السجلات | `php artisan pail` |
| الواجهة | `npm run dev` (Vite مع تحديث تلقائي) |

### الاختبارات

```bash
php artisan test --compact
```

---

## الطوابير (Queue)

### ليش نحتاجها؟

كل ما ينسند لأحد مهمة، أو أحد يشير له بـ @، أو مهمة تروح للمراجعة، النظام يسوي شيئين:

1. **إشعار الجرس داخل البرنامج**: ينكتب فوراً بدون طابور.
2. **الإيميل**: يدخل الطابور (جدول `jobs`)، وعملية منفصلة (worker) ترسله.

الهدف إن تعطّل سيرفر البريد أو بطؤه **ما يوقف الموظف** وهو يسند مهمة أو يكتب تعليق.

> ⚠️ **بدون worker شغال، الإيميلات ما تنرسل أبداً.** الإشعارات داخل البرنامج تشتغل عادي، بس الإيميلات تتكدس في جدول `jobs`.

### الإعداد

الطابور يستخدم قاعدة البيانات نفسها، فما تحتاج Redis:

```dotenv
QUEUE_CONNECTION=database
```

جداول الطابور (`jobs` و `failed_jobs`) تنشأ مع `php artisan migrate`.

### التشغيل على جهازك

`composer run dev` يشغّله تلقائياً. ولو تبي تشغله لحاله:

```bash
php artisan queue:work --tries=3
```

### أوامر مفيدة

```bash
php artisan queue:failed          # عرض الإيميلات اللي فشل إرسالها
php artisan queue:retry all       # إعادة محاولة كل الفاشلة
php artisan queue:flush           # حذف كل الفاشلة
php artisan queue:restart         # إعادة تشغيل الـ workers بعد أي تحديث للكود
```

---

## الإيميل اليومي (Scheduler)

الأمر `tasks:daily-digest` يرسل لكل موظف إيميل فيه مهامه المتأخرة ومهام اليوم. ما يرسل لأحد ما عنده شيء. مجدول **الساعة 8:00 الصبح بتوقيت الرياض** في `routes/console.php`.

على جهازك، شغّل الجدولة بهذا الأمر:

```bash
php artisan schedule:work
```

أو جرّب الإيميل مباشرة:

```bash
php artisan tasks:daily-digest
```

> في التطوير الإيميلات ما تنرسل فعلياً، تنكتب في `storage/logs/laravel.log` لأن `MAIL_MAILER=log`.

---

## النشر على Laravel Forge

الخطوات بالترتيب. المثال يستخدم الدومين `tasks.rrt.sa`، غيّره للدومين اللي تبيه.

### 1. السيرفر

في Forge أنشئ سيرفر جديد (أو استخدم سيرفر موجود):

- **النوع**: App Server
- **PHP**: 8.3 أو أحدث
- **قاعدة البيانات**: MySQL 8

### 2. قاعدة البيانات

من تبويب **Databases** في السيرفر، أنشئ:

- قاعدة بيانات: `mo3een`
- مستخدم: `mo3een`، بكلمة مرور قوية، وأعطه صلاحية على القاعدة

### 3. الموقع

1. **New Site** ← الدومين `tasks.rrt.sa` ← نوع المشروع **Laravel** ← Web directory: `/public`.
2. اربط الريبو: **GitHub** ← `mtaraabi/mo3een` ← الفرع `main`.
3. خلِّ خيار تثبيت حزم Composer مفعّل.

### 4. ملف البيئة (.env)

من تبويب **Environment** في الموقع، عدّل هذي القيم (الباقي خله زي ما هو):

```dotenv
APP_NAME="معين"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tasks.rrt.sa
APP_LOCALE=ar
APP_TIMEZONE=Asia/Riyadh

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mo3een
DB_USERNAME=mo3een
DB_PASSWORD=كلمة_مرور_القاعدة

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# البريد: مثال لـ Microsoft 365. لـ Google Workspace غيّر MAIL_HOST إلى smtp.gmail.com
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.office365.com
MAIL_PORT=587
MAIL_USERNAME=tasks@rrt.sa
MAIL_PASSWORD=كلمة_مرور_البريد
MAIL_FROM_ADDRESS=tasks@rrt.sa
MAIL_FROM_NAME="معين"

# حساب المدير الأول (يُستخدم مرة وحدة مع db:seed)
ADMIN_NAME="محمد العرابي"
ADMIN_EMAIL=admin@rrt.sa
ADMIN_PASSWORD=كلمة_مرور_قوية_مؤقتة
```

> - `APP_KEY` يولّده Forge تلقائياً. لو لقيته فاضي، شغّل `php artisan key:generate --force` من تبويب **Commands**.
> - **لا تخلي `APP_DEBUG=true` في الإنتاج.** يكشف تفاصيل حساسة لو صار خطأ.

### 5. سكربت النشر (Deploy Script)

من تبويب **Deployments**، خلِّ السكربت كذا:

```bash
cd /home/forge/tasks.rrt.sa
git pull origin $FORGE_SITE_BRANCH

$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader

npm ci
npm run build

$FORGE_PHP artisan migrate --force
$FORGE_PHP artisan storage:link
$FORGE_PHP artisan optimize
$FORGE_PHP artisan queue:restart
```

| السطر | ليش |
|---|---|
| `npm ci && npm run build` | يبني ملفات Tailwind و JavaScript. **بدونه تطلع الصفحة بدون تنسيق** أو يطلع خطأ "Vite manifest". |
| `migrate --force` | يطبق أي جداول جديدة. `--force` مطلوب في الإنتاج. |
| `storage:link` | يربط `public/storage` بمجلد الصور الشخصية. **بدونه ما تطلع صور الموظفين.** لو الرابط موجود يتخطاه بدون خطأ. |
| `optimize` | يكاشّ الإعدادات والمسارات والصفحات عشان السرعة. |
| `queue:restart` | **مهم:** الـ worker يحمّل الكود مرة وحدة لما يبدأ، فبدون هذا السطر يكمل يرسل الإيميلات بالكود القديم. |

> لو مفعّل **Zero-downtime deployments** في Forge، لا تمسح السكربت الافتراضي. أضف بس سطور `npm ci` و `npm run build` و `queue:restart` في المكان المناسب، لأن المسارات تختلف في هذا الوضع.

اضغط **Deploy Now** لأول نشر.

### 6. البيانات الأولية (مرة وحدة بس)

بعد أول نشر ناجح، من تبويب **Commands** في الموقع شغّل:

```bash
php artisan db:seed --force
```

ينشئ الأدوار الثلاثة وحساب المدير من قيم `ADMIN_*`.

> ❌ **لا تشغّل `DemoSeeder` على الإنتاج.** يضيف حسابات تجريبية بكلمة مرور معروفة.

### 7. الطابور (Queue Worker)

من تبويب **Processes** في الموقع ← **Add background process** ← تبويب **Queue worker**:

| الحقل | القيمة |
|---|---|
| Name | `mo3een-queue` |
| Queue Connection | `database` |
| Queue | `default` |
| Number of Processes | `1` (كافي لفريق صغير) |
| Tries | `3` |
| Backoff | `30` |
| Timeout | `60` |
| Sleep | `3` |

احفظ. Forge يشغّل الـ worker عبر Supervisor، ويرجّعه تلقائياً لو وقف أو انعاد تشغيل السيرفر.

سجلات الـ worker تلقاها في `/home/forge/.forge/` بأسماء مثل `daemon-*.log`.

> في الواجهة القديمة لـ Forge، نفس الإعدادات تحت تبويب **Queue** ← **New Worker**.

### 8. الجدولة (Scheduler)

من صفحة الموقع، تبويب **Laravel**، فعّل خيار **Laravel Scheduler**. Forge يضيف أمر `php artisan schedule:run` يشتغل كل دقيقة، ويتولى هو تشغيل الإيميل اليومي الساعة 8.

> لو ما لقيت الخيار، أضفها يدوياً من تبويب **Scheduler** في السيرفر:
> - Command: `php /home/forge/tasks.rrt.sa/artisan schedule:run`
> - User: `forge`
> - Frequency: `Every Minute`

### 9. شهادة SSL

من تبويب **SSL** في الموقع ← **Let's Encrypt** ← فعّلها للدومين.

### 10. النشر التلقائي (اختياري)

من تبويب **Deployments**، فعّل **Quick Deploy**. كل `push` على فرع `main` ينشر تلقائياً.

---

## قائمة التحقق بعد النشر

- [ ] الموقع يفتح على `https://tasks.rrt.sa` بالتنسيق الصحيح (إذا طلع بدون تنسيق، سكربت النشر ناقصه `npm run build`).
- [ ] تدخل بحساب المدير، وتغير كلمة المرور من **"حسابي"**.
- [ ] من **المستخدمين** تضيف حسابات الفريق، وتعطي كل واحد **اسم إشارة** بدون مسافات (مثل `فيصل`) عشان يشتغل معه @.
- [ ] تنشئ مشروع وتسند مهمة لزميل، **ويوصله إيميل**. لو ما وصل، شوف [حل المشاكل](#حل-المشاكل-الشائعة).
- [ ] تبويب **Processes** يبين إن الـ worker **Running**.
- [ ] خيار **Laravel Scheduler** مفعّل.
- [ ] `APP_DEBUG=false`.

---

## حل المشاكل الشائعة

### الإيميلات ما توصل

1. تأكد إن الـ worker شغال من تبويب **Processes**.
2. من تبويب **Commands** شغّل:
   ```bash
   php artisan queue:failed
   ```
   إذا فيه إيميلات فاشلة، السبب غالباً إعدادات SMTP. صحّحها في `.env`، وبعدين شغّل:
   ```bash
   php artisan optimize
   php artisan queue:restart
   php artisan queue:retry all
   ```
3. لو `queue:failed` فاضي بس جدول `jobs` فيه سجلات متكدسة، فالـ worker واقف.

### عدّلت `.env` وما تغير شيء

الإعدادات مكاشّة بسبب `optimize`. شغّل:

```bash
php artisan optimize
php artisan queue:restart
```

### الصفحة بدون تنسيق، أو خطأ "Unable to locate file in Vite manifest"

ملفات الواجهة ما انبنت. تأكد إن `npm ci` و `npm run build` موجودين في سكربت النشر، وأعد النشر.

### الإيميل اليومي ما يوصل

- تأكد إن **Laravel Scheduler** مفعّل.
- جربه يدوياً من **Commands**: `php artisan tasks:daily-digest`. لازم يكون الـ worker شغال عشان يرسل.
- الإيميل ما يروح إلا للي عنده مهام متأخرة أو مستحقة اليوم، في مشاريع غير مؤرشفة.

### نسيت كلمة مرور المدير

غيّر `ADMIN_PASSWORD` في `.env`، ومن **Commands** شغّل:

```bash
php artisan optimize
php artisan db:seed --class=AdminSeeder --force
```

### موظف ترك الشركة

من **المستخدمين** ← تعديل ← شيل علامة **"الحساب فعّال"**. يطلع من النظام فوراً حتى لو صفحته مفتوحة، ومهامه وتعليقاته تبقى.

---

## الأدوار الافتراضية

تنشأ مع `db:seed`، وتقدر تعدلها كلها من **الأدوار والصلاحيات**.

| الدور | الصلاحيات |
|---|---|
| **مدير النظام** | كل شيء. المشاريع **الخاصة** تبقى لأعضائها فقط. |
| **مدير مشاريع** | المشاريع والمهام والـ Sprints كاملة، الاجتماعات (عرض وإضافة)، وعرض المستخدمين. |
| **موظف** | عرض المشاريع وإنشاء مشاريع، المهام (عرض وإضافة وتعديل)، عرض الـ Sprints، وعرض الاجتماعات. |

> عند التحديث على نسخة شغالة، `php artisan migrate` يعطي الأدوار الموجودة صلاحيات الـ Sprints تلقائياً: اللي يقدر يعدّل المشاريع ياخذ كل صلاحيات الـ Sprints، واللي يعرض المشاريع ياخذ عرض الـ Sprints.

**داخل كل مشروع** فيه دور إضافي:

- **المالك**: يدير الإعدادات والأعضاء والأقسام، ويعتمد المهام في خطوة المراجعة.
- **العضو**: يضيف ويعدل المهام، حسب صلاحيات دوره العام.
- **المشاهد**: يشوف ويعلّق بس.

**قيود أمنية مقصودة:**

- دور "كل الصلاحيات" وحسابات مدير النظام ما يعدلها إلا مدير نظام.
- آخر مدير نظام فعّال ما يقدر ينزّل دوره أو يوقف حسابه.

---

## الـ Sprints

- **قاعدة التواريخ** لما تنضاف مهمة لـ Sprint:
  - المهمة اللي تاريخها **داخل** فترة الـ Sprint يبقى تاريخها زي ما هو.
  - اللي **بدون تاريخ**، أو تاريخها **قديم**، أو **بعد النهاية**، يصير تاريخها **آخر يوم في الـ Sprint**.
  - التاريخ القديم ينكتب في سجل نشاط المهمة.
- **المهمة في Sprint واحد بس**، وفيه **Sprint نشط واحد** في نفس الوقت. تقدر تجهّز الـ Sprints الجاية وهي "مخطط".
- **عند الإنهاء**:
  - المهام المنتهية تبقى في سجل الـ Sprint.
  - المهام اللي ما خلصت تختار لها: Sprint موجود، أو Sprint جديد بنفس المدة، أو ترجع بدون Sprint.
  - ينحفظ ملخص الـ Sprint: كم مهمة انخططت، كم خلصت، وكم انتقلت.
- **صفحة الـ Sprint** تخفي مهام المشاريع الخاصة عن غير أعضائها، بس تحسبها في نسبة التقدم.
- **التخطيط** يعرض بس المهام اللي تقدر تعدّلها.

## المرفقات

- أي أحد يقدر يعدّل المهمة يقدر يرفق ملفات: بزر **إرفاق ملف**، أو يسحب الملف ويفلته على نافذة المهمة، أو يلصق صورة (Ctrl+V).
- **الحد 2 ميجا للملف.** المتصفح يرفض الملف الأكبر قبل ما يرسله، والسيرفر يرفضه مرة ثانية لو وصل.
- **الصور تنضغط تلقائياً**: تصغر لـ 1920 بكسل للضلع الأطول وتنحفظ WebP. صورة جوال حجمها 1.8 ميجا تصير حوالي 180 كيلو. الضغط يشيل بعد بيانات الموقع (GPS) من الصورة.
- الأنواع المسموحة: صور، PDF، Word، Excel، PowerPoint، TXT، CSV، ZIP. نوع الملف ينفحص من محتواه مو من اسمه، وملفات SVG وHTML ممنوعة لأنها ممكن تحمل سكربت.
- الملفات **خاصة**: تنحفظ في `storage/app/private/attachments` وما تنفتح إلا لمن يشوف المشروع (المشروع الخاص لأعضائه بس).
- رافع الملف يقدر يحذفه، ومالك المشروع يقدر يحذف أي ملف. حذف المهمة أو المشروع يحذف ملفاته من السيرفر.
- الإعدادات في `config/attachments.php`، وتقدر تغيّرها من `.env`:

```dotenv
ATTACHMENTS_DISK=local          # أو s3 لو تبي الملفات على S3
ATTACHMENTS_MAX_KB=2048         # الحد الأقصى للملف بالكيلو
ATTACHMENTS_MAX_PER_TASK=20     # أكثر عدد ملفات في المهمة
ATTACHMENTS_IMAGE_MAX_DIMENSION=1920
ATTACHMENTS_IMAGE_QUALITY=75
```

- **على Forge**: تأكد إن `upload_max_filesize` في إعدادات PHP يساوي **2M أو أكثر** (لو رفعت الحد، ارفعه هنا بعد). وضيف مجلد `storage/app/private/attachments` للنسخ الاحتياطي، أو استخدم S3.

## الصور الشخصية

- كل موظف يضيف صورته أو يغيّرها أو يحذفها من صفحة **حسابي**، والصورة تنحفظ أول ما يختارها.
- **الصورة تتصغّر وقت الرفع مرة وحدة**: تنقص مربع من النص، وتصير 256×256 بكسل، وتنحفظ WebP. يعني صورة جوال حجمها 2 ميجا تصير تقريباً 10 إلى 20 كيلو. وإعادة الحفظ تشيل بيانات الموقع (GPS) وتعدّل صور الآيفون المقلوبة.
- **الصور عامة** (بعكس المرفقات): تنحفظ في `storage/app/public/avatars` ويرسلها nginx مباشرة بدون ما يمر الطلب على PHP، فظهورها في مئات المهام ما يحمّل السيرفر. المتصفح ينزّل صورة كل موظف مرة وحدة بس، حتى لو تكررت في الصفحة.
- **كل رفع ياخذ اسم ملف جديد** (`avatars/{id}-{عشوائي}.webp`)، والملف القديم ينحذف. وبما إن الرابط يتغير مع الصورة، نقدر نخلي المتصفح وCloudflare يحتفظون فيها سنة كاملة بدون ما يرجعون يتأكدون منها.
- اللي ما عنده صورة تطلع له الحروف الأولى من اسمه مثل قبل.
- الأنواع المسموحة: JPG وPNG وWebP، والحد 2 ميجا (نفس `ATTACHMENTS_MAX_KB`). حقل الرفع يطلب هذي الأنواع بس، فالآيفون يحوّل صور HEIC لـ JPEG بنفسه قبل ما يرسلها.
- **على Forge**:
  1. لازم يكون فيه سطر `storage:link` في سكربت النشر (شوف [سكربت النشر](#5-سكربت-النشر-deploy-script)).
  2. ضيف مجلد `storage/app/public/avatars` للنسخ الاحتياطي، أو خلّ `AVATARS_DISK=s3`.
  3. من تبويب **Files → Edit Nginx Configuration** ضيف هذا البلوك بعد سطر `location = /robots.txt` وقبل `location ~ \.php$`:

```nginx
# الصور الشخصية: اسم الملف يتغير مع كل صورة جديدة، فنخليها في الكاش سنة.
# ما نستخدم expires لأنه يضيف Cache-Control ثاني مكرر.
# nginx ما يورّث add_header للـ location اللي فيها add_header، فنعيد هيدرات الحماية هنا.
location ^~ /storage/avatars/ {
    add_header Cache-Control "public, max-age=31536000, immutable";
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-XSS-Protection "1; mode=block";
    add_header X-Content-Type-Options "nosniff";
    access_log off;
    try_files $uri =404;
}
```

- الإعدادات (المقاس والجودة والأنواع) في `config/avatars.php`.

## الوضع الداكن واللون الأساسي

- كل موظف يختار المظهر من الزر اللي جنب اسمه **أسفل القائمة الجانبية**: فاتح، داكن، أو حسب الجهاز (الافتراضي). الاختيار ينحفظ له في عمود `theme` بجدول `users`.
- المظهر ينطبق قبل ما تنرسم الصفحة (`resources/views/partials/theme-script.blade.php`)، فما فيه وميض أبيض.
- الألوان بأسماء أدوار (`bg-surface`، `text-fg-secondary`، `border-line`…) معرّفة مرة وحدة في `resources/css/app.css`، ولكل اسم قيمة للفاتح وقيمة للداكن، فما تحتاج تكتب `dark:`. التفاصيل كلها في [`DESIGN.md`](DESIGN.md).
- **اللون الأساسي** (الأزرار، المختار، التبويب، الشعار) يتغير من رقم واحد: `--primary-hue` في `resources/css/app.css` (264 أزرق هادئ، 200 تركوازي، 160 أخضر…)، وبعدها `npm run build`.

## وين تلقى الأشياء في الكود

| تبي تعدّل… | الملف |
|---|---|
| ألوان الحالات (جديد، قيد التنفيذ…) وأسماءها | `app/Enums/TaskStatus.php` |
| ألوان المشاريع والأقسام | `app/Enums/Color.php` |
| أقسام النظام في جدول الصلاحيات | `app/Enums/Module.php` |
| قوالب الأقسام عند إنشاء مشروع | `Project::TEMPLATES` في `app/Models/Project.php` |
| قواعد الصلاحيات | `app/Policies/ProjectPolicy.php` |
| تغيير الحالة والمراجعة والإشعارات | `app/Support/TaskWorkflow.php` |
| قواعد الـ Sprints (التواريخ، البدء، الإنهاء) | `app/Support/SprintPlanner.php` |
| حد حجم المرفقات وضغط الصور | `config/attachments.php` و `app/Support/ImageCompressor.php` |
| الصور الشخصية: مقاسها وحفظها وشكلها | `config/avatars.php` و `app/Support/AvatarUploader.php` و `resources/views/components/avatar.blade.php` |
| نوافذ التأكيد (SweetAlert): شكلها وألوانها | `resources/js/confirm.js` |
| صف المهمة في الـ List وقائمته المشتركة | `app/Livewire/Projects/TaskRow.php` و `resources/views/livewire/projects/task-row.blade.php` و `rowMenu` في `resources/js/app.js` |
| قراءة سطور الاجتماع (@، التواريخ، #) | `app/Support/MeetingParser.php` |
| الشاشات | `resources/views/livewire/` |
| منطق الشاشات | `app/Livewire/` |
| المكونات المشتركة (زر، نافذة، قائمة منسدلة) | `resources/views/components/` |
| الألوان والخط والمقاسات (design tokens) | `resources/css/app.css` و `DESIGN.md` |
| رسائل التحقق بالعربي | `lang/ar/validation.php` |
| موعد الإيميل اليومي | `routes/console.php` |

**نوافذ التأكيد:** أي زر فيه `wire:confirm="سؤال؟"` يطلع له SweetAlert بألوان البرنامج (فاتح أو داكن). تقدر تضيف للزر `data-confirm-text="سطر توضيحي"` و `data-confirm-button="نص زر التأكيد"`. أزرار الحذف تطلع حمراء تلقائياً، والباقي بلون `primary`، وتقدر تحدد بـ `data-confirm-variant="danger"` أو `"primary"`.

التصميم كله بكلاسات **Tailwind** مباشرة داخل ملفات Blade. بعد أي تعديل على الواجهة، شغّل `npm run dev` في التطوير، أو `npm run build` قبل النشر.
