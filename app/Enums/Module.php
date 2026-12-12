<?php

namespace App\Enums;

/**
 * The system areas that appear as rows in the roles permission table.
 */
enum Module: string
{
    case Projects = 'projects';
    case Tasks = 'tasks';
    case Sprints = 'sprints';
    case Meetings = 'meetings';
    case Users = 'users';
    case Roles = 'roles';

    public function label(): string
    {
        return match ($this) {
            self::Projects => 'المشاريع',
            self::Tasks => 'المهام',
            self::Sprints => 'الـ Sprints',
            self::Meetings => 'الاجتماعات',
            self::Users => 'المستخدمين',
            self::Roles => 'الأدوار والصلاحيات',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Projects => 'عرض المشاريع العامة، إنشاء مشاريع، وتعديل أو حذف أي مشروع عام',
            self::Tasks => 'إضافة وتعديل وحذف المهام داخل المشاريع اللي هو عضو فيها',
            self::Sprints => 'عرض الـ Sprints، تخطيطها وإضافة المهام لها، بدؤها وإنهاؤها',
            self::Meetings => 'عرض محاضر الاجتماعات وإنشاء اجتماعات جديدة',
            self::Users => 'إدارة حسابات الموظفين',
            self::Roles => 'إدارة الأدوار وجدول الصلاحيات',
        };
    }
}
