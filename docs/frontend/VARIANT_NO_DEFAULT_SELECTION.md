# اختيار المتغيّرات — بدون افتراضي (Web + Flutter)

> **أرسلوا هذا الملف لفريق الويب و Flutter.**  
> Base: `/api/user` — **ما في endpoint جديد**  
> **آخر تحديث:** 28 تشرين الثاني 2026  
> مرتبط: [`product-variants-storefront-update.md`](./product-variants-storefront-update.md) · [`WEB_PRODUCT_THUMBNAIL.md`](./WEB_PRODUCT_THUMBNAIL.md) · [`FLUTTER_PRODUCT_THUMBNAIL.md`](./FLUTTER_PRODUCT_THUMBNAIL.md)

---

## المشكلة

اختيار أول متغيّر تلقائياً يخلي المستخدم يضيف للسلة بدون ما ينتبه لأي لون/مقاس اختار.  
**ممنوع** الافتراضي إذا المنتج فيه صفات.

---

## الحقل من الباك

```http
GET /api/user/products/{id}
```

| الحقل | متى `true` | المعنى |
|-------|------------|--------|
| `requires_variant_selection` | يوجد متغيّر نشط بـ `attributes_values_ids` غير فاضي | لازم المستخدم يختار الصفات يدوياً قبل السلة |
| `requires_variant_selection` | `false` | منتج بلا صفات — اختاروا `shop_variants[0]` تلقائياً |

`attributes_map` غير فاضي ≈ نفس الإشارة. استخدموا الحقل الصريح إن وُجد.

---

## قواعد UX

### 1) منتج بمتغيّرات (`requires_variant_selection === true`)

1. **لا تختاروا** أي قيمة افتراضية (لون / مقاس / …).
2. حالة الاختيار الابتدائية = `{}` / فارغة → `selectedVariant = null`.
3. المعرض الابتدائي = صور المنتج فقط:
   - `product.images`
   - وإلا `product.thumbnail`
4. **لا** تستخدموا صور `shop_variants[0]` قبل الاختيار.
5. زر «أضف للسلة»:
   - إذا ما في اختيار كامل → **ما ترسلوا** الطلب؛ اعرضوا رسالة:
     - ar: `يجب اختيار المتغيرات أولاً`
     - en: `Please select the options first`
   - بعد اختيار كل الصفات ومطابقة متغيّر صالح → أضيفوا للسلة كالعادة.
6. عند اختيار متغيّر كامل:
   - حدّثوا السعر / الخصم / الكمية / SKU من ذلك المتغيّر.
   - إذا `has_variant_images === true` → اعرضوا `selected.images`.
   - وإلا ابقوا على `product.images` / `thumbnail`.

### 2) منتج بلا صفات (`requires_variant_selection === false`)

- أخفوا الـ picker.
- اختاروا `shop_variants[0]` تلقائياً (مثل السابق).
- السلة تعمل مباشرة إذا `id` و `shop_id` و `quantity > 0`.

---

## أمثلة

### Web

```js
const needsPick = product.requires_variant_selection === true;
const [selection, setSelection] = useState({}); // attribute → value
const selected = needsPick
  ? findSelectedVariant(product.shop_variants, selection)
  : product.shop_variants?.[0] ?? null;

const gallery =
  selected?.has_variant_images && selected.images?.length
    ? selected.images
    : product.images?.length
      ? product.images
      : product.thumbnail
        ? [{ path: product.thumbnail }]
        : [];

function onAddToCart() {
  if (needsPick && !selected) {
    toast.error(locale === 'ar'
      ? 'يجب اختيار المتغيرات أولاً'
      : 'Please select the options first');
    return;
  }
  // POST /cart/items { shop_product_variant_id: selected.id, quantity }
}
```

### Flutter

```dart
final needsPick = product.requiresVariantSelection;
ShopVariant? selected = needsPick
    ? findVariant(product.shopVariants, selection)
    : product.shopVariants.firstOrNull;

List<String> galleryPaths() {
  if (selected?.hasVariantImages == true &&
      (selected!.images?.isNotEmpty ?? false)) {
    return selected!.images!.map((e) => e.path).toList();
  }
  if (product.images.isNotEmpty) {
    return product.images.map((e) => e.path).toList();
  }
  return product.thumbnail != null ? [product.thumbnail!] : [];
}

Future<void> addToCart() async {
  if (needsPick && selected == null) {
    showSnackBar(l10n.selectVariantsFirst); // يجب اختيار المتغيرات أولاً
    return;
  }
  // POST cart/items
}
```

---

## Checklist

- [ ] `requires_variant_selection` مقروء في موديل تفاصيل المنتج
- [ ] لا pre-select لأول لون/مقاس عند وجود صفات
- [ ] المعرض الابتدائي = صور المنتج / المصغّرة
- [ ] بعد الاختيار → صور المتغيّر إن وُجدت
- [ ] ضغط السلة بدون اختيار → رسالة، بدون API call
- [ ] منتج بلا صفات → سلوك قديم (`shop_variants[0]`)

---

## ملخص

```
requires_variant_selection?
  ├─ true  → selected = null · صور المنتج · رسالة عند السلة حتى يختار
  └─ false → selected = shop_variants[0] · السلة مباشرة
```
