# ويب — السلة تتبع الحساب عبر الأجهزة

> **أرسلوا هذا الملف لفريق الويب فقط.**  
> **آخر تحديث:** 28 تشرين الثاني 2026  
> Base: `/api/user` + توكن مستخدم  
> Checkout / أقل طلب: [`WEB_CART_CHECKOUT_DELIVERY.md`](./WEB_CART_CHECKOUT_DELIVERY.md)

السلة **على السيرفر** مربوطة بـ `user_id`. الكمبيوتر والموبايل ونفس الحساب = نفس السلة.  
`localStorage` كاش عرض فقط للمسجّل — **مو** مصدر الحقيقة.

---

## القاعدة

| الحالة | المصدر |
|--------|--------|
| ضيف (بدون توكن) | سلة محلية فقط |
| مسجّل دخول | `GET /api/user/cart` دائماً |
| بعد login / OTP | `POST /api/user/cart/merge` ثم `GET /api/user/cart` |
| بعد الطلب الناجح أو تفريغ السلة | `DELETE /api/user/cart` حتى تفضي على كل جهاز |

**ممنوع** عرض سلة `localStorage` لمستخدم مسجّل بدون سحب السيرفر أولاً. هيك بتظهر فاضية على جهاز ثاني.

---

## الـ Endpoints

| Method | Path | متى |
|--------|------|-----|
| `GET` | `/api/user/cart` | فتح الموقع / فتح السلة / بعد أي مزامنة |
| `POST` | `/api/user/cart/items` | إضافة من صفحة المنتج (`mode` اختياري) |
| `POST` | `/api/user/cart/merge` | مرة بعد login أو OTP (سلة الضيف → الحساب) |
| `PUT` | `/api/user/cart/items/{id}` | تغيير كمية / ملاحظة — `{id}` = `items[].id` من السيرفر |
| `DELETE` | `/api/user/cart/items/{id}` | حذف سطر |
| `DELETE` | `/api/user/cart` | تفريغ السلة على كل الأجهزة |

كلها تحتاج `Authorization: Bearer {token}`.

---

## 1) بعد تسجيل الدخول أو OTP

1. خذوا أسطر الضيف المحلية (إن وجدت).
2. `POST /api/user/cart/merge`:

```json
{
  "items": [
    {
      "shop_product_variant_id": 12,
      "quantity": 2,
      "note": "بدون كيس"
    }
  ]
}
```

3. الكمية = `max(الموجود على السيرفر, الوارد)` — **مو** مجموع. آمن تكرار الطلب.
4. بعد النجاح: `GET /api/user/cart` واستبدلوا الحالة المحلية بالكامل بـ `data`.

إذا ما في سلة ضيف: تخطّوا الـ merge واستدعوا `GET` مباشرة.

---

## 2) عند فتح الموقع والمستخدم مسجّل

توكن محفوظ من جلسة سابقة؟ فوراً:

```http
GET /api/user/cart
```

ارسموا `data.items` و`data.cart_type` و`recipe_id` / `admin_basket_id` / … كما رجعت.  
لا تعتمدوا على كاش الجهاز القديم.

---

## 3) شكل الرد (كافٍ لرسم السلة بلا صفحة المنتج)

```json
{
  "status": true,
  "message": "...",
  "data": {
    "items": [
      {
        "id": 55,
        "shop_product_variant_id": 12,
        "product_id": 3,
        "shop_id": 1,
        "shop": { "id": 1, "name": "Shop" },
        "name": "Shirt",
        "image": "https://...",
        "quantity": 2,
        "note": "بدون كيس",
        "extras": [],
        "unit_price": { "amount": 25, "currency": "USD", "symbol": "$", "formatted": "$ 25.00" },
        "line_total": { "amount": 50, "currency": "USD", "symbol": "$", "formatted": "$ 50.00" },
        "sku": "TIK-SHIRT-BLU-M",
        "model": "MDL-2219",
        "available_quantity": 8,
        "is_instant_delivery": false,
        "category_id": 4,
        "attributes": [],
        "unavailable": false,
        "unavailable_reason": null
      }
    ],
    "cart_type": "default",
    "recipe_id": null,
    "admin_basket_id": null,
    "admin_schedule_basket_id": null,
    "basket_schedule_id": null,
    "checkout": { }
  }
}
```

| حقل | استخدام |
|-----|---------|
| `items[].id` | `PUT` / `DELETE` لهذا السطر من أي جهاز |
| `unit_price` / `line_total` | اعرضوا `formatted` — الأسعار من السيرفر مو قفل محلي |
| `unavailable: true` | عطّلوا الإتمام واعرضوا `unavailable_reason` |
| `cart_type` + الـ ids | نفس سياق السلة (وصفة / سلة إدارية / …) |

`checkout` كما في [`WEB_CART_CHECKOUT_DELIVERY.md`](./WEB_CART_CHECKOUT_DELIVERY.md).

---

## 4) الإضافة والتعديل والتفريغ (مسجّل)

**إضافة** من صفحة المنتج:

```http
POST /api/user/cart/items
```

```json
{
  "shop_product_variant_id": 12,
  "quantity": 1,
  "mode": "add",
  "note": null,
  "extras": []
}
```

| `mode` | المعنى |
|--------|--------|
| `add` (افتراضي) | يضيف على الكمية الموجودة |
| `set` | يثبت الكمية (آمن للتكرار بدون تضخيم) |

بعد الإضافة: أعيدوا `GET /api/user/cart` (أو حدّثوا السطر من رد الـ POST إن رجّع المورد).

**تعديل كمية** — استخدموا `id` السيرفر:

```http
PUT /api/user/cart/items/55
{ "quantity": 4, "note": "بدون كيس" }
```

إذا ما عندكم `id` بعد: `POST …/items` مع `"mode": "set"`.

**حذف سطر:** `DELETE /api/user/cart/items/55`  
**تفريغ:** `DELETE /api/user/cart`  
**بعد طلب ناجح:** نفس التفريغ حتى الموبايل ما يضل يشوف المنتجات.

---

## 5) تسجيل الخروج

امسحوا الكاش المحلي فقط. **لا** تستدعوا `DELETE /api/user/cart` عند الخروج — السلة تبقى على الحساب لجهاز ثاني.

---

## Checklist

- [ ] ضيف: سلة محلية فقط
- [ ] بعد login / OTP: `merge` ثم `GET` واستبدال الحالة المحلية
- [ ] جلسة محفوظة: `GET /api/user/cart` عند الإقلاع
- [ ] إضافة/تعديل/حذف/تفريغ تذهب للـ API مع التوكن
- [ ] `items[].id` من السيرفر لـ `PUT`/`DELETE`
- [ ] `merge` ما يتكرر بـ `POST /items` (وضع `add`) عشان ما تتضاعف الكميات
- [ ] خروج = مسح محلي فقط؛ طلب ناجح أو تفريغ = `DELETE /api/user/cart`
- [ ] جهاز ثاني بنفس الحساب يشوف نفس الأسطر
