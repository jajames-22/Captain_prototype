<?php

use App\Http\Controllers\AccountCenterController;
use App\Http\Controllers\AdviserEvaluationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaperSheetController;
use App\Http\Controllers\PaperVersionController;
use App\Http\Controllers\PublicFeedController;
use App\Http\Controllers\ResearchGroupController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TitleProposalController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : view('auth.login');
})->name('home');

// Public Respondent Survey Questionnaire Link
Route::get('/s/{slug}', [SurveyController::class, 'showPublicForm'])->name('surveys.public.show');
Route::post('/s/{slug}', [SurveyController::class, 'submitPublicResponse'])->name('surveys.public.submit');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetNote'])->name('password.email');
});

// Authenticated Captain Workspace Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Context & Notification Management
    Route::post('/context/switch', [ContextController::class, 'switchContext'])->name('context.switch');
    Route::post('/notifications/{notification}/read', [ContextController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [ContextController::class, 'markAllRead'])->name('notifications.read_all');

    // Main Shell Hubs (Sidebar Navigation)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/documentation', [DashboardController::class, 'documentation'])->name('documentation');
    Route::get('/explore', [PublicFeedController::class, 'index'])->name('explore.index');
    Route::get('/explore/{publication}', [PublicFeedController::class, 'show'])->name('explore.show');
    Route::post('/explore/{publication}/verify', [PublicFeedController::class, 'verifyPublication'])->name('explore.verify');

    Route::get('/drafts', [PaperSheetController::class, 'draftsHub'])->name('drafts.hub');
    Route::get('/library', [InventoryController::class, 'libraryHub'])->name('library.hub');
    Route::get('/peer-reviews', [AdviserEvaluationController::class, 'peerReviewsHub'])->name('reviews.hub');
    Route::get('/discussions', [ChatController::class, 'discussionsHub'])->name('discussions.hub');
    Route::get('/network', [ResearchGroupController::class, 'network'])->name('network.index');

    // Adviser Monitoring Dashboard
    Route::get('/adviser', [AdviserEvaluationController::class, 'dashboard'])->name('adviser.dashboard');
    Route::post('/groups/{group}/confirm-defense', [AdviserEvaluationController::class, 'confirmDefense'])->name('groups.confirm_defense');

    // Account Center (Settings / Researcher Profile)
    Route::get('/settings/account', [AccountCenterController::class, 'edit'])->name('account.edit');
    Route::put('/settings/account/profile', [AccountCenterController::class, 'updateProfile'])->name('account.update_profile');
    Route::put('/settings/account/security', [AccountCenterController::class, 'updateSecurity'])->name('account.update_security');

    // Research Groups & Lifecycle Phases 1–3
    Route::get('/projects', [ResearchGroupController::class, 'index'])->name('groups.index');
    Route::post('/projects', [ResearchGroupController::class, 'store'])->name('groups.store');
    Route::post('/projects/join', [ResearchGroupController::class, 'joinByCode'])->name('groups.join.code');
    Route::get('/join/{code}', [ResearchGroupController::class, 'joinByLink'])->name('groups.join.link');

    Route::get('/groups/{group}', [ResearchGroupController::class, 'show'])->name('groups.show');
    Route::post('/groups/{group}/inclusion-requests', [ResearchGroupController::class, 'requestInclusion'])->name('groups.inclusion.store');
    Route::post('/groups/{group}/inclusion-requests/{inclusionRequest}/review', [ResearchGroupController::class, 'reviewInclusionRequest'])->name('groups.inclusion.review');

    // Group Settings & Governance
    Route::get('/groups/{group}/settings', [ResearchGroupController::class, 'settings'])->name('groups.settings');
    Route::put('/groups/{group}/settings', [ResearchGroupController::class, 'updateSettings'])->name('groups.settings.update');
    Route::post('/groups/{group}/settings/regenerate-invite', [ResearchGroupController::class, 'regenerateInvite'])->name('groups.settings.regenerate_invite');
    Route::post('/groups/{group}/settings/adviser', [ResearchGroupController::class, 'assignAdviser'])->name('groups.settings.assign_adviser');
    Route::delete('/groups/{group}/settings/members/{member}', [ResearchGroupController::class, 'removeMember'])->name('groups.settings.remove_member');
    Route::post('/groups/{group}/settings/transfer-leadership', [ResearchGroupController::class, 'transferLeadership'])->name('groups.settings.transfer_leadership');
    Route::post('/groups/{group}/settings/leave', [ResearchGroupController::class, 'leaveGroup'])->name('groups.settings.leave');
    Route::post('/groups/{group}/settings/governance', [ResearchGroupController::class, 'archiveOrDelete'])->name('groups.settings.governance');

    // Title Proposals, Outcome Gate & Initial Setup
    Route::post('/groups/{group}/proposals/ai', [TitleProposalController::class, 'generateAi'])->name('proposals.generate_ai');
    Route::post('/groups/{group}/proposals', [TitleProposalController::class, 'store'])->name('proposals.store');
    Route::put('/groups/{group}/proposals/{proposal}', [TitleProposalController::class, 'update'])->name('proposals.update');
    Route::delete('/groups/{group}/proposals/{proposal}', [TitleProposalController::class, 'destroy'])->name('proposals.destroy');
    Route::post('/groups/{group}/proposals/schedule', [TitleProposalController::class, 'updateSchedule'])->name('proposals.schedule');
    Route::post('/groups/{group}/proposals/verdict', [TitleProposalController::class, 'recordVerdict'])->name('proposals.verdict');
    Route::post('/groups/{group}/setup', [TitleProposalController::class, 'completeSetup'])->name('groups.complete_setup');

    // Research Paper Sheet (Collaborative Editor), Comments, AI & .docx Export
    Route::get('/groups/{group}/sheet/{chapter?}', [PaperSheetController::class, 'editor'])->name('sheet.editor');
    Route::post('/groups/{group}/chapters', [PaperSheetController::class, 'storeChapter'])->name('sheet.chapters.store');
    Route::put('/groups/{group}/chapters/{chapter}', [PaperSheetController::class, 'updateChapter'])->name('sheet.chapters.update');
    Route::post('/groups/{group}/chapters/{chapter}/reorder', [PaperSheetController::class, 'reorderChapter'])->name('sheet.chapters.reorder');
    Route::delete('/groups/{group}/chapters/{chapter}', [PaperSheetController::class, 'destroyChapter'])->name('sheet.chapters.destroy');
    Route::get('/groups/{group}/presence', [PaperSheetController::class, 'presence'])->name('sheet.presence');
    Route::post('/groups/{group}/chapters/{chapter}/comments', [PaperSheetController::class, 'storeComment'])->name('sheet.comments.store');
    Route::post('/groups/{group}/comments/{comment}/resolve', [PaperSheetController::class, 'resolveComment'])->name('sheet.comments.resolve');
    Route::post('/groups/{group}/ask-ai', [PaperSheetController::class, 'askAi'])->name('sheet.ask_ai');
    Route::get('/groups/{group}/export-docx', [PaperSheetController::class, 'exportDocx'])->name('sheet.export_docx');

    // GitHub-Style Version Control
    Route::get('/groups/{group}/versions', [PaperVersionController::class, 'index'])->name('versions.index');
    Route::post('/groups/{group}/versions', [PaperVersionController::class, 'storeSnapshot'])->name('versions.store');
    Route::post('/groups/{group}/versions/{version}/rollback', [PaperVersionController::class, 'rollback'])->name('versions.rollback');
    Route::post('/groups/{group}/version-requests', [PaperVersionController::class, 'requestSave'])->name('versions.request');
    Route::post('/groups/{group}/version-requests/{versionRequest}', [PaperVersionController::class, 'handleRequest'])->name('versions.handle_request');

    // United Research Inventory (Library)
    Route::get('/groups/{group}/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/groups/{group}/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::delete('/groups/{group}/inventory/{item}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    // Survey & Testing Module
    Route::get('/groups/{group}/surveys', [SurveyController::class, 'index'])->name('surveys.index');
    Route::post('/groups/{group}/surveys', [SurveyController::class, 'storeSurvey'])->name('surveys.store');
    Route::post('/groups/{group}/survey-responses/{response}/tags', [SurveyController::class, 'tagResponse'])->name('surveys.tag_response');
    Route::post('/groups/{group}/testing-logs', [SurveyController::class, 'storeTestingLog'])->name('surveys.testing_logs.store');
    Route::post('/groups/{group}/surveys/{survey}/export-sheet', [SurveyController::class, 'exportSummaryToSheet'])->name('surveys.export_sheet');

    // Task Management & Approval Tracker
    Route::get('/groups/{group}/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/groups/{group}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::post('/groups/{group}/tasks/{task}/approval', [TaskController::class, 'reviewApproval'])->name('tasks.approval');
    Route::patch('/groups/{group}/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');

    // Integrated Group Chat Channels
    Route::get('/groups/{group}/chat/{channel?}', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/groups/{group}/chat-channels', [ChatController::class, 'storeChannel'])->name('chat.channels.store');
    Route::post('/groups/{group}/chat/{channel}/messages', [ChatController::class, 'storeMessage'])->name('chat.messages.store');
    Route::get('/groups/{group}/chat/{channel}/poll', [ChatController::class, 'pollMessages'])->name('chat.messages.poll');
});
