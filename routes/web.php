<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CommercialInvitationController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Admin\CommercialController;
use App\Http\Controllers\Admin\ExhibitorController;
use App\Http\Controllers\Admin\EquipmentController;
use App\Http\Controllers\Admin\EquipmentRequestController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SalonController;
use App\Http\Controllers\Admin\BadgeController;
use App\Http\Controllers\Admin\ConferenceManagerController;
use App\Http\Controllers\Admin\TechnicalManagerController;
use App\Http\Controllers\ExhibitorStandOptionsController;
use App\Http\Controllers\CommercialProfileController;
use App\Http\Controllers\CommercialExhibitorController;
use App\Http\Controllers\CommercialEquipmentRequestController;
use App\Http\Controllers\CommercialEquipmentController;
use App\Http\Controllers\ResponsableConferenceNotificationController;
use App\Http\Controllers\ConferenceCollaborationController;
use App\Http\Controllers\ConferenceSupportInboxController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExhibitorBadgeController;
use App\Http\Controllers\ResponsableConferenceController;
use App\Http\Controllers\SalonPlanController;
use App\Http\Controllers\ExhibitorCatalogProfileController;
use App\Http\Controllers\CommercialCatalogController;
use App\Http\Controllers\Admin\ExhibitorCatalogController;
use App\Http\Controllers\Admin\SocialPublicationController as AdminSocialPublicationController;
use App\Http\Controllers\CommercialSocialPublicationController;
use App\Http\Controllers\ExhibitorSocialPublicationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\VisibilityOptionController as AdminVisibilityOptionController;
use App\Http\Controllers\Admin\FinanceManagerController;
use App\Http\Controllers\Finance\DashboardController as FinanceDashboardController;
use App\Http\Controllers\Finance\QuoteController as FinanceQuoteController;
use App\Http\Controllers\Finance\NotificationController as FinanceNotificationController;
use App\Http\Controllers\Finance\ProfileController as FinanceProfileController;
use App\Http\Controllers\Finance\MessageController as FinanceMessageController;
use App\Http\Controllers\ExhibitorOrderController;
use App\Http\Controllers\ExhibitorSponsorshipController;
use App\Http\Controllers\CommercialSponsorshipController;
use App\Http\Controllers\Admin\SponsorshipRequestController as AdminSponsorshipRequestController;
use App\Http\Controllers\Admin\CateringController;
use App\Http\Controllers\CommercialCateringController;
use App\Http\Controllers\ExhibitorCateringController;


Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['active.account', 'guest'])->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

Route::middleware(['throttle:10,1'])->group(function (): void {
    Route::get('/account/activation/{token}', [CommercialInvitationController::class, 'show'])
        ->whereAlphaNumeric('token')->name('account-activation.show');
    Route::post('/account/activation/{token}', [CommercialInvitationController::class, 'accept'])
        ->whereAlphaNumeric('token')->name('account-activation.accept');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin,responsable_technique'])->get('/admin', AdminDashboardController::class)->name('admin.index');
Route::middleware(['auth', 'role:admin,responsable_technique'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/catering', [CateringController::class, 'dashboard'])->name('catering.dashboard');
    Route::get('/catering/precommandes', [CateringController::class, 'orders'])->name('catering.orders.index');
    Route::get('/catering/precommandes/{cateringOrder}', [CateringController::class, 'show'])->whereNumber('cateringOrder')->name('catering.orders.show');
    Route::patch('/catering/precommandes/{cateringOrder}/statut', [CateringController::class, 'updateStatus'])->whereNumber('cateringOrder')->name('catering.orders.status');
    Route::get('/catering/menus', [CateringController::class, 'products'])->name('catering.products.index');
    Route::get('/catering/menus/create', [CateringController::class, 'createProduct'])->name('catering.products.create');
    Route::post('/catering/menus', [CateringController::class, 'storeProduct'])->name('catering.products.store');
    Route::get('/catering/menus/{cateringProduct}/edit', [CateringController::class, 'editProduct'])->whereNumber('cateringProduct')->name('catering.products.edit');
    Route::put('/catering/menus/{cateringProduct}', [CateringController::class, 'updateProduct'])->whereNumber('cateringProduct')->name('catering.products.update');
    Route::patch('/catering/menus/{cateringProduct}/toggle', [CateringController::class, 'toggleProduct'])->whereNumber('cateringProduct')->name('catering.products.toggle');
    Route::get('/catering/export-excel', [CateringController::class, 'export'])->name('catering.export');
    Route::get('/catering/parametres', [CateringController::class, 'settings'])->name('catering.settings.index');
    Route::put('/catering/parametres', [CateringController::class, 'updateSettings'])->name('catering.settings.update');

    Route::get('/demandes-sponsoring', [AdminSponsorshipRequestController::class, 'index'])->name('sponsorship.index');
    Route::get('/demandes-sponsoring/{sponsorshipRequest}', [AdminSponsorshipRequestController::class, 'show'])->whereNumber('sponsorshipRequest')->name('sponsorship.show');
    Route::get('/finance-comptes', [FinanceManagerController::class, 'index'])->name('finance.index');
    Route::get('/finance-comptes/create', [FinanceManagerController::class, 'create'])->name('finance.create');
    Route::post('/finance-comptes', [FinanceManagerController::class, 'store'])->name('finance.store');
    Route::get('/finance-comptes/{financeUser}/edit', [FinanceManagerController::class, 'edit'])->whereNumber('financeUser')->name('finance.edit');
    Route::put('/finance-comptes/{financeUser}', [FinanceManagerController::class, 'update'])->whereNumber('financeUser')->name('finance.update');
    Route::patch('/finance-comptes/{financeUser}/access', [FinanceManagerController::class, 'toggleAccess'])->whereNumber('financeUser')->name('finance.access');
    Route::post('/finance-comptes/{financeUser}/invitation', [FinanceManagerController::class, 'resendInvitation'])->whereNumber('financeUser')->name('finance.invitation');
    Route::get('/devis', [AdminOrderController::class, 'index'])->name('quotes.index');
    Route::get('/devis/{quote}', [AdminOrderController::class, 'show'])->whereNumber('quote')->name('quotes.show');
    Route::post('/devis/{quote}/approuver', [AdminOrderController::class, 'approve'])->whereNumber('quote')->name('quotes.approve');
    Route::post('/devis/{quote}/montants', [AdminOrderController::class, 'preparePricing'])->whereNumber('quote')->name('quotes.pricing');
    Route::post('/devis/{quote}/refuser', [AdminOrderController::class, 'refuse'])->whereNumber('quote')->name('quotes.refuse');
    Route::post('/devis/{quote}/document', [AdminOrderController::class, 'upload'])->whereNumber('quote')->middleware('throttle:10,1')->name('quotes.document.upload');
    Route::post('/devis/{quote}/envoyer', [AdminOrderController::class, 'send'])->whereNumber('quote')->name('quotes.send');
    Route::get('/devis/{quote}/documents/{document}', [AdminOrderController::class, 'downloadDocument'])->where(['quote' => '[0-9]+', 'document' => '[0-9]+'])->name('quotes.document.download');
    Route::get('/factures', [AdminOrderController::class, 'invoices'])->name('invoices.index');
    Route::get('/options-visibilite', [AdminVisibilityOptionController::class, 'index'])->name('visibility-options.index');
    Route::get('/options-visibilite/{visibilityOption}/edit', [AdminVisibilityOptionController::class, 'edit'])->whereNumber('visibilityOption')->name('visibility-options.edit');
    Route::put('/options-visibilite/{visibilityOption}', [AdminVisibilityOptionController::class, 'update'])->whereNumber('visibilityOption')->name('visibility-options.update');
    Route::patch('/options-visibilite/{visibilityOption}/statut', [AdminVisibilityOptionController::class, 'toggle'])->whereNumber('visibilityOption')->name('visibility-options.toggle');
    Route::get('/publications-exposants', [AdminSocialPublicationController::class, 'index'])->name('social-publications.index');
    Route::get('/publications-exposants/{exhibitor}/logo', [AdminSocialPublicationController::class, 'logo'])->whereNumber('exhibitor')->name('social-publications.logo');
    Route::get('/publications-exposants/{exhibitor}', [AdminSocialPublicationController::class, 'show'])->whereNumber('exhibitor')->name('social-publications.show');
    Route::get('/fiches-catalogue', [ExhibitorCatalogController::class, 'index'])->name('catalog.index');
    Route::get('/fiches-catalogue/export.xlsx', [ExhibitorCatalogController::class, 'export'])->name('catalog.export');
    Route::get('/fiches-catalogue/logos.zip', [ExhibitorCatalogController::class, 'logosZip'])->name('catalog.logos.zip');
    Route::get('/fiches-catalogue/{exhibitor}/logo', [ExhibitorCatalogController::class, 'logo'])->whereNumber('exhibitor')->name('catalog.logo');
    Route::get('/fiches-catalogue/{exhibitor}', [ExhibitorCatalogController::class, 'show'])->whereNumber('exhibitor')->name('catalog.show');
    Route::get('/plan-salon', [SalonPlanController::class, 'admin'])->name('salon-plan.index');
    Route::get('/plan-salon/visualiser', [SalonPlanController::class, 'preview'])->name('salon-plan.preview');
    Route::get('/plan-salon/telecharger', [SalonPlanController::class, 'download'])->name('salon-plan.download');
    Route::post('/plan-salon', [SalonPlanController::class, 'replace'])->middleware('throttle:10,1')->name('salon-plan.replace');
    Route::delete('/plan-salon', [SalonPlanController::class, 'destroy'])->name('salon-plan.destroy');

    Route::get('/commerciaux', [CommercialController::class, 'index'])->name('commerciaux.index');
    Route::get('/commerciaux/create', [CommercialController::class, 'create'])->name('commerciaux.create');
    Route::post('/commerciaux', [CommercialController::class, 'store'])->name('commerciaux.store');
    Route::get('/commerciaux/{commercial}', [CommercialController::class, 'show'])->whereNumber('commercial')->name('commerciaux.show');
    Route::get('/commerciaux/{commercial}/edit', [CommercialController::class, 'edit'])->whereNumber('commercial')->name('commerciaux.edit');
    Route::put('/commerciaux/{commercial}', [CommercialController::class, 'update'])->whereNumber('commercial')->name('commerciaux.update');
    Route::post('/commerciaux/{commercial}/invitation', [CommercialController::class, 'resendInvitation'])->whereNumber('commercial')->name('commerciaux.invitation');
    Route::get('/responsables-conferences', [ConferenceManagerController::class, 'index'])->name('responsables-conferences.index');
    Route::get('/responsables-conferences/create', [ConferenceManagerController::class, 'create'])->name('responsables-conferences.create');
    Route::post('/responsables-conferences', [ConferenceManagerController::class, 'store'])->name('responsables-conferences.store');
    Route::get('/responsables-conferences/{manager}/edit', [ConferenceManagerController::class, 'edit'])->whereNumber('manager')->name('responsables-conferences.edit');
    Route::put('/responsables-conferences/{manager}', [ConferenceManagerController::class, 'update'])->whereNumber('manager')->name('responsables-conferences.update');
    Route::put('/responsables-conferences/{manager}/password', [ConferenceManagerController::class, 'resetPassword'])->whereNumber('manager')->name('responsables-conferences.password');
    Route::patch('/responsables-conferences/{manager}/access', [ConferenceManagerController::class, 'toggleAccess'])->whereNumber('manager')->name('responsables-conferences.access');
    Route::post('/responsables-conferences/{manager}/invitation', [ConferenceManagerController::class, 'resendInvitation'])->whereNumber('manager')->name('responsables-conferences.invitation');
    Route::get('/responsables-techniques', [TechnicalManagerController::class, 'index'])->name('responsables-techniques.index');
    Route::get('/responsables-techniques/create', [TechnicalManagerController::class, 'create'])->name('responsables-techniques.create');
    Route::post('/responsables-techniques', [TechnicalManagerController::class, 'store'])->name('responsables-techniques.store');
    Route::get('/responsables-techniques/{technician}/edit', [TechnicalManagerController::class, 'edit'])->whereNumber('technician')->name('responsables-techniques.edit');
    Route::put('/responsables-techniques/{technician}', [TechnicalManagerController::class, 'update'])->whereNumber('technician')->name('responsables-techniques.update');
    Route::put('/responsables-techniques/{technician}/password', [TechnicalManagerController::class, 'resetPassword'])->whereNumber('technician')->name('responsables-techniques.password');
    Route::patch('/responsables-techniques/{technician}/access', [TechnicalManagerController::class, 'toggleAccess'])->whereNumber('technician')->name('responsables-techniques.access');
    Route::post('/responsables-techniques/{technician}/invitation', [TechnicalManagerController::class, 'resendInvitation'])->whereNumber('technician')->name('responsables-techniques.invitation');
    Route::get('/exposants', [ExhibitorController::class, 'index'])
    ->name('exposants.index');

    Route::get('/exposants/{exhibitor}', [ExhibitorController::class, 'show'])
    ->whereNumber('exhibitor')
    ->name('exposants.show');
    Route::post('/exposants/{exhibitor}/invitation', [ExhibitorController::class, 'resendInvitation'])
    ->whereNumber('exhibitor')
    ->middleware('throttle:6,1')
    ->name('exposants.invitation');
    Route::patch('/exposants/{exhibitor}/pays', [ExhibitorController::class, 'updateCountry'])
    ->whereNumber('exhibitor')
    ->name('exposants.country.update');
    Route::get('/equipements', [EquipmentController::class, 'index'])
    ->name('equipements.index');

    Route::get('/equipements/create', [EquipmentController::class, 'create'])
    ->name('equipements.create');

     Route::post('/equipements', [EquipmentController::class, 'store'])
    ->name('equipements.store');

    Route::get('/equipements/{equipment}/edit', [EquipmentController::class, 'edit'])
    ->whereNumber('equipment')
    ->name('equipements.edit');

    Route::put('/equipements/{equipment}', [EquipmentController::class, 'update'])
    ->whereNumber('equipment')
    ->name('equipements.update');

    Route::patch('/equipements/{equipment}/toggle', [EquipmentController::class, 'toggle'])
    ->whereNumber('equipment')
    ->name('equipements.toggle');

    Route::get('/demandes', [EquipmentRequestController::class, 'index'])
    ->name('demandes.index');

    Route::get('/demandes/{equipmentRequest}', [EquipmentRequestController::class, 'show'])
    ->whereNumber('equipmentRequest')
    ->name('demandes.show');

    Route::get('/statistiques', StatisticsController::class)
    ->name('statistiques.index');

    Route::get('/notifications', [NotificationController::class, 'index'])
    ->name('notifications.index');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
    ->name('notifications.read-all');

    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])
    ->name('notifications.open');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
    ->name('notifications.read');

    Route::get('/parametres', [SettingsController::class, 'edit'])
    ->name('parametres.index');

    Route::put('/parametres/profil', [SettingsController::class, 'updateProfile'])
    ->name('parametres.profil');

    Route::put('/parametres/password', [SettingsController::class, 'updatePassword'])
    ->middleware('throttle:5,1')
    ->name('parametres.password');


    Route::get('/salons', [SalonController::class, 'index'])
    ->name('salons.index');

    Route::get('/salons/create', [SalonController::class, 'create'])
    ->name('salons.create');

    Route::post('/salons', [SalonController::class, 'store'])
    ->name('salons.store');

    Route::get('/salons/{salon}', [SalonController::class, 'show'])
    ->whereNumber('salon')
    ->name('salons.show');

    Route::get('/salons/{salon}/edit', [SalonController::class, 'edit'])
    ->whereNumber('salon')
    ->name('salons.edit');

    Route::put('/salons/{salon}', [SalonController::class, 'update'])
    ->whereNumber('salon')
    ->name('salons.update');

    Route::patch('/salons/{salon}/registration', [
    SalonController::class,
    'toggleRegistration',
     ])
    ->whereNumber('salon')
    ->name('salons.registration');


    Route::get('/badges/print-selected', [
    BadgeController::class, 'printSelected',
     ])->name('badges.print-selected');

    Route::get('/badges/export', [
    BadgeController::class, 'export',
     ])->name('badges.export');

    Route::get('/badges', [
    BadgeController::class, 'index',
     ])->name('badges.index');

    Route::get('/badges/create', [
    BadgeController::class, 'create',
     ])->name('badges.create');

    Route::post('/badges', [
    BadgeController::class, 'store',
     ])->name('badges.store');

    Route::patch('/badges/exhibitors/{exhibitor}/quota', [
    BadgeController::class, 'updateQuota',
     ])->whereNumber('exhibitor')->name('badges.quota');

    Route::get('/badges/{badge}', [
    BadgeController::class, 'show',
     ])->whereNumber('badge')->name('badges.show');

    Route::get('/badges/{badge}/edit', [
    BadgeController::class, 'edit',
     ])->whereNumber('badge')->name('badges.edit');

    Route::put('/badges/{badge}', [
    BadgeController::class, 'update',
     ])->whereNumber('badge')->name('badges.update');

    Route::patch('/badges/{badge}/toggle', [
    BadgeController::class, 'toggle',
     ])->whereNumber('badge')->name('badges.toggle');

    Route::delete('/badges/{badge}', [
    BadgeController::class, 'destroy',
     ])->whereNumber('badge')->name('badges.destroy');

    Route::get('/badges/{badge}/print', [
    BadgeController::class, 'print',
     ])->whereNumber('badge')->name('badges.print');

    Route::get(
    '/assistance',
    [\App\Http\Controllers\Admin\SupportController::class, 'index']
    )->name('support.index');

    Route::get(
    '/assistance/{ticket}',
    [\App\Http\Controllers\Admin\SupportController::class, 'show']
    )->whereNumber('ticket')->name('support.show');

    // Conférences & Lounge des Technologies (consultation)
    Route::get('/conferences', [\App\Http\Controllers\Admin\SlotController::class, 'index'])->name('slots.index');
    Route::patch('/conferences/espaces/{space}/tarifs', [\App\Http\Controllers\Admin\SlotController::class, 'updatePrices'])->whereNumber('space')->name('slots.prices.update');
    Route::get('/conferences/creneaux/{slot}/support', [\App\Http\Controllers\Admin\SlotController::class, 'downloadSupport'])->whereNumber('slot')->name('slots.support');
    Route::get('/conferences/export/programme-{locale}.pdf', [\App\Http\Controllers\SlotExportController::class, 'pdf'])->whereIn('locale', ['fr', 'en'])->name('slots.export.pdf');
    Route::get('/conferences/export/creneaux.csv', [\App\Http\Controllers\SlotExportController::class, 'csv'])->name('slots.export.csv');

});

Route::middleware(['auth', 'role:finance'])->prefix('finance')->name('finance.')->group(function (): void {
    Route::get('/dashboard', FinanceDashboardController::class)->name('dashboard');
    Route::get('/paiements-a-verifier', [\App\Http\Controllers\Finance\PaymentDeclarationController::class, 'index'])->name('payment-declarations.index');
    Route::get('/paiements-a-verifier/{declaration}', [\App\Http\Controllers\Finance\PaymentDeclarationController::class, 'show'])->whereNumber('declaration')->name('payment-declarations.show');
    Route::get('/paiements-a-verifier/{declaration}/justificatif', [\App\Http\Controllers\Finance\PaymentDeclarationController::class, 'proof'])->whereNumber('declaration')->name('payment-declarations.proof');
    Route::post('/paiements-a-verifier/{declaration}/confirmer', [\App\Http\Controllers\Finance\PaymentDeclarationController::class, 'confirm'])->whereNumber('declaration')->name('payment-declarations.confirm');
    Route::post('/paiements-a-verifier/{declaration}/non-retrouve', [\App\Http\Controllers\Finance\PaymentDeclarationController::class, 'notFound'])->whereNumber('declaration')->name('payment-declarations.not-found');
    Route::get('/factures', [\App\Http\Controllers\Finance\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/factures/{invoice}', [\App\Http\Controllers\Finance\InvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
    Route::get('/factures/{invoice}/demande.pdf', [\App\Http\Controllers\Finance\InvoiceController::class, 'downloadRequestSummary'])->whereNumber('invoice')->name('invoices.request-summary');
    Route::post('/factures/{invoice}/accepter-demande', [\App\Http\Controllers\Finance\InvoiceController::class, 'approve'])->whereNumber('invoice')->name('invoices.approve');
    Route::post('/factures/{invoice}/refuser-demande', [\App\Http\Controllers\Finance\InvoiceController::class, 'refuse'])->whereNumber('invoice')->name('invoices.refuse');
    Route::post('/factures/{invoice}/document', [\App\Http\Controllers\Finance\InvoiceController::class, 'upload'])->whereNumber('invoice')->middleware('throttle:10,1')->name('invoices.upload');
    Route::post('/factures/{invoice}/envoyer', [\App\Http\Controllers\Finance\InvoiceController::class, 'send'])->whereNumber('invoice')->name('invoices.send');
    Route::post('/factures/{invoice}/paiement-confirmer', [\App\Http\Controllers\Finance\InvoiceController::class, 'confirmPayment'])->whereNumber('invoice')->name('invoices.payment.confirm');
    Route::get('/factures/{invoice}/documents/{document}', [\App\Http\Controllers\Finance\InvoiceController::class, 'downloadDraft'])->where(['invoice' => '[0-9]+', 'document' => '[0-9]+'])->name('invoices.document');
    Route::get('/factures/{invoice}/documents/{document}/visualiser', [\App\Http\Controllers\Finance\InvoiceController::class, 'previewDraft'])->where(['invoice' => '[0-9]+', 'document' => '[0-9]+'])->name('invoices.document.preview');
    Route::get('/devis', [FinanceQuoteController::class, 'index'])->name('quotes.index');
    Route::get('/devis/{quote}', [FinanceQuoteController::class, 'show'])->whereNumber('quote')->name('quotes.show');
    Route::get('/devis/{quote}/fiche-recapitulative.pdf', [FinanceQuoteController::class, 'summary'])->whereNumber('quote')->name('quotes.summary');
    Route::post('/devis/{quote}/accepter-demande', [FinanceQuoteController::class, 'approve'])->whereNumber('quote')->name('quotes.approve');
    Route::post('/devis/{quote}/montants', [FinanceQuoteController::class, 'preparePricing'])->whereNumber('quote')->name('quotes.pricing');
    Route::post('/devis/{quote}/refuser-demande', [FinanceQuoteController::class, 'refuse'])->whereNumber('quote')->name('quotes.refuse');
    Route::post('/devis/{quote}/document', [FinanceQuoteController::class, 'upload'])->whereNumber('quote')->middleware('throttle:10,1')->name('quotes.upload');
    Route::post('/devis/{quote}/envoyer', [FinanceQuoteController::class, 'send'])->whereNumber('quote')->name('quotes.send');
    Route::post('/devis/{quote}/messages', [FinanceQuoteController::class, 'reply'])->whereNumber('quote')->middleware('throttle:20,1')->name('quotes.reply');
    Route::get('/devis/{quote}/documents/{document}', [FinanceQuoteController::class, 'downloadDraft'])->where(['quote' => '[0-9]+', 'document' => '[0-9]+'])->name('quotes.document');
    Route::get('/devis/{quote}/documents/{document}/visualiser', [FinanceQuoteController::class, 'previewDocument'])->where(['quote' => '[0-9]+', 'document' => '[0-9]+'])->name('quotes.document.preview');
    Route::get('/notifications', [FinanceNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [FinanceNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/open', [FinanceNotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');
    Route::get('/messages', [
    FinanceMessageController::class,
    'index',
])->name('messages.index');

Route::get('/messages/{quote}', [
    FinanceMessageController::class,
    'show',
])->whereNumber('quote')->name('messages.show');

Route::post('/messages/{quote}', [
    FinanceMessageController::class,
    'send',
])
    ->middleware('throttle:20,1')
    ->whereNumber('quote')
    ->name('messages.send');


    
Route::post('/messages/{quote}/read', [
    FinanceMessageController::class,
    'markRead',
])
    ->whereNumber('quote')
    ->name('messages.read');
    
Route::get('/profil', [
    FinanceProfileController::class,
    'edit',
])->name('profile');

Route::put('/profil', [
    FinanceProfileController::class,
    'update',
])->name('profile.update');

Route::put('/profil/mot-de-passe', [
    FinanceProfileController::class,
    'updatePassword',
])
    ->middleware('throttle:5,1')
    ->name('profile.password');

});

// Vérification réservée à l'Admin et au Commercial propriétaire de l'exposant.
// Le token seul ne permet jamais d'accéder aux données personnelles.
Route::get('/admin/badges/verify/{token}', [BadgeController::class, 'verify'])
    ->middleware(['auth', 'role:admin,responsable_technique,commercial'])
    ->whereUuid('token')
    ->name('admin.badges.verify');


Route::middleware(['auth', 'role:commercial'])->group(function (): void {
    Route::get('/commercial/catering/precommandes', [CommercialCateringController::class, 'index'])->name('commercial.catering.orders.index');
    Route::get('/commercial/catering/precommandes/{cateringOrder}', [CommercialCateringController::class, 'show'])->whereNumber('cateringOrder')->name('commercial.catering.orders.show');
    Route::get('/commercial/catering/export-excel', [CommercialCateringController::class, 'export'])->name('commercial.catering.export');
    Route::get('/commercial/suivi-financier', [\App\Http\Controllers\CommercialFinanceController::class, 'index'])->name('commercial.finance.index');
    Route::get('/commercial/suivi-financier/{order}', [\App\Http\Controllers\CommercialFinanceController::class, 'show'])->whereNumber('order')->name('commercial.finance.show');
    Route::get('/commercial/demandes-sponsoring', [CommercialSponsorshipController::class, 'index'])->name('commercial.sponsorship.index');
    Route::get('/commercial/demandes-sponsoring/{sponsorshipRequest}', [CommercialSponsorshipController::class, 'show'])->whereNumber('sponsorshipRequest')->name('commercial.sponsorship.show');
    Route::patch('/commercial/demandes-sponsoring/{sponsorshipRequest}/statut', [CommercialSponsorshipController::class, 'updateStatus'])->whereNumber('sponsorshipRequest')->name('commercial.sponsorship.status');
    Route::post('/commercial/demandes-sponsoring/{sponsorshipRequest}/notes', [CommercialSponsorshipController::class, 'addNote'])->whereNumber('sponsorshipRequest')->name('commercial.sponsorship.notes');
    Route::get('/commercial/publications-exposants', [CommercialSocialPublicationController::class, 'index'])->name('commercial.social-publications.index');
    Route::get('/commercial/publications-exposants/{exhibitor}/logo', [CommercialSocialPublicationController::class, 'logo'])->whereNumber('exhibitor')->name('commercial.social-publications.logo');
    Route::get('/commercial/publications-exposants/{exhibitor}', [CommercialSocialPublicationController::class, 'show'])->whereNumber('exhibitor')->name('commercial.social-publications.show');
    Route::get('/commercial/fiches-catalogue', [CommercialCatalogController::class, 'index'])->name('commercial.catalog.index');
    Route::get('/commercial/fiches-catalogue/{exhibitor}/logo', [CommercialCatalogController::class, 'logo'])->whereNumber('exhibitor')->name('commercial.catalog.logo');
    Route::get('/commercial/fiches-catalogue/{exhibitor}', [CommercialCatalogController::class, 'show'])->whereNumber('exhibitor')->name('commercial.catalog.show');
    Route::get('/commercial', [App\Http\Controllers\CommercialDashboardController::class, '__invoke'])->name('commercial.index');
    Route::get('/commercial/plan-salon', [SalonPlanController::class, 'commercial'])->name('commercial.salon-plan.index');
    Route::get('/commercial/plan-salon/visualiser', [SalonPlanController::class, 'preview'])->name('commercial.salon-plan.preview');
    Route::get('/commercial/plan-salon/telecharger', [SalonPlanController::class, 'download'])->name('commercial.salon-plan.download');
    Route::post('/commercial/plan-salon', [SalonPlanController::class, 'replace'])->middleware('throttle:10,1')->name('commercial.salon-plan.replace');
    Route::get('/commercial/profil', [CommercialProfileController::class, 'edit'])->name('commercial.profile.edit');
    Route::put('/commercial/profil', [CommercialProfileController::class, 'update'])->name('commercial.profile.update');
    Route::get('/commercial/exposants', [CommercialExhibitorController::class, 'index'])->name('commercial.exhibitors.index');
    Route::get('/commercial/exposants/create', [CommercialExhibitorController::class, 'create'])->name('commercial.exhibitors.create');
    Route::post('/commercial/exposants', [CommercialExhibitorController::class, 'store'])->name('commercial.exhibitors.store');
    Route::get('/commercial/exposants/{exhibitor}', [CommercialExhibitorController::class, 'show'])->whereNumber('exhibitor')->name('commercial.exhibitors.show');
    Route::get('/commercial/exposants/{exhibitor}/edit', [CommercialExhibitorController::class, 'edit'])->whereNumber('exhibitor')->name('commercial.exhibitors.edit');
    Route::put('/commercial/exposants/{exhibitor}', [CommercialExhibitorController::class, 'update'])->whereNumber('exhibitor')->name('commercial.exhibitors.update');
    Route::patch('/commercial/exposants/{exhibitor}/sponsoring', [CommercialExhibitorController::class, 'updateSponsorshipStatus'])->whereNumber('exhibitor')->name('commercial.exhibitors.sponsorship.update');
    Route::post('/commercial/exposants/{exhibitor}/access', [CommercialExhibitorController::class, 'createAccess'])->whereNumber('exhibitor')->name('commercial.exhibitors.access');
    Route::post('/commercial/exposants/{exhibitor}/invitation', [CommercialExhibitorController::class, 'resendInvitation'])->whereNumber('exhibitor')->name('commercial.exhibitors.invitation');
    Route::patch('/commercial/exposants/{exhibitor}/access', [CommercialExhibitorController::class, 'toggleAccess'])->whereNumber('exhibitor')->name('commercial.exhibitors.access.toggle');

    // Badges des exposants du commercial
    Route::get('/commercial/badges', [App\Http\Controllers\CommercialBadgeController::class, 'index'])->name('commercial.badges.index');
    Route::get('/commercial/badges/export', [App\Http\Controllers\CommercialBadgeController::class, 'export'])->name('commercial.badges.export');
    Route::post('/commercial/badges/{badge}/print', [App\Http\Controllers\CommercialBadgeController::class, 'print'])->whereNumber('badge')->name('commercial.badges.print');
    Route::post('/commercial/badges/exposants/{exhibitor}/print', [App\Http\Controllers\CommercialBadgeController::class, 'printExhibitor'])->whereNumber('exhibitor')->name('commercial.badges.print-exhibitor');
    Route::patch('/commercial/badges/exposants/{exhibitor}/quota', [App\Http\Controllers\CommercialBadgeController::class, 'updateQuota'])->whereNumber('exhibitor')->name('commercial.badges.quota');
    
    Route::get(
    '/commercial/assistance',
    [\App\Http\Controllers\CommercialSupportController::class, 'index']
    )->name('commercial.support.index');

    Route::get(
    '/commercial/assistance/{ticket}',
    [\App\Http\Controllers\CommercialSupportController::class, 'show']
    )->whereNumber('ticket')->name('commercial.support.show');

    Route::post(
    '/commercial/assistance/{ticket}/reply',
    [\App\Http\Controllers\CommercialSupportController::class, 'reply']
    )->middleware('throttle:20,1')
    ->whereNumber('ticket')->name('commercial.support.reply');

    Route::patch(
    '/commercial/assistance/{ticket}/status',
    [\App\Http\Controllers\CommercialSupportController::class, 'updateStatus']
    )->whereNumber('ticket')->name('commercial.support.status');

    Route::patch(
    '/commercial/assistance/{ticket}/macarons-parking',
    [\App\Http\Controllers\CommercialSupportController::class, 'updateParkingBadges']
    )->whereNumber('ticket')->name('commercial.support.parking-badges');


    Route::get('/commercial/notifications',
    [\App\Http\Controllers\AccountNotificationController::class, 'index']
    )->name('commercial.notifications.index');

    Route::post('/commercial/notifications/read-all',
    [\App\Http\Controllers\AccountNotificationController::class, 'markAllRead']
    )->name('commercial.notifications.read-all');

    Route::post('/commercial/notifications/{notification}/open',
    [\App\Http\Controllers\AccountNotificationController::class, 'open']
   )->whereUuid('notification')
  ->name('commercial.notifications.open');

  Route::get(
    '/commercial/demandes-equipements',
    [CommercialEquipmentRequestController::class, 'index']
  )->name('commercial.equipment-requests.index');

  Route::get(
    '/commercial/demandes-equipements/{equipmentRequest}',
    [CommercialEquipmentRequestController::class, 'show']
  )->whereNumber('equipmentRequest')
    ->name('commercial.equipment-requests.show');

    Route::get(
    '/commercial/demandes-equipements/create',
    [CommercialEquipmentRequestController::class, 'create']
    )->name('commercial.equipment-requests.create');

    Route::post(
    '/commercial/demandes-equipements',
    [CommercialEquipmentRequestController::class, 'store']
    )->name('commercial.equipment-requests.store');

    // Gestion des équipements du commercial

Route::get('/commercial/equipements',
    [CommercialEquipmentController::class, 'index']
)->name('commercial.equipements.index');

Route::get('/commercial/equipements/create',
    [CommercialEquipmentController::class, 'create']
)->name('commercial.equipements.create');

Route::post('/commercial/equipements',
    [CommercialEquipmentController::class, 'store']
)->name('commercial.equipements.store');

Route::get('/commercial/equipements/{equipment}/edit',
    [CommercialEquipmentController::class, 'edit']
)->whereNumber('equipment')
 ->name('commercial.equipements.edit');

Route::put('/commercial/equipements/{equipment}',
    [CommercialEquipmentController::class, 'update']
)->whereNumber('equipment')
 ->name('commercial.equipements.update');

Route::patch('/commercial/equipements/{equipment}/toggle',
    [CommercialEquipmentController::class, 'toggle']
)->whereNumber('equipment')
 ->name('commercial.equipements.toggle');


 Route::patch(
    '/commercial/demandes-equipements/{equipmentRequest}/approve',
    [\App\Http\Controllers\CommercialEquipmentRequestController::class, 'approve']
)->whereNumber('equipmentRequest')
  ->name('commercial.equipment-requests.approve');

Route::patch(
    '/commercial/demandes-equipements/{equipmentRequest}/reject',
    [\App\Http\Controllers\CommercialEquipmentRequestController::class, 'reject']
)->whereNumber('equipmentRequest')
  ->name('commercial.equipment-requests.reject');

    // Conférences & Lounge des Technologies
    Route::prefix('/commercial/conferences')->name('commercial.')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\CommercialSlotController::class, 'index'])->name('slots.index');
        Route::put('/creneaux/{slot}', [\App\Http\Controllers\CommercialSlotController::class, 'update'])->whereNumber('slot')->name('slots.update');
        Route::get('/creneaux/{slot}/support', [\App\Http\Controllers\CommercialSlotController::class, 'downloadSupport'])->whereNumber('slot')->name('slots.support');
        Route::post('/creneaux/{slot}/support', [\App\Http\Controllers\CommercialSlotController::class, 'uploadSupport'])->middleware('throttle:20,1')->whereNumber('slot')->name('slots.support.store');

        Route::get('/demandes', [\App\Http\Controllers\CommercialSlotRequestController::class, 'index'])->name('slot-requests.index');
        Route::post('/demandes', [\App\Http\Controllers\CommercialSlotRequestController::class, 'store'])->middleware('throttle:10,1')->name('slot-requests.store');

        Route::get('/export/programme-{locale}.pdf', [\App\Http\Controllers\SlotExportController::class, 'pdf'])->whereIn('locale', ['fr', 'en'])->name('slots.export.pdf');
        Route::get('/export/creneaux.csv', [\App\Http\Controllers\SlotExportController::class, 'csv'])->name('slots.export.csv');
    });

});

Route::middleware(['auth', 'role:responsable_conferences'])->prefix('responsable-conferences')->name('responsable-conferences.')->group(function (): void {
    Route::get('/', [ResponsableConferenceController::class, 'dashboard'])->name('dashboard');
    Route::get('/planning', [ResponsableConferenceController::class, 'planning'])->name('planning');
    Route::get('/planning/export/programme-{locale}.pdf', [\App\Http\Controllers\SlotExportController::class, 'pdf'])
        ->whereIn('locale', ['fr', 'en'])->name('planning.export.pdf');
    Route::post('/planning/reservations', [ResponsableConferenceController::class, 'storeReservation'])
        ->middleware('throttle:20,1')->name('reservations.store');
    Route::put('/planning/reservations/{slot}', [ResponsableConferenceController::class, 'updateReservation'])->whereNumber('slot')->name('reservations.update');
    Route::delete('/planning/reservations/{slot}', [ResponsableConferenceController::class, 'destroyReservation'])->whereNumber('slot')->name('reservations.destroy');
    Route::patch('/planning/reservations/{slot}/confirmer', [ResponsableConferenceController::class, 'confirmOption'])->whereNumber('slot')->name('reservations.confirm');
    Route::put('/planning/tarifs/{space}', [ResponsableConferenceController::class, 'updatePrice'])->whereNumber('space')->middleware('throttle:20,1')->name('tariffs.update');
    Route::get('/demandes', [ResponsableConferenceController::class, 'requests'])->name('requests.index');
    Route::get('/reservations-confirmees', [ResponsableConferenceController::class, 'confirmed'])->name('confirmed');
    Route::patch('/demandes/{slotRequest}/accepter', [ResponsableConferenceController::class, 'accept'])->whereNumber('slotRequest')->name('requests.accept');
    Route::patch('/demandes/{slotRequest}/refuser', [ResponsableConferenceController::class, 'reject'])->whereNumber('slotRequest')->name('requests.reject');
    Route::delete('/demandes/{slotRequest}', [ResponsableConferenceController::class, 'cancelRequest'])->whereNumber('slotRequest')->name('requests.destroy');
    Route::patch('/demandes/{slotRequest}/refuser-annulation', [ResponsableConferenceController::class, 'declineCancellation'])->whereNumber('slotRequest')->name('requests.cancellation.decline');
    Route::get('/historique', [ResponsableConferenceController::class, 'history'])->name('history');

    // Programme : dépôt du PDF, extraction, relecture et publication.
    Route::prefix('programme')->name('programme.')->controller(\App\Http\Controllers\ResponsableConferences\ProgrammeController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/deposer', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
        Route::get('/{document}', 'edit')->whereNumber('document')->name('edit');
        Route::put('/{document}', 'update')->whereNumber('document')->name('update');
        Route::post('/{document}/remplacer', 'replace')->whereNumber('document')->middleware('throttle:10,1')->name('replace');
        Route::post('/{document}/synchroniser', 'syncStatuses')->whereNumber('document')->name('sync');
        Route::patch('/{document}/depublier', 'unpublish')->whereNumber('document')->name('unpublish');
        Route::delete('/{document}', 'destroy')->whereNumber('document')->name('destroy');
        Route::get('/{document}/pdf', 'download')->whereNumber('document')->name('download');
    });
    Route::get('/profil', [ResponsableConferenceController::class, 'profile'])->name('profile');
    Route::put('/profil', [ResponsableConferenceController::class, 'updateProfile'])->name('profile.update');
    Route::get(
    '/reservations-confirmees/export',
    [ResponsableConferenceController::class, 'exportConfirmed']
)->name('confirmed.export');

Route::get(
    '/historique/export',
    [ResponsableConferenceController::class, 'exportHistory']
)->name('history.export');

Route::put(
    '/profil/mot-de-passe',
    [ResponsableConferenceController::class, 'updatePassword']
)->middleware('throttle:5,1')
  ->name('profile.password');


Route::get(
    '/notifications',
    [ResponsableConferenceNotificationController::class, 'index']
)->name('notifications.index');

Route::post(
    '/notifications/read-all',
    [ResponsableConferenceNotificationController::class, 'markAllRead']
)->name('notifications.read-all');

Route::post(
    '/notifications/{notification}/open',
    [ResponsableConferenceNotificationController::class, 'open']
)->whereUuid('notification')
 ->name('notifications.open');


Route::get(
    '/supports',
    [ConferenceSupportInboxController::class, 'index']
)->name('supports.index');

Route::get(
    '/supports/{slotRequest}',
    [ConferenceCollaborationController::class, 'show']
)->whereNumber('slotRequest')
 ->name('supports.show');

Route::post(
    '/supports/{slotRequest}/review',
    [ConferenceCollaborationController::class, 'reviewSupport']
)->whereNumber('slotRequest')
 ->name('supports.review');

Route::post(
    '/supports/{slotRequest}/messages',
    [ConferenceCollaborationController::class, 'sendMessage']
)->middleware('throttle:20,1')
 ->whereNumber('slotRequest')
 ->name('supports.message');

Route::get(
    '/supports/{slotRequest}/download',
    [ConferenceCollaborationController::class, 'downloadSupport']
)->whereNumber('slotRequest')
 ->name('supports.download');


});

Route::middleware(['auth', 'role:responsable_technique'])
    ->prefix('responsable-technique')
    ->name('responsable-technique.')
    ->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/suivi', [\App\Http\Controllers\TechnicalDashboardController::class, 'dashboard'])->name('overview');
        Route::get('/equipements', [\App\Http\Controllers\TechnicalDashboardController::class, 'equipment'])->name('equipment');
        Route::get('/commerciaux', [\App\Http\Controllers\TechnicalDashboardController::class, 'commercials'])->name('commercials');
        Route::get('/commerciaux/{commercial}', [\App\Http\Controllers\TechnicalDashboardController::class, 'commercial'])->whereNumber('commercial')->name('commercial');
        Route::get('/conferences', [\App\Http\Controllers\TechnicalDashboardController::class, 'conferences'])->name('conferences');
        Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/open', [\App\Http\Controllers\Admin\NotificationController::class, 'open'])->name('notifications.open');
        Route::patch('/notifications/{notification}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'markRead'])->name('notifications.read');
        Route::get('/profil', [\App\Http\Controllers\TechnicalProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [\App\Http\Controllers\TechnicalProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/mot-de-passe', [\App\Http\Controllers\TechnicalProfileController::class, 'updatePassword'])->middleware('throttle:5,1')->name('profile.password');
    });

Route::middleware(['auth', 'role:exposant'])->group(function (): void {
    Route::get('/exposant/catering', [ExhibitorCateringController::class, 'create'])->name('exhibitor.catering.create');
    Route::post('/exposant/catering', [ExhibitorCateringController::class, 'store'])->middleware('throttle:10,1')->name('exhibitor.catering.store');
    Route::get('/exposant/catering/commandes', [ExhibitorCateringController::class, 'index'])->name('exhibitor.catering.orders.index');
    Route::get('/exposant/catering/commandes/{cateringOrder}', [ExhibitorCateringController::class, 'show'])->whereNumber('cateringOrder')->name('exhibitor.catering.orders.show');
    Route::get('/exposant/sponsoring', [ExhibitorSponsorshipController::class, 'index'])->name('exhibitor.sponsorship.index');
    Route::post('/exposant/sponsoring', [ExhibitorSponsorshipController::class, 'store'])->middleware('throttle:10,1')->name('exhibitor.sponsorship.store');
    Route::get('/exposant/sponsoring/{sponsorshipRequest}', [ExhibitorSponsorshipController::class, 'show'])->whereNumber('sponsorshipRequest')->name('exhibitor.sponsorship.show');
    Route::get('/exposant/devis', [ExhibitorOrderController::class, 'index'])->name('exhibitor.quotes.index');
    Route::get('/exposant/options-visibilite', [\App\Http\Controllers\ExhibitorVisibilityOptionController::class, 'index'])
        ->name('exhibitor.visibility-options.index');
    Route::post('/exposant/options-visibilite', [\App\Http\Controllers\ExhibitorVisibilityOptionController::class, 'store'])
        ->middleware('throttle:5,1')->name('exhibitor.visibility-options.store');
    Route::get('/exposant/devis/commandes/{order}', [ExhibitorOrderController::class, 'showOrder'])->whereNumber('order')->name('exhibitor.orders.show');
    Route::post('/exposant/devis/reservations/{slot}', [ExhibitorOrderController::class, 'requestForSlot'])->whereNumber('slot')->middleware('throttle:10,1')->name('exhibitor.quotes.request.slot');
    Route::post('/exposant/devis/equipements/{equipmentRequest}', [ExhibitorOrderController::class, 'requestForEquipment'])->whereNumber('equipmentRequest')->middleware('throttle:10,1')->name('exhibitor.quotes.request.equipment');
    Route::post('/exposant/devis/{quote}/demander-facture', [ExhibitorOrderController::class, 'requestInvoiceFromQuote'])->whereNumber('quote')->middleware('throttle:10,1')->name('exhibitor.quotes.request.invoice');
    Route::get('/exposant/devis/{quote}/document', [ExhibitorOrderController::class, 'download'])->whereNumber('quote')->name('exhibitor.quotes.download');
    Route::get('/exposant/devis/{quote}/documents/{document}', [ExhibitorOrderController::class, 'downloadDocument'])->where(['quote' => '[0-9]+', 'document' => '[0-9]+'])->name('exhibitor.quotes.document');
    Route::get('/exposant/devis/{quote}/documents/{document}/visualiser', [ExhibitorOrderController::class, 'previewDocument'])->where(['quote' => '[0-9]+', 'document' => '[0-9]+'])->name('exhibitor.quotes.document.preview');
    Route::get('/exposant/factures/{invoice}/documents/{document}', [ExhibitorOrderController::class, 'downloadInvoice'])->where(['invoice' => '[0-9]+', 'document' => '[0-9]+'])->name('exhibitor.invoices.document');
    Route::get('/exposant/factures/{invoice}/documents/{document}/visualiser', [ExhibitorOrderController::class, 'previewInvoice'])->where(['invoice' => '[0-9]+', 'document' => '[0-9]+'])->name('exhibitor.invoices.document.preview');
    Route::post('/exposant/factures/{invoice}/declaration-virement', [\App\Http\Controllers\ExhibitorPaymentDeclarationController::class, 'store'])->whereNumber('invoice')->middleware('throttle:5,1')->name('exhibitor.payment-declarations.store');
    Route::get('/exposant/declarations-virement/{declaration}/justificatif', [\App\Http\Controllers\ExhibitorPaymentDeclarationController::class, 'proof'])->whereNumber('declaration')->name('exhibitor.payment-declarations.proof');
    Route::post('/exposant/devis/{quote}/accepter', [ExhibitorOrderController::class, 'accept'])->whereNumber('quote')->name('exhibitor.quotes.accept');
    Route::post('/exposant/devis/{quote}/signaler-probleme', [ExhibitorOrderController::class, 'requestCorrection'])->whereNumber('quote')->middleware('throttle:10,1')->name('exhibitor.quotes.correction');
    Route::get('/exposant/publication-reseaux', [ExhibitorSocialPublicationController::class, 'edit'])->name('exhibitor.social-publication.edit');
    Route::put('/exposant/publication-reseaux', [ExhibitorSocialPublicationController::class, 'update'])->middleware('throttle:20,1')->name('exhibitor.social-publication.update');
    Route::get('/exposant/publication-reseaux/logo', [ExhibitorSocialPublicationController::class, 'logo'])->name('exhibitor.social-publication.logo');
    Route::get('/exposant/fiche-catalogue', [ExhibitorCatalogProfileController::class, 'edit'])->name('exhibitor.catalog-profile.edit');
    Route::put('/exposant/fiche-catalogue', [ExhibitorCatalogProfileController::class, 'update'])->name('exhibitor.catalog-profile.update');
    Route::get('/exposant/fiche-catalogue/logo', [ExhibitorCatalogProfileController::class, 'logo'])->name('exhibitor.catalog-profile.logo');
    Route::get('/exposant', [App\Http\Controllers\ExhibitorDashboardController::class, '__invoke'])->name('exposant.index');
    Route::get('/exposant/plan-salon', [SalonPlanController::class, 'exhibitor'])->name('exhibitor.salon-plan.index');
    Route::get('/exposant/plan-salon/visualiser', [SalonPlanController::class, 'preview'])->name('exhibitor.salon-plan.preview');
    Route::get('/exposant/plan-salon/telecharger', [SalonPlanController::class, 'download'])->name('exhibitor.salon-plan.download');
    Route::resource('/exposant/badges', ExhibitorBadgeController::class)->except(['show'])->names('exhibitor.badges');
    Route::middleware('equipped.stand')->group(function (): void {
        Route::get(
            '/exposant/options-du-stand',
            [ExhibitorStandOptionsController::class, 'index']
        )->name('exhibitor.stand-options.index');

        Route::post(
            '/exposant/options-du-stand',
            [ExhibitorStandOptionsController::class, 'store']
        )->name('exhibitor.stand-options.store');
    });


    Route::get(
    '/exposant/mon-entreprise',
    [
        \App\Http\Controllers\ExhibitorCompanyController::class,
        'index'
    ]
    )->name('exhibitor.company.index');

    Route::get(
    '/exposant/profil',
    [\App\Http\Controllers\ExhibitorCompanyController::class, 'profile']
    )->name('exhibitor.profile');

    Route::put(
    '/exposant/profil',
    [\App\Http\Controllers\ExhibitorCompanyController::class, 'update']
    )->name('exhibitor.profile.update');

    
    Route::get(
    '/exposant/badges/{badge}/qr',
    [ExhibitorBadgeController::class, 'qr']
    )
    ->whereNumber('badge')
    ->name('exhibitor.badges.qr');


    Route::get(
    '/exposant/mes-demandes',
    [
        \App\Http\Controllers\ExhibitorRequestController::class,
        'index',
    ]
    )->name('exhibitor.requests.index');

    
    Route::get(
    '/exposant/assistance',
    [\App\Http\Controllers\ExhibitorSupportController::class, 'index']
     )->name('exhibitor.support.index');

    Route::post(
    '/exposant/assistance',
    [\App\Http\Controllers\ExhibitorSupportController::class, 'store']
     )->middleware('throttle:10,1')
    ->name('exhibitor.support.store');

    Route::get(
    '/exposant/assistance/{ticket}',
    [\App\Http\Controllers\ExhibitorSupportController::class, 'show']
    )->whereNumber('ticket')->name('exhibitor.support.show');

    Route::post(
    '/exposant/assistance/{ticket}/reply',
    [\App\Http\Controllers\ExhibitorSupportController::class, 'reply']
    )->middleware('throttle:20,1')
    ->whereNumber('ticket')->name('exhibitor.support.reply');

    Route::get('/exposant/notifications',
    [\App\Http\Controllers\AccountNotificationController::class, 'index']
    )->name('exhibitor.notifications.index');

    Route::post('/exposant/notifications/read-all',
    [\App\Http\Controllers\AccountNotificationController::class, 'markAllRead']
    )->name('exhibitor.notifications.read-all');

    Route::post('/exposant/notifications/{notification}/open',
    [\App\Http\Controllers\AccountNotificationController::class, 'open']
    )->whereUuid('notification')
    ->name('exhibitor.notifications.open');

    // Programme (lecture seule)
    Route::get('/exposant/programme', [\App\Http\Controllers\Exposant\ProgrammeController::class, 'index'])->name('exhibitor.programme.index');
    Route::get('/exposant/programme/{document}/pdf', [\App\Http\Controllers\Exposant\ProgrammeController::class, 'download'])->whereNumber('document')->name('exhibitor.programme.download');

    // Conférences & Lounge des Technologies
    Route::get('/exposant/conferences',[\App\Http\Controllers\ExhibitorSlotController::class, 'index'])->name('exhibitor.slots.index');
    // Ouverture directe / rechargement de l'URL du formulaire : retour à la page.
    Route::get('/exposant/conferences/demandes', fn () => redirect()->route('exhibitor.slots.index'));
    Route::post('/exposant/conferences/demandes',[\App\Http\Controllers\ExhibitorSlotController::class, 'store'])->middleware('throttle:10,1')->name('exhibitor.slots.request');
    Route::patch('/exposant/conferences/demandes/{slotRequest}/annuler', [\App\Http\Controllers\ExhibitorSlotController::class, 'cancel'])->middleware('throttle:10,1')->whereNumber('slotRequest')->name('exhibitor.slots.request.cancel');
    Route::post('/exposant/conferences/demandes/{slotRequest}/demande-annulation', [\App\Http\Controllers\ExhibitorSlotController::class, 'requestCancellation'])->middleware('throttle:10,1')->whereNumber('slotRequest')->name('exhibitor.slots.request.cancellation');
    Route::put('/exposant/conferences/demandes/{slotRequest}/informations', [\App\Http\Controllers\ExhibitorSlotController::class, 'updateDetails'])->middleware('throttle:20,1')->whereNumber('slotRequest')->name('exhibitor.slots.request.details');
    Route::get('/exposant/conferences/programme-{locale}.pdf', [\App\Http\Controllers\SlotExportController::class, 'pdf'])
        ->whereIn('locale', ['fr', 'en'])->name('exhibitor.slots.export.pdf');
    Route::post('/exposant/conferences/creneaux/{slot}/support', [\App\Http\Controllers\ExhibitorSlotController::class, 'uploadSupport'])->middleware('throttle:10,1')->whereNumber('slot')->name('exhibitor.slots.support.store');
    Route::get('/exposant/conferences/creneaux/{slot}/support', [\App\Http\Controllers\ExhibitorSlotController::class, 'downloadSupport'])->whereNumber('slot')->name('exhibitor.slots.support.download');

Route::get(
    '/exposant/conferences/demandes/{slotRequest}/suivi',
    [ConferenceCollaborationController::class, 'show']
)->whereNumber('slotRequest')
 ->name('exhibitor.conferences.collaboration.show');

Route::post(
    '/exposant/conferences/demandes/{slotRequest}/support',
    [ConferenceCollaborationController::class, 'uploadSupport']
)->middleware('throttle:10,1')
 ->whereNumber('slotRequest')
 ->name('exhibitor.conferences.collaboration.support');

Route::post(
    '/exposant/conferences/demandes/{slotRequest}/messages',
    [ConferenceCollaborationController::class, 'sendMessage']
)->middleware('throttle:20,1')
 ->whereNumber('slotRequest')
 ->name('exhibitor.conferences.collaboration.message');

Route::get(
    '/exposant/conferences/demandes/{slotRequest}/support/download',
    [ConferenceCollaborationController::class, 'downloadSupport']
)->whereNumber('slotRequest')
 ->name('exhibitor.conferences.collaboration.download');


Route::get(
    '/exposant/messagerie',
    [
        \App\Http\Controllers\ExhibitorFinanceMessageController::class,
        'index',
    ]
)->name('exhibitor.messages.index');

Route::post(
    '/exposant/messagerie/devis/{quote}',
    [
        \App\Http\Controllers\ExhibitorFinanceMessageController::class,
        'send',
    ]
)
    ->whereNumber('quote')
    ->middleware('throttle:20,1')
    ->name('exhibitor.messages.send');



});


Route::get(
    '/notifications/live',
    [
        \App\Http\Controllers\LiveNotificationController::class,
        'index',
    ]
)
    ->middleware([
        'auth',
        'active.account',
        'throttle:60,1',
    ])
    ->name('notifications.live');

