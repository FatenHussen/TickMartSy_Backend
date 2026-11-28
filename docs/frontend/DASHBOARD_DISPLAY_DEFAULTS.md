# الداشبورد — لغة العرض وعملة العرض

> **أرسلوا هذا الملف لفريق الداشبورد.**  
> Base: `/api/admin` + Admin token  
> ويب: [`WEB_DISPLAY_DEFAULTS.md`](./WEB_DISPLAY_DEFAULTS.md)

في الإعدادات خياران: لغة العرض الافتراضية، وعملة العرض الافتراضية. الحفظ يطبّقهما على الموقع للزائر ولأي حساب ما اختار عملة بنفسه.

نفس أثر وضع `is_default` من شاشة العملات: عملة واحدة نشطة افتراضية. إذا حطّيتوا دولار افتراضي والموقع بعدّه يعرض سوري → المشكلة من الويب (تثبيت SYP)، مو من الداشبورد — انظروا [`WEB_DISPLAY_DEFAULTS.md`](./WEB_DISPLAY_DEFAULTS.md).

القائمة تعرض اللغات والعملات **النشطة** فقط. تفعيل لغة أو عملة يبقى من شاشتي اللغات والعملات.

---

## القراءة

`GET /api/admin/display-settings`

```json
{
  "language_id": 1,
  "currency_id": 2,
  "language": { "id": 1, "code": "ar", "native_name": "العربية", "direction": "rtl", "is_default": true },
  "currency": { "id": 2, "code": "SYP", "name": "ليرة سورية", "symbol": "ل.س", "is_default": true },
  "languages": [],
  "currencies": []
}
```

- القائمة الأولى: `languages`، القيمة المختارة `language_id`. اعرضوا `native_name`.
- القائمة الثانية: `currencies`، القيمة المختارة `currency_id`. اعرضوا `name` و`symbol`.

## الحفظ

`PUT /api/admin/display-settings`

```json
{
  "language_id": 2,
  "currency_id": 3
}
```

الاثنان مطلوبان، ومن القوائم النشطة فقط. لغة أو عملة موقفة ترجع `422`. بعد `200` الموقع يقرأ القيمة الجديدة مباشرة.

صلاحية القراءة `systemsetting.view` والحفظ `systemsetting.update`، نفس إعدادات النظام.
