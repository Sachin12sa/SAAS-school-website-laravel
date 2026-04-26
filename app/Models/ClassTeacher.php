<?php

namespace App\Models;

/**
 * ClassTeacher — thin alias over AssignClassTeacherModel.
 * Points to the existing `assign_class_teachers` table.
 * Use AssignClassTeacherModel for its static query helpers.
 * Use this model for Eloquent relations / TeacherScopeService.
 */
class ClassTeacher extends AssignClassTeacherModel
{
    // Inherits table = 'assign_class_teachers', fillable, relations from parent.
    // HasTenantScope added to parent — applies here automatically.
}
