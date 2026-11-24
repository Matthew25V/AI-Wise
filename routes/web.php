<?php

declare(strict_types=1);

use App\Controllers\ActivityController;
use App\Controllers\AdminController;
use App\Controllers\AnnouncementController;
use App\Controllers\AssessmentController;
use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\FileController;
use App\Controllers\LessonController;
use App\Controllers\ModuleController;
use App\Controllers\PublicController;
use App\Controllers\ReportController;
use App\Controllers\StudentController;
use App\Controllers\TeacherController;
use App\Core\Router;

return static function (Router $router): void {
    // Public & Authentication
    $router->get('/', [PublicController::class, 'home']);
    $router->get('/setup', [AuthController::class, 'showSetup']);
    $router->post('/setup', [AuthController::class, 'setup']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/login/quick', [AuthController::class, 'quickLogin']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/change-password', [AuthController::class, 'showChangePassword']);
    $router->post('/change-password', [AuthController::class, 'changePassword']);
    $router->get('/profile', [AuthController::class, 'showProfile']);
    $router->post('/profile', [AuthController::class, 'updateProfile']);

    // Protected private file downloads
    $router->get('/files/submission/{id}', [FileController::class, 'downloadSubmissionFile']);

    // Student routes
    $router->get('/student/dashboard', [StudentController::class, 'dashboard']);
    $router->get('/student/modules', [StudentController::class, 'modules']);
    $router->get('/student/announcements', [StudentController::class, 'announcements']);
    $router->get('/student/survey/{type}', [StudentController::class, 'showSurvey']);
    $router->post('/student/survey/{type}', [StudentController::class, 'submitSurvey']);
    $router->get('/student/prompt-lab', [StudentController::class, 'promptLab']);
    $router->get('/student/notes', [StudentController::class, 'notes']);
    $router->get('/student/modules/{id}', [ModuleController::class, 'show']);
    $router->get('/student/lessons/{id}', [LessonController::class, 'show']);
    $router->post('/student/lessons/{id}/complete', [LessonController::class, 'complete']);
    $router->post('/student/lessons/{id}/quiz', [LessonController::class, 'submitQuiz']);
    $router->post('/student/lessons/{id}/note', [LessonController::class, 'saveNote']);
    $router->get('/student/modules/{id}/activity', [ActivityController::class, 'show']);
    $router->post('/student/modules/{id}/activity', [ActivityController::class, 'submit']);
    $router->get('/student/modules/{id}/assessment', [AssessmentController::class, 'overview']);
    $router->post('/student/modules/{id}/assessment/start', [AssessmentController::class, 'start']);
    $router->get('/student/assessments/attempt/{id}', [AssessmentController::class, 'take']);
    $router->post('/student/assessments/attempt/{id}/submit', [AssessmentController::class, 'submit']);
    $router->get('/student/assessments/attempt/{id}/review', [AssessmentController::class, 'review']);

    // Teacher routes
    $router->get('/teacher/dashboard', [TeacherController::class, 'dashboard']);
    $router->get('/teacher/sections', [TeacherController::class, 'sections']);
    $router->get('/teacher/sections/{id}', [TeacherController::class, 'sectionDetail']);
    $router->get('/teacher/students/{id}', [TeacherController::class, 'studentDetail']);
    $router->get('/teacher/reviews', [TeacherController::class, 'reviews']);
    $router->get('/teacher/reviews/{id}', [TeacherController::class, 'reviewDetail']);
    $router->post('/teacher/reviews/{id}', [TeacherController::class, 'submitReview']);
    $router->get('/teacher/announcements', [AnnouncementController::class, 'teacherIndex']);
    $router->post('/teacher/announcements', [AnnouncementController::class, 'store']);
    $router->post('/teacher/announcements/{id}/delete', [AnnouncementController::class, 'delete']);
    $router->get('/teacher/reports', [ReportController::class, 'teacherIndex']);
    $router->get('/teacher/reports/generate', [ReportController::class, 'generate']);

    // Administrator routes
    $router->get('/admin/dashboard', [AdminController::class, 'dashboard']);
    $router->get('/admin/users', [AdminController::class, 'users']);
    $router->post('/admin/users', [AdminController::class, 'createUser']);
    $router->post('/admin/users/bulk-import', [AdminController::class, 'bulkImportUsers']);
    $router->get('/admin/users/credentials-print', [AdminController::class, 'printCredentials']);
    $router->get('/admin/users/{id}/edit', [AdminController::class, 'editUserForm']);
    $router->post('/admin/users/{id}/update', [AdminController::class, 'updateUser']);
    $router->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUserStatus']);
    $router->post('/admin/users/{id}/reset-password', [AdminController::class, 'resetUserPassword']);

    $router->get('/admin/academics', [AdminController::class, 'academics']);
    $router->post('/admin/grades', [AdminController::class, 'createGrade']);
    $router->post('/admin/sections', [AdminController::class, 'createSection']);
    $router->post('/admin/sections/{id}/update', [AdminController::class, 'updateSection']);
    $router->post('/admin/enrollments', [AdminController::class, 'assignStudent']);
    $router->post('/admin/teacher-assignments', [AdminController::class, 'assignTeacher']);
    $router->post('/admin/teacher-assignments/remove', [AdminController::class, 'removeTeacherAssignment']);

    $router->get('/admin/content', [AdminController::class, 'content']);
    $router->get('/admin/content/modules/{id}', [AdminController::class, 'editModuleForm']);
    $router->post('/admin/content/modules/{id}', [AdminController::class, 'updateModule']);
    $router->get('/admin/content/lessons/{id}', [AdminController::class, 'editLessonForm']);
    $router->post('/admin/content/lessons/{id}', [AdminController::class, 'updateLesson']);
    $router->get('/admin/content/activities/{id}', [AdminController::class, 'editActivityForm']);
    $router->post('/admin/content/activities/{id}', [AdminController::class, 'updateActivity']);
    $router->get('/admin/content/assessments/{id}', [AdminController::class, 'manageAssessment']);
    $router->post('/admin/content/assessments/{id}/update', [AdminController::class, 'updateAssessment']);
    $router->post('/admin/content/assessments/{id}/questions', [AdminController::class, 'addAssessmentQuestion']);
    $router->post('/admin/content/questions/{id}/toggle', [AdminController::class, 'toggleAssessmentQuestion']);
    $router->post('/admin/content/questions/{id}/delete', [AdminController::class, 'deleteAssessmentQuestion']);

    $router->get('/admin/reviews', [AdminController::class, 'reviews']);
    $router->get('/admin/reviews/{id}', [AdminController::class, 'reviewDetail']);
    $router->post('/admin/reviews/{id}', [AdminController::class, 'submitReview']);

    $router->get('/admin/announcements', [AnnouncementController::class, 'adminIndex']);
    $router->post('/admin/announcements', [AnnouncementController::class, 'store']);
    $router->post('/admin/announcements/{id}/delete', [AnnouncementController::class, 'delete']);

    $router->get('/admin/reports', [ReportController::class, 'adminIndex']);
    $router->get('/admin/reports/generate', [ReportController::class, 'generate']);

    $router->get('/admin/backups', [BackupController::class, 'index']);
    $router->post('/admin/backups/create', [BackupController::class, 'create']);
    $router->get('/admin/backups/{id}/download', [BackupController::class, 'download']);
    $router->post('/admin/backups/{id}/restore', [BackupController::class, 'restore']);

    $router->get('/admin/settings', [AdminController::class, 'settings']);
    $router->post('/admin/settings', [AdminController::class, 'updateSettings']);
    $router->get('/admin/audit-logs', [AdminController::class, 'auditLogs']);
    $router->post('/admin/demo-data/populate', [AdminController::class, 'populateDemoData']);
    $router->post('/admin/demo-data/reset', [AdminController::class, 'resetDemoData']);
};
