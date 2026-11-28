# ويب — لغة العرض وعملة العرض الافتراضية

> **أرسلوا هذا الملف لفريق الويب.**  
> Base: `/api/user`  
> الداشبورد: [`DASHBOARD_DISPLAY_DEFAULTS.md`](./DASHBOARD_DISPLAY_DEFAULTS.md)

الأدمن يختار لغة العرض الافتراضية وعملة العرض الافتراضية (من إعدادات العرض أو علامة `is_default` على العملة). الموقع يقرأهما عند أول زيارة، قبل ما الزائر يختار بنفسه.

**ممنوع** تثبيت العملة على `SYP` (أو أي كود) في الكود أو كـ fallback ثابت. الافتراضي الحقيقي من الـ API فقط.

---

## أول زيارة

`GET /api/user/display-settings` بدون تسجيل.

```json
{
  "language": { "id": 1, "code": "ar", "native_name": "العربية", "direction": "rtl", "flag_icon": "🇸🇦", "is_default": true },
  "currency": { "id": 1, "code": "USD", "name": "US Dollar", "symbol": "$", "exchange_rate": "1.000000", "is_default": true },
  "languages": [],
  "currencies": []
}
```

إذا ما في لغة/عملة محفوظة عند الزائر:

1. خذوا `language.code` وابعثوه في كل طلب داخل `Accept-Language`.
2. اتجاه الصفحة من `language.direction` (`rtl` أو `ltr`).
3. **عملة العرض النشطة** = `currency.code` (مثال: `USD`). احفظوها محلياً كقيمة ابتدائية فقط.
4. الأسعار الأساسية من الحقول المحوّلة:
   - `price` + `currency` + `currency_symbol` + `price_formatted`
   - أو `price_currencies[activeCode].formatted`
5. `price_currencies.USD` و `price_currencies.SYP` موجودان دائماً للمقارنة — **لا** تعني إن العرض لازم يكون سوري.

إذا الزائر اختار لغة من `languages`، احفظوا `code` محلياً وابعثوه بـ `Accept-Language`. هذا الاختيار يبقى على جهازه وما يتبدل لما الأدمن يغيّر الافتراضي.

قائمة التبديل في الهيدر من `languages` و`currencies`. العنصر الافتراضي هو `language` و`currency`.

---

## كيف تعرضوا السعر (سبب ظهور السوري بالغلط)

| غلط | صح |
|-----|-----|
| `useSyp = true` ثابت / fallback `SYP` | `activeCode` من `display-settings` أو اختيار المستخدم |
| عرض `price_currencies.SYP` دائماً كأساسي | عرض `price_formatted` أو `price_currencies[activeCode]` |
| تجاهل `currency` في رد المنتج | `product.currency` / `variant.currency` = عملة العرض الحالية من الباك |

```js
// أول زيارة / بعد refresh بدون تفضيل محفوظ
const settings = await get('/api/user/display-settings');
let activeCode = localStorage.getItem('currency_code')
  ?? settings.currency.code; // USD إذا الأدمن حاطها افتراضي

function formatMoney(item, code = activeCode) {
  const after = item.price_after_discount_currencies?.[code]
    ?? item.price_currencies?.[code];
  if (after?.formatted) return after.formatted;
  // الحقول المحوّلة مسبقاً لعملة العرض
  if (item.currency === code && item.price_formatted) return item.price_formatted;
  return null;
}
```

لما المستخدم يبدّل العملة من الهيدر: حدّثوا `activeCode` محلياً **فوراً** لإعادة رسم الأسعار. للحساب المسجّل لازم كمان `POST …/update-currency` (تحت).

---

## عملة الحساب (مهم — لا تنسوا)

تغيير العملة في الواجهة **بدون** طلب API = تغيير مؤقت على الجهاز. بعد سكر الموقع وإعادة فتحه:

- زائر → يرجع لـ `display-settings.currency` (اللي الأدمن حاطه، مو بالضرورة SYP)
- مسجّل وما حفظ عبر API → نفس الشي يرجع للافتراضي العام

### عند اختيار عملة والحساب مسجّل دخول

```http
POST /api/user/currencies/update-currency
Authorization: Bearer {token}
Content-Type: application/json

{ "currency_id": 1 }
```

هذا الطلب هو الوحيد اللي يحفظ التفضيل على الحساب (`preference_source: user`). بعده الأسعار تبقى بعملته حتى لو الأدمن غيّر الافتراضي.

### عند فتح الموقع والحساب مسجّل دخول

```http
GET /api/user/currencies/my-currency
Authorization: Bearer {token}
```

| `preference_source` | المعنى | من وين تعرضوا العملة |
|---------------------|--------|----------------------|
| `user` | الحساب اختار عملة | من `my-currency` |
| `default` | ما في اختيار صريح | من `display-settings.currency` |

**ممنوع** تعتمدوا على `display-settings.currency` وحدها بعد تسجيل الدخول — هيدا الافتراضي العام، مو عملة الحساب.

### زائر بلا حساب

`display-settings.currency` فقط. ما في حفظ عملة على السيرفر للزائر.

### Checklist سريع

- [ ] ما في `SYP` مكتوب كافتراضي في الكود
- [ ] أول زيارة → `display-settings.currency.code`
- [ ] السعر الأساسي من `price_formatted` أو `price_currencies[activeCode]`
- [ ] تبديل العملة وأنت مسجّل → `POST …/update-currency`
- [ ] Bootstrap مع توكن → `GET …/my-currency` ثم اعرضوا حسب `preference_source`
- [ ] بدون توكن → `display-settings.currency`
- [ ] بعد refresh يرجع من الـ API / التخزين المحلي المبني على الـ API — مو قيمة ثابتة
