<?php

use App\Assistance\Http\Controllers\IntakeController;
use App\Assistance\Http\Controllers\LocalApiController;
use App\Assistance\Http\Controllers\LocalController;
use App\Assistance\Policies\IntakePolicy;
use App\Assistance\Policies\LocalPolicy;
use App\Compliance\Http\Controllers\BenchmarkController;
use App\Compliance\Http\Controllers\ControlController;
use App\Compliance\Http\Controllers\ControlMeasureController;
use App\Compliance\Http\Controllers\DocumentController;
use App\Compliance\Http\Controllers\DocumentTemplateController;
use App\Compliance\Http\Controllers\EvidenceController;
use App\Compliance\Http\Controllers\EvidenceTextController;
use App\Compliance\Http\Controllers\ExportDocumentController;
use App\Compliance\Http\Controllers\GroupDeclarationController;
use App\Compliance\Http\Controllers\IsoReferenceController;
use App\Compliance\Http\Controllers\LegalController;
use App\Compliance\Http\Controllers\TranscriptionController;
use App\Compliance\Policies\DocumentPolicy;
use App\Compliance\Policies\DocumentTemplatePolicy;
use App\Compliance\Policies\EvidencePolicy;
use App\Compliance\Policies\IsoReferencePolicy;
use App\Compliance\Queries\Coverage;
use App\Compliance\Queries\EvidenceTextQuery;
use App\Diligence\Http\Controllers\DiligenceController;
use App\Diligence\Http\Controllers\PackageController;
use App\Diligence\Models\Questionnaire;
use App\Exchange\Http\Controllers\ExchangeController;
use App\Exchange\Policies\ExchangePolicy;
use App\Extension\Http\Controllers\ChangesController;
use App\Extension\Http\Controllers\ContinuityController;
use App\Extension\Http\Controllers\PrivacyController;
use App\Extension\Http\Controllers\TrainingCertificateController;
use App\Extension\Http\Controllers\TrainingController;
use App\Extension\Policies\ChangePolicy;
use App\Extension\Policies\ContinuityPolicy;
use App\Extension\Policies\PrivacyPolicy;
use App\Extension\Policies\TrainingPolicy;
use App\Identity\Http\Controllers\GroupLogoController;
use App\Identity\Http\Controllers\MfaController;
use App\Identity\Http\Controllers\OrganizationController;
use App\Identity\Http\Controllers\PermissionProfileController;
use App\Identity\Http\Controllers\PrivilegeController;
use App\Identity\Http\Controllers\ProfileController;
use App\Identity\Http\Controllers\ProfileMfaController;
use App\Identity\Http\Controllers\ProfilePhotoController;
use App\Identity\Policies\AccessPolicy;
use App\Identity\Policies\PrivilegePolicy;
use App\Identity\Policies\ProfilePolicy;
use App\Mcp\Http\Controllers\DiscoveryController;
use App\Mcp\OAuth\Http\Controllers\AuthorizationController;
use App\Mcp\OAuth\Http\Controllers\TokenController;
use App\Review\Http\Controllers\DirectionController;
use App\Review\Http\Controllers\DocumentReviewController;
use App\Review\Policies\ReviewPolicy;
use App\Risk\Http\Controllers\CommitteeController;
use App\Risk\Http\Controllers\RiskController;
use App\Risk\Http\Controllers\RiskCycleController;
use App\Risk\Policies\RiskPolicy;
use App\Workspace\Http\Controllers\CommunicationController;
use App\Workspace\Http\Controllers\IndicatorController;
use App\Workspace\Http\Controllers\InventoryController;
use App\Workspace\Http\Controllers\OperationsController;
use App\Workspace\Http\Controllers\PersonalSpaceController;
use App\Workspace\Http\Controllers\SavedEvidenceSearchController;
use App\Workspace\Http\Controllers\SearchController;
use App\Workspace\Http\Controllers\WorkspaceController;
use App\Workspace\Models\SavedEvidenceSearch;
use App\Workspace\Policies\InventoryPolicy;
use App\Workspace\Policies\OperationsPolicy;
use App\Workspace\Queries\Scope;

// La sesión de incorporación se verifica en EnsureAccess:enroll. Los conectores
// utilizan el consentimiento OAuth o la sesión del cliente local.
return [
    'ConsultationTool' => 'ConsultationQuery',
    'ExtractSource' => 'IntakePolicy::source',
    IntakeController::class => IntakePolicy::class,
    LocalApiController::class => 'connector',
    LocalController::class => LocalPolicy::class,
    BenchmarkController::class => Coverage::class,
    ControlController::class => Coverage::class,
    ControlMeasureController::class => Coverage::class,
    DocumentController::class => DocumentPolicy::class,
    DocumentTemplateController::class => DocumentTemplatePolicy::class,
    EvidenceController::class => EvidencePolicy::class,
    EvidenceTextController::class => EvidenceTextQuery::class,
    'ProcessEvidenceText' => '->forUser(',
    ExportDocumentController::class => DocumentPolicy::class,
    GroupDeclarationController::class => Coverage::class,
    IsoReferenceController::class => IsoReferencePolicy::class,
    LegalController::class => Coverage::class,
    TranscriptionController::class => DocumentPolicy::class,
    DiligenceController::class => Questionnaire::class,
    PackageController::class => Questionnaire::class,
    ExchangeController::class => ExchangePolicy::class,
    ChangesController::class => ChangePolicy::class,
    ContinuityController::class => ContinuityPolicy::class,
    PrivacyController::class => PrivacyPolicy::class,
    TrainingCertificateController::class => TrainingPolicy::class,
    TrainingController::class => TrainingPolicy::class,
    GroupLogoController::class => AccessPolicy::class,
    MfaController::class => 'session',
    OrganizationController::class => AccessPolicy::class,
    PermissionProfileController::class => PrivilegePolicy::class,
    PrivilegeController::class => PrivilegePolicy::class,
    ProfileController::class => ProfilePolicy::class,
    ProfileMfaController::class => ProfilePolicy::class,
    ProfilePhotoController::class => ProfilePolicy::class,
    DiscoveryController::class => 'connector',
    AuthorizationController::class => 'connector',
    TokenController::class => 'connector',
    DirectionController::class => ReviewPolicy::class,
    DocumentReviewController::class => ReviewPolicy::class,
    CommitteeController::class => RiskPolicy::class,
    RiskController::class => RiskPolicy::class,
    RiskCycleController::class => RiskPolicy::class,
    CommunicationController::class => Scope::class,
    IndicatorController::class => Scope::class,
    InventoryController::class => InventoryPolicy::class,
    OperationsController::class => OperationsPolicy::class,
    PersonalSpaceController::class => Scope::class,
    SavedEvidenceSearchController::class => SavedEvidenceSearch::class,
    SearchController::class => Scope::class,
    WorkspaceController::class => Scope::class,
];
