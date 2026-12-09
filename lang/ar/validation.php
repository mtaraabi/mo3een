<?php

/**
 * Arabic validation messages for the rules this app uses. Add more lines here when a new rule is used.
 */
return [
    'array' => 'حقل :attribute لازم يكون قائمة.',
    'boolean' => 'حقل :attribute لازم يكون نعم أو لا.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'date' => 'حقل :attribute لازم يكون تاريخ صحيح.',
    'email' => 'حقل :attribute لازم يكون بريد إلكتروني صحيح.',
    'enum' => 'القيمة المختارة في :attribute غير صحيحة.',
    'exists' => 'القيمة المختارة في :attribute غير موجودة.',
    'in' => 'القيمة المختارة في :attribute غير صحيحة.',
    'integer' => 'حقل :attribute لازم يكون رقم.',
    'max' => [
        'array' => 'حقل :attribute ما يتجاوز :max عناصر.',
        'numeric' => 'حقل :attribute ما يتجاوز :max.',
        'string' => 'حقل :attribute ما يتجاوز :max حرف.',
    ],
    'min' => [
        'array' => 'حقل :attribute لازم فيه :min عناصر على الأقل.',
        'numeric' => 'حقل :attribute لازم يكون :min على الأقل.',
        'string' => 'حقل :attribute لازم يكون :min أحرف على الأقل.',
    ],
    'regex' => 'صيغة :attribute غير صحيحة.',
    'required' => 'حقل :attribute مطلوب.',
    'string' => 'حقل :attribute لازم يكون نص.',
    'unique' => 'قيمة :attribute مستخدمة من قبل.',

    'attributes' => [
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'name' => 'الاسم',
        'title' => 'العنوان',
        'description' => 'الوصف',
        'heldOn' => 'التاريخ',
        'date' => 'التاريخ',
        'current_password' => 'كلمة المرور الحالية',
    ],
];
