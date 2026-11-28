# الداشبورد — تفاصيل المنتج داخل الطلب

> **أرسلوا هذا الملف لفريق الداشبورد.**  
> **آخر تحديث:** 28 تشرين الثاني 2026  
> Base: `/api/admin` + Admin token  
> **الباك جاهز** — الحقول موجودة في `GET /api/admin/orders/{id}/get_one`  
> حالة الطلب: [`DASHBOARD_ORDER_STATUS.md`](./DASHBOARD_ORDER_STATUS.md)

في **قسم الطلبات**، عند عرض منتجات الطلب يجب أن يظهر تحت كل منتج المعلومات التالية. كلها جاهزة من الـ API — لا طلبات باك إضافية.

---

## المصدر

```http
GET /api/admin/orders/{id}/get_one
Authorization: Bearer {admin_token}
```

المنتجات داخل `data.items[]`.

---

## ماذا تعرضوا تحت كل منتج

| العرض (عربي) | الحقل في API | ملاحظات |
|--------------|--------------|---------|
| المتجر | `shop.name` | `shop.id` موجود أيضاً |
| رقم المنتج | `product_id` | **اضغط عليه** → افتح نافذة/صفحة المنتج (`GET /api/admin/products/{product_id}/get_one` أو مسار المنتج عندكم) |
| Sku | `sku` | قد يكون `null` لطلبات قديمة جداً |
| المتغيرات المطلوبة | `attributes` أو `variant_attributes` | نفس المحتوى. اعرضوا `attribute` + `value` (وإن وُجد `hex` للون) |
| رقم الموديل إن وجد | `model` | أخفوه إذا `null` أو فارغ |
| العدد المتوفر منه | `available_quantity` | مخزون المتغيّر **وقت إنشاء الطلب** — مو الكمية المطلوبة `quantity` |

`quantity` = الكمية اللي الزبون طلبها.  
`available_quantity` = الكمية المتوفرة في المخزون عند الطلب.

---

## مثال عنصر من `items[]`

```json
{
  "id": 12,
  "product_name": "Jeans",
  "product_id": 44,
  "sku": "JEANS-RED-M",
  "model": "SM-S911B",
  "available_quantity": 50,
  "quantity": 2,
  "shop": {
    "id": 3,
    "name": "متجر النور"
  },
  "attributes": [
    {
      "id": 10,
      "attribute": "Color",
      "value": "Red",
      "type": "color",
      "hex": "#FF0000"
    },
    {
      "id": 11,
      "attribute": "Size",
      "value": "M",
      "type": "text",
      "hex": null
    }
  ],
  "variant_attributes": []
}
```

`variant_attributes` و`attributes` نفس البيانات؛ استخدموا أحدهما.

---

## سلوك الواجهة المطلوب

1. تحت اسم المنتج (أو بجانبه) اعرضوا الأسطر الستة أعلاه — حتى لو الاسم ظاهر أصلاً.
2. `product_id` رابط أو زر يفتح نافذة المنتج (مودال أو صفحة تفاصيل).
3. إذا `model` فاضي → لا تعرضوا سطر «رقم الموديل».
4. إذا `available_quantity` = `null` → اعرضوا «—» أو أخفوا السطر (طلبات قبل لقطة المخزون).
5. لا تخلطوا `quantity` مع `available_quantity`.

---

## Checklist

- [ ] تحت كل منتج في تفاصيل الطلب: المتجر · رقم المنتج · SKU · المتغيرات · الموديل (إن وجد) · العدد المتوفر
- [ ] الضغط على `product_id` يفتح نافذة المنتج
- [ ] المتغيرات من `attributes` / `variant_attributes`
- [ ] `available_quantity` للعرض كمخزون وقت الطلب — مو `quantity`
