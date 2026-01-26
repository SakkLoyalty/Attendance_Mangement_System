<?php

namespace App\Helpers;

class NavigationHelper
{
    public static function getNavigationForRole($role)
    {
        $navigation = [
            'admin' => [
                ['name' => 'Dashboard', 'route' => 'dashboard.admin', 'icon' => 'dashboard'],
                ['name' => 'Staff Management', 'route' => 'staff.index', 'icon' => 'users'],
                ['name' => 'Majors', 'route' => 'majors.index', 'icon' => 'book'],
                ['name' => 'Programs', 'route' => 'programs.index', 'icon' => 'clipboard'],
                ['name' => 'Subjects', 'route' => 'subjects.index', 'icon' => 'book'],
                ['name' => 'Teachers', 'route' => 'teachers.index', 'icon' => 'users'],
                ['name' => 'Generations', 'route' => 'generations.index', 'icon' => 'document'],
                ['name' => 'Classes', 'route' => 'classes.index', 'icon' => 'building'],
                ['name' => 'Schedules', 'route' => 'schedules.index', 'icon' => 'calendar'],
                ['name' => 'Students', 'route' => 'students.index', 'icon' => 'users'],
                ['name' => 'Attendance', 'route' => 'attendances.index', 'icon' => 'clipboard-check'],
            ],
            'staff' => [
                ['name' => 'Dashboard', 'route' => 'dashboard.staff', 'icon' => 'dashboard'],
                ['name' => 'Majors', 'route' => 'majors.index', 'icon' => 'book'],
                ['name' => 'Programs', 'route' => 'programs.index', 'icon' => 'clipboard'],
                ['name' => 'Subjects', 'route' => 'subjects.index', 'icon' => 'book'],
                ['name' => 'Teachers', 'route' => 'teachers.index', 'icon' => 'users'],
                ['name' => 'Generations', 'route' => 'generations.index', 'icon' => 'document'],
                ['name' => 'Classes', 'route' => 'classes.index', 'icon' => 'building'],
                ['name' => 'Schedules', 'route' => 'schedules.index', 'icon' => 'calendar'],
                ['name' => 'Students', 'route' => 'students.index', 'icon' => 'users'],
                ['name' => 'Attendance', 'route' => 'attendances.index', 'icon' => 'clipboard-check'],
            ],
            'student' => [
                ['name' => 'Dashboard', 'route' => 'dashboard.student', 'icon' => 'dashboard'],
                ['name' => 'Attendance', 'route' => 'student.attendance', 'icon' => 'attendance'],
                // ['name' => 'My Schedule', 'route' => 'students.my-schedule', 'icon' => 'calendar'],
                ['name' => 'My Class', 'route' => 'students.my-class', 'icon' => 'building'],
            ],
            'teacher' => [
                ['name' => 'Dashboard', 'route' => 'dashboard.teacher', 'icon' => 'dashboard'],
                ['name' => 'Attendance', 'route' => 'teacher.attendance', 'icon' => 'attendance'],
                ['name' => 'Teaching History', 'route' => 'teacher.teaching.history', 'icon' => 'document'],
                ['name' => 'Schedule', 'route' => 'teacher.schedule', 'icon' => 'calendar'],

            ]
        ];

        return $navigation[$role] ?? [];
    }
}
